<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One webhook to send to an integration (transactional outbox).
 *
 * Rows are written in the same transaction as the task change that caused them,
 * so a rolled-back change never produces a webhook.
 */
class IntegrationWebhookDelivery extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED    = 'failed';

    public $table = 'integration_webhook_deliveries';

    protected $fillable = [
        'uuid',
        'integration_id',
        'task_id',
        'event',
        'payload',
        'status',
        'attempts',
        'next_attempt_at',
    ];

    protected $casts = [
        'attempts'        => 'integer',
        'next_attempt_at' => 'datetime',
        'locked_until'    => 'datetime',
        'delivered_at'    => 'datetime',
    ];

    public function integration()
    {
        return $this->belongsTo(Integration::class);
    }
}
