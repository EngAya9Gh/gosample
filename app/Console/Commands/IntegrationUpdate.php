<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ValidatesWebhookUrl;
use App\Models\Integration;
use Illuminate\Console\Command;

/**
 * php artisan integration:update 3 --webhook-url=https://... --rotate-key
 */
class IntegrationUpdate extends Command
{
    use ValidatesWebhookUrl;

    protected $signature = 'integration:update
                            {id : Integration id (see integration:list)}
                            {--webhook-url= : Set the webhook URL (use "none" to remove it)}
                            {--rotate-key : Issue a new API key; the old one stops working immediately}
                            {--rotate-secret : Issue a new webhook signing secret}
                            {--disable : Revoke access (API key and webhooks)}
                            {--enable : Restore access}';

    protected $description = 'Change an Integration: webhook URL, key/secret rotation, enable/disable';

    public function handle()
    {
        $integration = Integration::find($this->argument('id'));

        if (!$integration) {
            $this->error('Integration not found.');

            return self::FAILURE;
        }

        $shown = [];

        if (($url = $this->option('webhook-url')) !== null) {
            if ($url === 'none') {
                $integration->webhook_url = null;
            } elseif ($this->webhookUrlIsValid($url)) {
                $integration->webhook_url = $url;

                if (!$integration->webhook_secret) {
                    $shown['Webhook secret'] = $integration->issueWebhookSecret();
                }
            } else {
                return self::FAILURE;
            }
        }

        if ($this->option('rotate-key')) {
            $shown['API key'] = $integration->issueKey();
        }

        if ($this->option('rotate-secret')) {
            $shown['Webhook secret'] = $integration->issueWebhookSecret();
        }

        if ($this->option('disable')) {
            $integration->is_active = false;
        }

        if ($this->option('enable')) {
            $integration->is_active = true;
        }

        $integration->save();

        $this->info("Integration #{$integration->id} updated. Active: " . ($integration->is_active ? 'yes' : 'no')
            . '. Webhook: ' . ($integration->webhook_url ?: 'none') . '.');

        if ($shown) {
            $this->warn('Copy these now — they are not shown again:');

            foreach ($shown as $label => $value) {
                $this->line(sprintf('  %-15s %s', $label . ':', $value));
            }
        }

        return self::SUCCESS;
    }
}
