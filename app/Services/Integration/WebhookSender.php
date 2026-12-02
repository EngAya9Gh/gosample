<?php

namespace App\Services\Integration;

use App\Models\IntegrationWebhookDelivery;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends one webhook delivery, signs it, and records the outcome / next retry.
 *
 * Signature (for the receiver to verify):
 *   X-GoSample-Signature: sha256=HEX( HMAC_SHA256( secret, "{X-GoSample-Timestamp}.{raw body}" ) )
 */
class WebhookSender
{
    /**
     * @param  bool  $respectBreaker  false only for an explicit test send: skip the
     *                                "endpoint recently failed" pause.
     * @return bool true when the receiver answered 2xx.
     */
    public function attempt(int $deliveryId, bool $respectBreaker = true): bool
    {
        $integrationId = IntegrationWebhookDelivery::whereKey($deliveryId)->value('integration_id');

        // The endpoint failed less than a minute ago: leave the delivery pending
        // for `integration:webhooks:retry` instead of waiting on another timeout.
        // Keeps a down receiver from tying up a PHP worker once per task change.
        if (!$integrationId || ($respectBreaker && Cache::has(self::breakerKey($integrationId)))) {
            return false;
        }

        if (!$this->claim($deliveryId)) {
            return false; // already delivered, given up, or being sent by another process
        }

        $delivery    = IntegrationWebhookDelivery::with('integration')->find($deliveryId);
        $integration = $delivery?->integration;

        if (!$delivery) {
            return false;
        }

        if (!$integration || !$integration->sendsWebhooks()) {
            $this->finish($delivery, IntegrationWebhookDelivery::STATUS_FAILED, null, 'Integration disabled or webhook URL removed.');

            return false;
        }

        $body      = $delivery->payload;
        $timestamp = (string) time();
        $signature = 'sha256=' . self::sign($integration->webhook_secret, $timestamp, $body);

        try {
            $response = Http::withHeaders([
                    'User-Agent'           => 'GoSample-Webhooks/1.0',
                    'X-GoSample-Event'     => $delivery->event,
                    'X-GoSample-Delivery'  => $delivery->uuid,
                    'X-GoSample-Timestamp' => $timestamp,
                    'X-GoSample-Signature' => $signature,
                ])
                ->timeout(config('integration.webhooks.timeout', 10))
                ->withOptions(['allow_redirects' => false])
                ->withBody($body, 'application/json')
                ->post($integration->webhook_url);

            if ($response->successful()) {
                Cache::forget(self::breakerKey($integration->id));
                $this->finish($delivery, IntegrationWebhookDelivery::STATUS_DELIVERED, $response->status());

                return true;
            }

            $this->retryLater($delivery, $response->status(), Str::limit((string) $response->body(), 500));
        } catch (Throwable $e) {
            $this->retryLater($delivery, null, Str::limit($e->getMessage(), 500));
        }

        Cache::put(self::breakerKey($integration->id), true, now()->addMinute());

        return false;
    }

    public static function sign(string $secret, string $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    private static function breakerKey(int $integrationId): string
    {
        return 'integration_webhook_breaker:' . $integrationId;
    }

    /**
     * Atomically take the delivery so the after-response job and the retry
     * command never send the same webhook twice at the same time.
     */
    private function claim(int $deliveryId): bool
    {
        $lockSeconds = config('integration.webhooks.timeout', 10) + 30;

        return IntegrationWebhookDelivery::whereKey($deliveryId)
            ->where('status', IntegrationWebhookDelivery::STATUS_PENDING)
            ->where(fn ($q) => $q->whereNull('locked_until')->orWhere('locked_until', '<', now()))
            ->update(['locked_until' => now()->addSeconds($lockSeconds)]) === 1;
    }

    private function retryLater(IntegrationWebhookDelivery $delivery, ?int $code, string $error): void
    {
        $schedule = config('integration.webhooks.retry_minutes', []);
        $attempts = $delivery->attempts + 1;

        if ($attempts > count($schedule)) {
            $this->finish($delivery, IntegrationWebhookDelivery::STATUS_FAILED, $code, $error);

            return;
        }

        $delivery->forceFill([
            'attempts'           => $attempts,
            'last_response_code' => $code,
            'last_error'         => $error,
            'next_attempt_at'    => now()->addMinutes($schedule[$attempts - 1]),
            'locked_until'       => null,
        ])->save();
    }

    private function finish(IntegrationWebhookDelivery $delivery, string $status, ?int $code, ?string $error = null): void
    {
        $delivery->forceFill([
            'status'             => $status,
            'attempts'           => $delivery->attempts + 1,
            'last_response_code' => $code,
            'last_error'         => $error,
            'next_attempt_at'    => null,
            'locked_until'       => null,
            'delivered_at'       => $status === IntegrationWebhookDelivery::STATUS_DELIVERED ? now() : null,
        ])->save();
    }
}
