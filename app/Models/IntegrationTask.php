<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Links a task created through the Integration API to the caller's own reference.
 */
class IntegrationTask extends Model
{
    public $table = 'integration_tasks';

    protected $fillable = [
        'integration_id',
        'task_id',
        'external_reference',
    ];

    public function integration()
    {
        return $this->belongsTo(Integration::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}
