<?php

namespace App\Services\Integration;

use App\Jobs\DeliverIntegrationWebhook;
use App\Models\Integration;
use App\Models\IntegrationWebhookDelivery;
use App\Models\Task;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Records task events as webhook deliveries for the client's integrations.
 *
 * Called from TaskObserver, so it runs inside whatever transaction saved the
 * task: the delivery rows commit or roll back together with the change. Sending
 * happens after the response (DeliverIntegrationWebhook), and anything that was
 * not sent is picked up by `integration:webhooks:retry` every minute.
 *
 * It must never break a task save: every failure is logged and swallowed.
 */
class WebhookService
{
    public const EVENTS = [
        'task.created'         => 'A task was created for your account (through the API or by our operations team).',
        'task.status_changed'  => 'A task moved to a new status. data.previous_status holds the old one.',
        'task.driver_assigned' => 'A driver was assigned (or re-assigned) to a task.',
        'ping'                 => 'Test event sent by POST /webhook/test.',
    ];

    private static bool $suppressCreated = false;

    /**
     * Run $callback without emitting task.created from the observer. Used when
     * the caller emits it itself once more data (the external reference) exists.
     */
    public static function withoutCreatedEvent(callable $callback)
    {
        $previous = self::$suppressCreated;
        self::$suppressCreated = true;

        try {
            return $callback();
        } finally {
            self::$suppressCreated = $previous;
        }
    }

    public function taskCreated(Task $task): void
    {
        if (self::$suppressCreated) {
            return;
        }

        $this->record($task, 'task.created');
    }

    public function taskUpdated(Task $task): void
    {
        if ($task->wasChanged('status')) {
            $this->record($task, 'task.status_changed', ['previous_status' => $task->getOriginal('status')]);
        }

        if ($task->wasChanged('driver_id') && $task->driver_id) {
            $this->record($task, 'task.driver_assigned');
        }
    }

    public function record(Task $task, string $event, array $extra = []): void
    {
        if (!config('integration.webhooks.enabled')) {
            return;
        }

        try {
            $targets = Integration::webhookTargetsFor($task->billing_client);

            if ($targets->isEmpty()) {
                return;
            }

            // Fresh copy so the caller's model instance is not mutated.
            $fresh = Task::with(TaskPresenter::TASK_RELATIONS)->withCount('samples')->find($task->id);

            if (!$fresh) {
                return;
            }

            foreach ($targets as $integration) {
                $data = ['task' => TaskPresenter::task($fresh, $integration->id)] + $extra;

                $this->queue($integration, $event, $data, $fresh->id);
            }
        } catch (Throwable $e) {
            Log::error('Integration webhook could not be recorded', [
                'task_id' => $task->id,
                'event'   => $event,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * Store a delivery and, unless told otherwise, send it once the response is out.
     */
    public function queue(Integration $integration, string $event, array $data, ?int $taskId = null, bool $sendAfterResponse = true): IntegrationWebhookDelivery
    {
        $uuid = (string) Str::uuid();

        $delivery = IntegrationWebhookDelivery::create([
            'uuid'            => $uuid,
            'integration_id'  => $integration->id,
            'task_id'         => $taskId,
            'event'           => $event,
            'payload'         => json_encode([
                'id'          => $uuid,
                'event'       => $event,
                'occurred_at' => now()->toIso8601String(),
                'data'        => $data,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status'          => IntegrationWebhookDelivery::STATUS_PENDING,
            'attempts'        => 0,
            'next_attempt_at' => now(),
        ]);

        if ($sendAfterResponse) {
            dispatch(new DeliverIntegrationWebhook($delivery->id))->afterResponse();
        }

        return $delivery;
    }
}
