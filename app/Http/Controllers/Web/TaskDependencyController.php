<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDependencyRequest;
use App\Models\Task;
use App\Models\TaskActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Blocked by" links between tasks.
 */
class TaskDependencyController extends Controller
{
    /**
     * Flag one task as unable to start until another finishes.
     */
    public function store(StoreDependencyRequest $request, Task $task): RedirectResponse
    {
        $blocker = Task::findOrFail($request->integer('depends_on_task_id'));

        $task->blockers()->syncWithoutDetaching([$blocker->id]);

        TaskActivity::record($task, $request->user(), 'dependency_added', 'blocked_by', null, $blocker->title);

        return back();
    }

    /**
     * Remove a blocker link.
     */
    public function destroy(Request $request, Task $task, Task $blocker): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->authorize('view', $blocker);

        $task->blockers()->detach($blocker->id);

        TaskActivity::record($task, $request->user(), 'dependency_removed', 'blocked_by', $blocker->title, null);

        return back();
    }
}
