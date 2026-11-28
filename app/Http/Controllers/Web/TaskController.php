<?php

namespace App\Http\Controllers\Web;

use App\Actions\Tasks\CreateTaskAction;
use App\Actions\Tasks\UpdateTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Team;
use App\Support\Search\GlobalSearch;
use App\Support\Tasks\ProjectPicker;
use App\Support\Tasks\TaskDetailBuilder;
use App\Support\Tasks\TaskListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inertia transport for the task workspace.
 */
class TaskController extends Controller
{
    /**
     * Show the task board with the filters and project picker data.
     *
     * Finished work lives on the completed page, so the active views only
     * receive open tasks unless a status is requested explicitly. The Kanban
     * board is the exception: its Done column needs completed tasks, so the
     * board view defaults to every status.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $view = (string) $request->input('view', 'list');
        $status = $request->filled('status')
            ? (string) $request->input('status')
            : ($view === 'board' ? 'all' : 'open');

        $tasks = TaskListQuery::apply(Task::query()->visibleTo($user))
            ->when($request->filled('q'), fn (Builder $query) => GlobalSearch::applyToTasks(
                $query,
                GlobalSearch::clean((string) $request->input('q')),
            ))
            ->when($request->filled('project_id'), fn ($query) => $query->where('project_id', $request->integer('project_id')))
            ->when($request->filled('team_id'), fn ($query) => $query->where('team_id', $request->integer('team_id')))
            ->when($request->boolean('personal_only'), fn ($query) => $query->whereNull('project_id'))
            ->when(
                $request->input('assigned') === 'me',
                fn ($query) => $query->whereHas('assignees', fn (Builder $assignees) => $assignees->where('users.id', $user->id)),
            )
            ->when(
                $status !== 'all' && in_array($status, ['todo', 'in_progress', 'review', 'done'], true),
                fn ($query) => $query->where('status', $status),
            )
            ->when($status === 'open', fn ($query) => $query->where('status', '!=', 'done'))
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->input('priority')))
            ->when($request->filled('priorities'), fn ($query) => $query->whereIn('priority', (array) $request->input('priorities')))
            ->when($request->input('due') === 'overdue', fn ($query) => $query
                ->whereNotNull('expected_date')
                ->whereDate('expected_date', '<', today()))
            ->when($request->input('due') === 'today', fn ($query) => $query
                ->whereDate('expected_date', today()))
            ->when($request->input('due') === 'week', fn ($query) => $query
                ->whereDate('expected_date', '>=', today())
                ->whereDate('expected_date', '<=', today()->addDays(7)))
            ->orderBy('position')
            ->latest()
            ->get();

        // Deep links from @mention notifications open the sheet directly,
        // even when the task is finished and absent from the active list.
        $initialTask = null;

        if ($request->filled('task')) {
            $initialTask = TaskListQuery::apply(Task::query()->visibleTo($user))
                ->find($request->integer('task'));
        }

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'projects' => ProjectPicker::for($user),
            'teams' => Team::query()
                ->whereHas('project', fn (Builder $project) => $project->visibleTo($user))
                ->orderBy('name')
                ->get(['id', 'name', 'project_id']),
            'filters' => $request->only([
                'q',
                'project_id',
                'team_id',
                'personal_only',
                'assigned',
                'status',
                'priority',
                'priorities',
                'due',
                'view',
            ]),
            'saved_views' => $user->savedViews()->latest()->get(['id', 'name', 'filters']),
            'initial_task' => $initialTask,
        ]);
    }

    /**
     * Show the finished tasks, most recently completed first.
     */
    public function completed(Request $request): Response
    {
        $tasks = TaskListQuery::apply(Task::query()->visibleTo($request->user()))
            ->where('status', 'done')
            ->when($request->filled('project_id'), fn ($query) => $query->where('project_id', $request->integer('project_id')))
            ->orderByDesc('completed_at')
            ->get();

        return Inertia::render('Tasks/Completed', [
            'tasks' => $tasks,
            'projects' => ProjectPicker::for($request->user()),
            'filters' => $request->only(['project_id']),
        ]);
    }

    /**
     * Everything the detail sheet needs: discussion, audit trail, files,
     * subtasks, blockers and mentionable teammates.
     */
    public function detail(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return response()->json(TaskDetailBuilder::build($task, $request->user()));
    }

    /**
     * Create a task from the quick-add bar or the detail sheet.
     */
    public function store(StoreTaskRequest $request, CreateTaskAction $createTask): RedirectResponse
    {
        $createTask->execute($request->user(), $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $request->filled('parent_id') ? __('Subtask added.') : __('Task added.'),
        ]);

        return back();
    }

    /**
     * Apply partial task edits (status, priority, assignees, checklist).
     */
    public function update(UpdateTaskRequest $request, Task $task, UpdateTaskAction $updateTask): RedirectResponse
    {
        $wasDone = $task->status === 'done';

        $updated = $updateTask->execute($request->user(), $task, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => ! $wasDone && $updated->status === 'done'
                ? __('Task completed.')
                : __('Task updated.'),
        ]);

        return back();
    }

    /**
     * Drop a card into a Kanban column at a specific slot.
     */
    public function reorder(Request $request, Task $task, UpdateTaskAction $updateTask): RedirectResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['todo', 'in_progress', 'review', 'done'])],
            'position' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);

        $wasDone = $task->status === 'done';

        $updated = $updateTask->execute($request->user(), $task, $validated);

        if (! $wasDone && $updated->status === 'done') {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Task completed.')]);
        }

        return back();
    }

    /**
     * Delete a task.
     */
    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task deleted.')]);

        return back();
    }
}
