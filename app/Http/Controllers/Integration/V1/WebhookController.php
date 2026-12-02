<?php

namespace App\Http\Controllers\Integration\V1;

use App\Models\IntegrationWebhookDelivery;
use App\Services\Integration\WebhookSender;
use App\Services\Integration\WebhookService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /**
     * GET /api/integration/v1/webhook
     * Current webhook configuration (the URL is set by GoSample on request).
     */
    public function show(Request $request)
    {
        $integration = $this->integration($request);

        return $this->ok([
            'url'     => $integration->webhook_url,
            'enabled' => $integration->sendsWebhooks(),
            'events'  => array_keys(WebhookService::EVENTS),
        ]);
    }

    /**
     * POST /api/integration/v1/webhook/test
     * Sends a signed "ping" event right away and reports how the receiver answered.
     */
    public function test(Request $request, WebhookService $webhooks, WebhookSender $sender)
    {
        $integration = $this->integration($request);

        if (!$integration->sendsWebhooks()) {
            return $this->error('webhook_not_configured', 'No webhook URL is configured for this API key.', 409);
        }

        $delivery = $webhooks->queue($integration, 'ping', ['message' => 'Webhook test from GoSample'], null, false);
        $sender->attempt($delivery->id, false);
        $delivery->refresh();

        return $this->ok([
            'delivery_id'   => $delivery->uuid,
            'delivered'     => $delivery->status === IntegrationWebhookDelivery::STATUS_DELIVERED,
            'response_code' => $delivery->last_response_code,
            'error'         => $delivery->last_error,
        ]);
    }
}
