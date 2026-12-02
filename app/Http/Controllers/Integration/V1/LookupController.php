<?php

namespace App\Http\Controllers\Integration\V1;

use App\Models\Location;
use App\Services\Integration\TaskPresenter;
use App\Services\Integration\WebhookService;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    /**
     * GET /api/integration/v1/lookups
     * Every enumerated value the API accepts or returns.
     */
    public function lookups()
    {
        $describe = fn (array $map) => collect($map)
            ->map(fn ($description, $code) => ['code' => $code, 'description' => $description])
            ->values();

        return $this->ok([
            'task_types' => [
                ['code' => 'SAMPLE', 'description' => 'Individual samples, each scanned by barcode.'],
                ['code' => 'BOX',    'description' => 'Sealed boxes / bags counted as units.'],
            ],
            'task_statuses'             => $describe(TaskPresenter::STATUS_DESCRIPTIONS),
            'sample_receiving_statuses' => array_values(array_unique(TaskPresenter::RECEIVING_STATUS)),
            'webhook_events'            => $describe(WebhookService::EVENTS),
        ]);
    }

    /**
     * GET /api/integration/v1/locations
     * Active pickup / drop-off locations linked to the caller's client account.
     */
    public function locations(Request $request)
    {
        $locations = $this->client($request)
            ->locations()
            ->orderBy('locations.name')
            ->get()
            ->map(fn (Location $location) => TaskPresenter::location($location));

        return $this->ok($locations);
    }
}
