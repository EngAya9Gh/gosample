<?php

namespace App\Jobs;

use App\Services\Integration\WebhookSender;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * First delivery attempt of an integration webhook, run after the HTTP response
 * has been sent. Failures are rescheduled by WebhookSender and retried by the
 * `integration:webhooks:retry` command.
 */
class DeliverIntegrationWebhook
{
    use Dispatchable;

    public function __construct(public int $deliveryId)
    {
    }

    public function handle(WebhookSender $sender): void
    {
        $sender->attempt($this->deliveryId);
    }
}
