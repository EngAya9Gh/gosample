<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * An external system connected to one client through the Integration API.
 *
 * The API key is shown once when it is generated; only its sha256 hash is stored.
 */
class Integration extends Model
{
    public const KEY_PREFIX = 'gsk_';

    public $table = 'integrations';

    protected $fillable = [
        'client_id',
        'name',
        'webhook_url',
        'is_active',
    ];

    protected $hidden = [
        'key_hash',
        'webhook_secret',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'last_used_at'   => 'datetime',
        'webhook_secret' => 'encrypted',
    ];

    protected static function booted()
    {
        $forget = fn (Integration $integration) => static::forgetWebhookCache($integration->client_id);

        static::saved($forget);
        static::deleted($forget);
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function tasks()
    {
        return $this->hasMany(IntegrationTask::class);
    }

    public function deliveries()
    {
        return $this->hasMany(IntegrationWebhookDelivery::class);
    }

    /**
     * Replace the API key and return the new plain-text key (shown once).
     */
    public function issueKey(): string
    {
        $plain = self::KEY_PREFIX . Str::random(48);

        $this->key_prefix = substr($plain, 0, 12);
        $this->key_hash   = self::hashKey($plain);

        return $plain;
    }

    /**
     * Replace the webhook signing secret and return it (shown once).
     */
    public function issueWebhookSecret(): string
    {
        $secret = 'whsec_' . Str::random(40);
        $this->webhook_secret = $secret;

        return $secret;
    }

    public static function hashKey(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public static function findByKey(string $plain): ?self
    {
        return static::where('key_hash', self::hashKey($plain))->first();
    }

    public function sendsWebhooks(): bool
    {
        return $this->is_active && $this->webhook_url && $this->webhook_secret;
    }

    /**
     * Active integrations of a client that have a webhook configured.
     * Cached because it is looked up on every task save.
     */
    public static function webhookTargetsFor($clientId): Collection
    {
        if (!$clientId) {
            return collect();
        }

        $ids = Cache::remember(self::webhookCacheKey($clientId), 300, function () use ($clientId) {
            return static::where('client_id', $clientId)
                ->where('is_active', true)
                ->whereNotNull('webhook_url')
                ->pluck('id')
                ->all();
        });

        return $ids ? static::whereIn('id', $ids)->get() : collect();
    }

    public static function forgetWebhookCache($clientId): void
    {
        Cache::forget(self::webhookCacheKey($clientId));
    }

    private static function webhookCacheKey($clientId): string
    {
        return 'integration_webhook_targets:' . $clientId;
    }
}
