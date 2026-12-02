<?php

namespace App\Console\Commands;

use App\Models\IntegrationWebhookDelivery;
use App\Services\Integration\WebhookSender;
use Illuminate\Console\Command;

/**
 * Scheduled every minute: sends webhook deliveries that are due (first attempt
 * missed, or waiting for a retry). Backoff is config('integration.webhooks.retry_minutes').
 */
class IntegrationRetryWebhooks extends Command
{
    protected $signature = 'integration:webhooks:retry {--limit=200}';

    protected $description = 'Send pending Integration API webhooks that are due';

    public function handle(WebhookSender $sender)
    {
        $ids = IntegrationWebhookDelivery::where('status', IntegrationWebhookDelivery::STATUS_PENDING)
            ->where('next_attempt_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', now()))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->pluck('id');

        $delivered = 0;

        foreach ($ids as $id) {
            $delivered += $sender->attempt($id) ? 1 : 0;
        }

        if ($ids->isNotEmpty()) {
            $this->info("Webhooks attempted: {$ids->count()}, delivered: {$delivered}.");
        }

        return self::SUCCESS;
    }
}
