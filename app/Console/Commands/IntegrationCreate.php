<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ValidatesWebhookUrl;
use App\Models\Client;
use App\Models\Integration;
use Illuminate\Console\Command;

/**
 * php artisan integration:create 12 --name="Lab system" --webhook-url=https://partner.example/webhooks/gosample
 */
class IntegrationCreate extends Command
{
    use ValidatesWebhookUrl;

    protected $signature = 'integration:create
                            {client_id : Client the external system acts for (tasks are billed to it)}
                            {--name= : Display name, e.g. the partner system name}
                            {--webhook-url= : https URL that receives task events (optional)}';

    protected $description = 'Create an Integration API key for an external system (key is shown once)';

    public function handle()
    {
        $client = Client::find($this->argument('client_id'));

        if (!$client) {
            $this->error('Client not found.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: ($client->english_name ?: $client->arabic_name) . ' integration';
        $url  = $this->option('webhook-url');

        if ($url && !$this->webhookUrlIsValid($url)) {
            return self::FAILURE;
        }

        $integration = new Integration([
            'client_id'   => $client->id,
            'name'        => $name,
            'webhook_url' => $url,
            'is_active'   => true,
        ]);

        $key    = $integration->issueKey();
        $secret = $url ? $integration->issueWebhookSecret() : null;
        $integration->save();

        $this->info("Integration #{$integration->id} created for client #{$client->id} ({$name}).");
        $this->newLine();
        $this->warn('Copy these now — they are not shown again:');
        $this->line("  API key:        {$key}");

        if ($secret) {
            $this->line("  Webhook secret: {$secret}");
        }

        if ((string) $client->status !== '1') {
            $this->newLine();
            $this->warn('Note: this client is disabled, so the key will be rejected until the client is enabled.');
        }

        return self::SUCCESS;
    }
}
