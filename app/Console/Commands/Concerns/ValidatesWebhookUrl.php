<?php

namespace App\Console\Commands\Concerns;

trait ValidatesWebhookUrl
{
    protected function webhookUrlIsValid(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->error('Webhook URL is not a valid URL.');

            return false;
        }

        $requireHttps = config('integration.webhooks.require_https') && !app()->environment('local');

        if ($requireHttps && parse_url($url, PHP_URL_SCHEME) !== 'https') {
            $this->error('Webhook URL must use https://');

            return false;
        }

        return true;
    }
}
