<?php

namespace App\Http\Controllers\Integration\V1;

use App\Models\Task;
use App\Services\Integration\IntegrationTaskService;
use App\Services\Integration\TaskPresenter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    /**
     * POST /api/integration/v1/tasks
     *
     * 201 = created. 200 = a task with the same external_reference already
     * existed and is returned unchanged (safe to retry).
     */
    public function store(Request $request, IntegrationTaskService $service)
    {
        $data = $request->validate([
            'external_reference' => ['nullable', 'string', 'max:191'],
            'from_location_id'   => ['required', 'integer'],
            'to_location_id'     => ['required', 'integer', 'different:from_location_id'],
            'task_type'          => ['required', Rule::in(array_keys(Task::TASK_TYPE_SELECT))],
            'pickup_time'        => ['required', 'date'],
            'dropoff_time'       => ['required', 'date', 'after_or_equal:pickup_time'],
            'notes'              => ['nullable', 'string', 'max:1000'],
        ]);

        $this->assertClientLocations($request, $data);

        $integration = $this->integration($request);
        [$task, $created] = $service->create($integration, $data);

        $task->load(TaskPresenter::TASK_RELATIONS)->loadCount('samples');

        return $this->ok(
            TaskPresenter::task($task, $integration->id),
            $created ? 201 : 200,
            ['created' => $created]
        );
    }

    /**
     * GET /api/integration/v1/tasks
     * Filters: status, external_reference, pickup_from, pickup_to, updated_since, per_page, page
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status'             => ['nullable', Rule::in(array_keys(Task::STATUS_SELECT))],
            'external_reference' => ['nullable', 'string', 'max:191'],
            'pickup_from'        => ['nullable', 'date'],
            'pickup_to'          => ['nullable', 'date'],
            'updated_since'      => ['nullable', 'date'],
            'per_page'           => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $integration = $this->integration($request);
        $tz          = config('app.timezone');

        $page = $this->clientTasks($request)
            ->with(TaskPresenter::TASK_RELATIONS)
            ->withCount('samples')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['external_reference'] ?? null, fn ($q, $reference) => $q->whereHas(
                'integrationLink',
                fn ($link) => $link->where('integration_id', $integration->id)->where('external_reference', $reference)
            ))
            ->when($filters['pickup_from'] ?? null, fn ($q, $d) => $q->where('pickup_time', '>=', Carbon::parse($d, $tz)->setTimezone($tz)))
            ->when($filters['pickup_to'] ?? null, fn ($q, $d) => $q->where('pickup_time', '<=', Carbon::parse($d, $tz)->setTimezone($tz)))
            ->when($filters['updated_since'] ?? null, fn ($q, $d) => $q->where('updated_at', '>=', Carbon::parse($d, $tz)->setTimezone($tz)))
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 25)
            ->withQueryString();

        return $this->ok(
            $page->getCollection()->map(fn (Task $task) => TaskPresenter::task($task, $integration->id))->values(),
            200,
            [
                'current_page' => $page->currentPage(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
                'last_page'    => $page->lastPage(),
            ]
        );
    }

    /**
     * GET /api/integration/v1/tasks/{id}
     * Full task with its samples.
     */
    public function show(Request $request, int $id)
    {
        $task = $this->clientTasks($request)
            ->with(TaskPresenter::TASK_RELATIONS)
            ->withCount('samples')
            ->find($id);

        if (!$task) {
            return $this->error('not_found', 'Task not found.', 404);
        }

        return $this->ok(TaskPresenter::task($task, $this->integration($request)->id, true));
    }

    private function clientTasks(Request $request)
    {
        return Task::query()->where('billing_client', $this->client($request)->id);
    }

    /**
     * Both locations must be active and linked to the caller's client.
     */
    private function assertClientLocations(Request $request, array $data): void
    {
        $allowed = $this->client($request)
            ->locations()
            ->whereIn('locations.id', [$data['from_location_id'], $data['to_location_id']])
            ->pluck('locations.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $errors = [];

        foreach (['from_location_id', 'to_location_id'] as $field) {
            if (!in_array((int) $data[$field], $allowed, true)) {
                $errors[$field] = ['Unknown location, or not available to your account. See GET /locations.'];
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
