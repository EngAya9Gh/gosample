<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\IntegrationWebhookDelivery;
use App\Models\Task;
use App\Services\Integration\WebhookSender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Integration API v1 (/api/integration/v1) — docs: GET /developers/integration-api.
 * Runs against the existing database inside a rolled-back transaction.
 */
class IntegrationApiTest extends TestCase
{
    use DatabaseTransactions;

    private Integration $integration;
    private string $key;
    private array $locations;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response('ok', 200)]);
        config(['integration.webhooks.require_https' => false]);

        // An enabled client with at least two active locations.
        $clientId = DB::table('client_location')
            ->join('clients', 'clients.id', '=', 'client_location.client_id')
            ->join('locations', 'locations.id', '=', 'client_location.location_id')
            ->where('clients.status', 1)->whereNull('clients.deleted_at')
            ->where('locations.status', 1)->whereNull('locations.deleted_at')
            ->groupBy('client_location.client_id')
            ->havingRaw('COUNT(DISTINCT client_location.location_id) >= 2')
            ->value('client_location.client_id');

        if (!$clientId) {
            $this->markTestSkipped('Needs an enabled client with two active locations.');
        }

        $this->locations = DB::table('client_location')
            ->join('locations', 'locations.id', '=', 'client_location.location_id')
            ->where('client_location.client_id', $clientId)
            ->where('locations.status', 1)->whereNull('locations.deleted_at')
            ->limit(2)->pluck('locations.id')->all();

        $this->integration = new Integration([
            'client_id'   => $clientId,
            'name'        => 'Test LIS',
            'webhook_url' => 'https://partner.test/hook',
            'is_active'   => true,
        ]);
        $this->key = $this->integration->issueKey();
        $this->integration->issueWebhookSecret();
        $this->integration->save();
    }

    private function api(string $method, string $uri, array $data = [], ?string $key = null)
    {
        return $this->json($method, '/api/integration/v1/' . $uri, $data, ['X-API-Key' => $key ?? $this->key]);
    }

    private function taskPayload(array $override = []): array
    {
        return array_merge([
            'external_reference' => 'TEST-' . uniqid(),
            'from_location_id'   => $this->locations[0],
            'to_location_id'     => $this->locations[1],
            'task_type'          => 'SAMPLE',
            'pickup_time'        => now()->addDay()->toIso8601String(),
            'dropoff_time'       => now()->addDay()->addHour()->toIso8601String(),
        ], $override);
    }

    public function test_rejects_missing_or_wrong_key_with_json_envelope()
    {
        $this->getJson('/api/integration/v1/lookups')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'unauthenticated');

        $this->api('GET', 'lookups', [], 'gsk_not_a_real_key')->assertStatus(401);
    }

    public function test_locations_are_limited_to_the_client()
    {
        $ids = array_column($this->api('GET', 'locations')->assertOk()->json('data'), 'id');

        $this->assertEqualsCanonicalizing(
            $ids,
            DB::table('client_location')
                ->join('locations', 'locations.id', '=', 'client_location.location_id')
                ->where('client_location.client_id', $this->integration->client_id)
                ->where('locations.status', 1)->whereNull('locations.deleted_at')
                ->pluck('locations.id')->all()
        );
    }

    public function test_creates_an_unassigned_task_once_per_external_reference()
    {
        $payload = $this->taskPayload();

        $first = $this->api('POST', 'tasks', $payload)
            ->assertStatus(201)
            ->assertJsonPath('meta.created', true)
            ->assertJsonPath('data.status', 'NEW')
            ->assertJsonPath('data.driver', null)
            ->assertJsonPath('data.external_reference', $payload['external_reference']);

        $task = Task::findOrFail($first->json('data.id'));
        $this->assertSame('API: Test LIS', $task->added_by);
        $this->assertEquals($this->integration->client_id, $task->billing_client);

        $this->api('POST', 'tasks', $payload)
            ->assertOk()
            ->assertJsonPath('meta.created', false)
            ->assertJsonPath('data.id', $task->id);

        $this->api('GET', 'tasks?external_reference=' . $payload['external_reference'])
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_rejects_locations_of_other_clients()
    {
        $foreign = DB::table('locations')
            ->whereNotIn('id', DB::table('client_location')->where('client_id', $this->integration->client_id)->select('location_id'))
            ->value('id');

        if (!$foreign) {
            $this->markTestSkipped('No location outside this client.');
        }

        $this->api('POST', 'tasks', $this->taskPayload(['from_location_id' => $foreign]))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['from_location_id']]]);
    }

    public function test_tasks_of_other_clients_are_not_visible()
    {
        $otherTaskId = Task::where('billing_client', '!=', $this->integration->client_id)->value('id');

        if (!$otherTaskId) {
            $this->markTestSkipped('No task of another client.');
        }

        $this->api('GET', "tasks/{$otherTaskId}")->assertStatus(404);
    }

    public function test_status_change_sends_a_signed_webhook()
    {
        $id = $this->api('POST', 'tasks', $this->taskPayload())->json('data.id');

        $task = Task::findOrFail($id);
        $task->status = 'COLLECTED';
        $task->collection_date = now();
        $task->save();

        $delivery = IntegrationWebhookDelivery::where('task_id', $id)->where('event', 'task.status_changed')->firstOrFail();
        $payload  = json_decode($delivery->payload, true);
        $this->assertSame('NEW', $payload['data']['previous_status']);
        $this->assertSame('COLLECTED', $payload['data']['task']['status']);

        $this->assertTrue(app(WebhookSender::class)->attempt($delivery->id));
        $this->assertSame(IntegrationWebhookDelivery::STATUS_DELIVERED, $delivery->fresh()->status);

        $secret = $this->integration->fresh()->webhook_secret;
        Http::assertSent(function (HttpRequest $request) use ($delivery, $secret) {
            $ts = $request->header('X-GoSample-Timestamp')[0] ?? '';

            return ($request->header('X-GoSample-Delivery')[0] ?? null) === $delivery->uuid
                && hash_equals(
                    'sha256=' . hash_hmac('sha256', $ts . '.' . $request->body(), $secret),
                    $request->header('X-GoSample-Signature')[0] ?? ''
                );
        });
    }
}
