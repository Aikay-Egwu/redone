<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tasks\ToggleTaskStepAction;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Checklist-step endpoints for the mobile client.
 */
class TaskStepApiController extends Controller
{
    /**
     * Append a checklist step to a task.
     *
     * The sort order defaults to the end of the existing list so the mobile
     * client never has to compute it.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'is_completed' => ['sometimes', 'boolean'],
        ]);

        $step = $task->steps()->create([
            'title' => $validated['title'],
            'is_completed' => $validated['is_completed'] ?? false,
            'sort_order' => (int) $task->steps()->max('sort_order') + 1,
        ]);

        return response()->json(['data' => $step], 201);
    }

    /**
     * Toggle a step's completion state.
     */
    public function toggle(Request $request, TaskStep $step, ToggleTaskStepAction $toggleStep): JsonResponse
    {
        $this->authorize('update', $step->task);

        return response()->json(['data' => $toggleStep->execute($step)]);
    }
}
