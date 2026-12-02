<?php

/*
|--------------------------------------------------------------------------
| External system integration API (/api/integration/v1)
|--------------------------------------------------------------------------
|
| Settings for third-party systems that create tasks, read their status and
| receive webhooks. Integrations themselves (API keys, webhook URLs) live in
| the `integrations` table and are managed with the `integration:*` commands.
|
*/

return [

    // Requests per minute allowed for a single API key.
    'rate_limit_per_minute' => (int) env('INTEGRATION_RATE_LIMIT', 120),

    'webhooks' => [
        // Master switch: when false no webhook deliveries are recorded or sent.
        'enabled' => (bool) env('INTEGRATION_WEBHOOKS_ENABLED', true),

        // Seconds to wait for the receiving system before counting it as a failure.
        'timeout' => (int) env('INTEGRATION_WEBHOOK_TIMEOUT', 10),

        // Minutes to wait before each retry. A delivery that still fails after
        // the last entry is marked "failed" and is no longer retried.
        'retry_minutes' => [1, 5, 15, 60, 180, 720],

        // Only https:// endpoints are accepted outside the local environment.
        'require_https' => (bool) env('INTEGRATION_WEBHOOK_REQUIRE_HTTPS', true),
    ],

];
