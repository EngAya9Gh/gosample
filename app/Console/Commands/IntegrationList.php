<?php

namespace App\Console\Commands;

use App\Models\Integration;
use App\Models\IntegrationWebhookDelivery;
use Illuminate\Console\Command;

class IntegrationList extends Command
{
    protected $signature = 'integration:list';

    protected $description = 'List Integration API keys and their webhook health';

    public function handle()
    {
        $rows = Integration::with('client:id,english_name,arabic_name')
            ->withCount([
                'deliveries as pending_count' => fn ($q) => $q->where('status', IntegrationWebhookDelivery::STATUS_PENDING),
                'deliveries as failed_count'  => fn ($q) => $q->where('status', IntegrationWebhookDelivery::STATUS_FAILED),
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (Integration $i) => [
                $i->id,
                $i->name,
                $i->client_id . ' ' . ($i->client->english_name ?? $i->client->arabic_name ?? '?'),
                $i->key_prefix . '…',
                $i->is_active ? 'yes' : 'no',
                $i->webhook_url ?: '-',
                $i->pending_count . ' / ' . $i->failed_count,
                optional($i->last_used_at)->toDateTimeString() ?: 'never',
            ]);

        $this->table(['ID', 'Name', 'Client', 'Key', 'Active', 'Webhook', 'Pending / failed', 'Last used'], $rows);

        return self::SUCCESS;
    }
}
