<?php

namespace App\Services\Integration;

use App\Models\Location;
use App\Models\Sample;
use App\Models\Task;
use Carbon\CarbonInterface;

/**
 * The public JSON shape of tasks, locations and samples in the Integration API.
 * API responses and webhook payloads both use it so the two never drift apart.
 */
class TaskPresenter
{
    public const STATUS_DESCRIPTIONS = [
        'NEW'         => 'Task created, waiting for the driver to collect the samples.',
        'COLLECTED'   => 'Samples collected from the pickup location.',
        'IN_FREEZER'  => 'Samples placed in intermediate cold storage.',
        'OUT_FREEZER' => 'Samples taken out of cold storage, on the way to the destination.',
        'CLOSED'      => 'Samples delivered to the destination. Final state.',
        'NO_SAMPLES'  => 'The driver reached the pickup location and there were no samples. Final state.',
    ];

    public const RECEIVING_STATUS = [
        'YES'  => 'RECEIVED',
        'NO'   => 'PENDING',
        'LOST' => 'LOST',
    ];

    /**
     * Relations to eager-load before calling task().
     */
    public const TASK_RELATIONS = ['from', 'to', 'driver:id,name', 'integrationLink'];

    /**
     * @param  int|null  $forIntegrationId  only expose the external reference to the
     *                                      integration that created the task.
     */
    public static function task(Task $task, ?int $forIntegrationId = null, bool $withSamples = false): array
    {
        $link = $task->relationLoaded('integrationLink') ? $task->integrationLink : $task->integrationLink()->first();

        $data = [
            'id'                 => $task->id,
            'external_reference' => ($link && (int) $link->integration_id === $forIntegrationId) ? $link->external_reference : null,
            'status'             => $task->status,
            'task_type'          => $task->task_type,
            'from_location'      => self::locationRef($task->from, $task->from_location),
            'to_location'        => self::locationRef($task->to, $task->to_location),
            'pickup_time'        => self::date($task->pickup_time),
            'dropoff_time'       => self::date($task->dropoff_time),
            'notes'              => $task->description,
            'driver'             => $task->driver ? ['name' => $task->driver->name] : null,
            'samples_count'      => (int) ($task->samples_count ?? $task->samples()->count()),
            'timeline'           => [
                'created_at'     => self::date($task->created_at),
                'collected_at'   => self::date($task->collection_date),
                'in_freezer_at'  => self::date($task->freezer_date),
                'out_freezer_at' => self::date($task->freezer_out_date),
                'delivered_at'   => self::date($task->close_date),
                'no_samples_at'  => self::date($task->no_samples_date),
            ],
            'updated_at'         => self::date($task->updated_at),
        ];

        if ($withSamples) {
            $data['samples'] = $task->samples()
                ->orderBy('id')
                ->get()
                ->map(fn (Sample $sample) => self::sample($sample))
                ->all();
        }

        return $data;
    }

    public static function sample(Sample $sample): array
    {
        return [
            'barcode'          => $sample->barcode_id,
            'sample_type'      => $sample->sample_type,
            'temperature_type' => $sample->temperature_type,
            'bag_code'         => $sample->bag_code,
            'receiving_status' => self::RECEIVING_STATUS[$sample->confirmed_by_client] ?? 'PENDING',
            'scanned_at'       => self::date($sample->created_at),
        ];
    }

    public static function location(Location $location): array
    {
        return [
            'id'           => $location->id,
            'name'         => $location->name,
            'arabic_name'  => $location->arabic_name,
            'city'         => $location->city,
            'neighborhood' => $location->neighborhood,
            'lat'          => $location->lat !== null ? (float) $location->lat : null,
            'lng'          => $location->lng !== null ? (float) $location->lng : null,
        ];
    }

    private static function locationRef(?Location $location, $fallbackId): ?array
    {
        if ($location) {
            return ['id' => $location->id, 'name' => $location->name, 'arabic_name' => $location->arabic_name];
        }

        // Location since disabled (hidden by its global scope): keep the id.
        return $fallbackId ? ['id' => (int) $fallbackId, 'name' => null, 'arabic_name' => null] : null;
    }

    private static function date($value): ?string
    {
        return $value instanceof CarbonInterface ? $value->toIso8601String() : null;
    }
}
