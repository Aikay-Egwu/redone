<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDependencyRequest;
use App\Models\Task;
use App\Models\TaskActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskDependencyApiController extends Controller
{
    /**
     * Flag the task as blocked by another task.
     */
    public function store(StoreDependencyRequest $request, Task $task): JsonResponse
    {
        $blocker = Task::findOrFail($request->integer('depends_on_task_id'));

        $task->blockers()->syncWithoutDetaching([$blocker->id]);

        TaskActivity::record($task, $request->user(), 'dependency_added', 'blocked_by', null, $blocker->title);

        return response()->json(['data' => $this->blockers($task)], 201);
    }

    /**
     * Remove a blocker link.
     */
    public function destroy(Request $request, Task $task, Task $blocker): JsonResponse
    {
        $this->authorize('update', $task);
        $this->authorize('view', $blocker);

        $task->blockers()->detach($blocker->id);

        TaskActivity::record($task, $request->user(), 'dependency_removed', 'blocked_by', $blocker->title, null);

        return response()->json(['data' => $this->blockers($task)]);
    }

    /**
     * @return array<int, array{id: int, title: string, status: string, priority: string}>
     */
    private function blockers(Task $task): array
    {
        return $task->blockers()
            ->orderBy('title')
            ->get(['tasks.id', 'tasks.title', 'tasks.status', 'tasks.priority'])
            ->map(fn (Task $blocker): array => [
                'id' => $blocker->id,
                'title' => $blocker->title,
                'status' => $blocker->status,
                'priority' => $blocker->priority,
            ])
            ->all();
    }
}
