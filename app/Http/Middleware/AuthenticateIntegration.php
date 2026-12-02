<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Integration\V1\Responds;
use App\Models\Client;
use App\Models\Integration;
use Closure;
use Illuminate\Http\Request;

/**
 * Authenticates an external system by its `X-API-Key` header.
 *
 * On success the Integration and its Client are available to controllers as
 * $request->attributes->get('integration') / ->get('integration_client').
 */
class AuthenticateIntegration
{
    use Responds;

    public function handle(Request $request, Closure $next)
    {
        $key = (string) $request->header('X-API-Key');

        if ($key === '') {
            return $this->error('unauthenticated', 'Missing X-API-Key header.', 401);
        }

        $integration = Integration::findByKey($key);

        if (!$integration || !$integration->is_active) {
            return $this->error('unauthenticated', 'Invalid or revoked API key.', 401);
        }

        $client = Client::find($integration->client_id);

        // Client::STATUS_SELECT: '1' => Enabled, '2' => Disabled
        if (!$client || (string) $client->status !== '1') {
            return $this->error('forbidden', 'The client account for this API key is disabled.', 403);
        }

        // Record usage at most once a minute to avoid a write on every request.
        if (!$integration->last_used_at || $integration->last_used_at->lt(now()->subMinute())) {
            $integration->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set('integration', $integration);
        $request->attributes->set('integration_client', $client);

        return $next($request);
    }
}
