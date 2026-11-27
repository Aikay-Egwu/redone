<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tasks\CreateTaskAction;
use App\Actions\Tasks\UpdateTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\IngestTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Support\Tasks\TaskDetailBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class TaskApiController extends Controller
{
    /**
     * List the tasks the authenticated user is allowed to see.
     *
     * Supports the same filters as the web index (project, status) and is
     * paginated so large workspaces stay responsive on mobile. Completed
     * tasks are hidden unless the client asks for that status explicitly.
     */
    public function index(Request $request): JsonResponse
    {
        $tasks = Task::query()
            ->visibleTo($request->user())
            ->with(['project:id,name', 'team:id,name', 'assignees:id,name,email', 'steps'])
            ->withCount([
                'blockers as open_blockers_count' => fn (Builder $query) => $query->where('status', '!=', 'done'),
                'comments',
                'attachments',
                'subtasks',
            ])
            ->when($request->filled('project_id'), fn ($query) => $query->where('project_id', $request->integer('project_id')))
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->input('status')),
                fn ($query) => $query->where('status', '!=', 'done'),
            )
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->input('priority')))
            ->when($request->boolean('personal_only'), fn ($query) => $query->whereNull('project_id'))
            ->latest()
            ->paginate($request->integer('per_page', 25));

        return response()->json($tasks);
    }

    /**
     * Create a task owned by the authenticated user.
     */
    public function store(StoreTaskRequest $request, CreateTaskAction $createTask): JsonResponse
    {
        $task = $createTask->execute($request->user(), $request->validated());

        return response()->json(['data' => $task], 201);
    }

    /**
     * Create a task from a share-sheet payload or a mobile shortcut.
     *
     * Sharing is often just a URL or a block of text, so the title is derived
     * when the client cannot supply one.
     */
    public function ingest(IngestTaskRequest $request, CreateTaskAction $createTask): JsonResponse
    {
        $data = $request->validated();
        $text = trim((string) ($data['text'] ?? ''));
        $url = $data['url'] ?? null;

        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            $title = $text !== ''
                ? Str::limit(Str::squish(Str::before($text, "\n")), 120, '')
                : ($url !== null ? Str::limit($url, 120, '') : 'Shared Task');
        }

        $notes = $text;

        if ($url !== null) {
            $notes = trim($notes.($notes !== '' ? "\n\n" : '').'Source: '.$url);
        }

        $task = $createTask->execute($request->user(), [
            'title' => $title,
            'notes' => $notes !== '' ? $notes : null,
            'project_id' => $data['project_id'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
        ]);

        return response()->json(['data' => $task], 201);
    }

    /**
     * Show a single task with everything the mobile detail sheet needs.
     */
    public function show(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return response()->json([
            'data' => TaskDetailBuilder::build($task, $request->user()),
        ]);
    }

    /**
     * Update a task; the action keeps status/completed_at in sync.
     */
    public function update(UpdateTaskRequest $request, Task $task, UpdateTaskAction $updateTask): JsonResponse
    {
        $updated = $updateTask->execute($request->user(), $task, $request->validated());

        return response()->json(['data' => $updated]);
    }

    /**
     * Delete a task. Only the creator or a project admin may do this.
     */
    public function destroy(Request $request, Task $task): Response
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->noContent();
    }
}
