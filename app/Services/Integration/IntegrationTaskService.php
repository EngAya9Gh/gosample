<?php

namespace App\Services\Integration;

use App\Models\Integration;
use App\Models\IntegrationTask;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Creates tasks on behalf of an integration.
 *
 * Tasks are created unassigned (driver_id = null, status NEW), like Ayenati
 * shipments: they show up in the operations team's "new tasks" notifications
 * to be given a driver.
 */
class IntegrationTaskService
{
    public function __construct(private WebhookService $webhooks)
    {
    }

    /**
     * @return array{0: Task, 1: bool} the task, and whether it was created now
     *                                  (false = an earlier request with the same
     *                                  external_reference already created it).
     */
    public function create(Integration $integration, array $data): array
    {
        $reference = $data['external_reference'] ?? null;

        if ($reference !== null && $existing = $this->findByReference($integration, $reference)) {
            return [$existing, false];
        }

        try {
            $task = DB::transaction(function () use ($integration, $data, $reference) {
                $task = new Task();
                $task->from_location  = $data['from_location_id'];
                $task->to_location    = $data['to_location_id'];
                $task->billing_client = $integration->client_id;
                $task->driver_id      = null;
                $task->status         = 'NEW';
                $task->type           = 'one_time';
                $task->task_type      = $data['task_type'];
                $task->pickup_time    = $this->localTime($data['pickup_time']);
                $task->dropoff_time   = $this->localTime($data['dropoff_time']);
                $task->description    = $data['notes'] ?? null;
                $task->time_of_visit  = 1;
                $task->added_by       = 'API: ' . $integration->name;
                $task->eta            = null;

                // task.created is emitted below, once the external reference is linked.
                WebhookService::withoutCreatedEvent(fn () => $task->save());

                IntegrationTask::create([
                    'integration_id'     => $integration->id,
                    'task_id'            => $task->id,
                    'external_reference' => $reference,
                ]);

                $this->webhooks->record($task, 'task.created');

                return $task;
            });
        } catch (QueryException $e) {
            // Two concurrent requests with the same reference: the unique index
            // stopped the second one, so return the task the first one created.
            if ($reference !== null && $this->isDuplicateKey($e) && $existing = $this->findByReference($integration, $reference)) {
                return [$existing, false];
            }

            throw $e;
        }

        return [$task, true];
    }

    private function findByReference(Integration $integration, string $reference): ?Task
    {
        $taskId = IntegrationTask::where('integration_id', $integration->id)
            ->where('external_reference', $reference)
            ->value('task_id');

        return $taskId ? Task::find($taskId) : null;
    }

    /**
     * Accept any ISO-8601 time (with or without offset) and store it in the
     * application timezone (Asia/Riyadh), like every other task time.
     */
    private function localTime(string $value): Carbon
    {
        return Carbon::parse($value, config('app.timezone'))->setTimezone(config('app.timezone'));
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062; // MySQL ER_DUP_ENTRY
    }
}
