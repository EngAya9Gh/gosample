<?php

namespace App\Http\Controllers\Integration\V1;

use App\Models\Sample;
use App\Services\Integration\TaskPresenter;
use Illuminate\Http\Request;

class SampleController extends Controller
{
    /**
     * GET /api/integration/v1/samples/{barcode}
     * Latest scan of a barcode on one of the caller's tasks, with its task.
     */
    public function show(Request $request, string $barcode)
    {
        $clientId = $this->client($request)->id;

        $sample = Sample::where('barcode_id', $barcode)
            ->whereHas('task', fn ($q) => $q->where('billing_client', $clientId))
            ->with(['task' => fn ($q) => $q->with(TaskPresenter::TASK_RELATIONS)->withCount('samples')])
            ->orderByDesc('id')
            ->first();

        if (!$sample) {
            return $this->error('not_found', 'No sample with this barcode on your tasks.', 404);
        }

        return $this->ok(
            TaskPresenter::sample($sample) + [
                'task' => TaskPresenter::task($sample->task, $this->integration($request)->id),
            ]
        );
    }
}
