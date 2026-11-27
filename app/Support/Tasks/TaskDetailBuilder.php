<?php

namespace App\Support\Tasks;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds the payload behind a task's detail sheet.
 *
 * Shared by the web sheet endpoint and the mobile API so both transports
 * expose the same collaboration data in the same shape.
 */
final class TaskDetailBuilder
{
    /**
     * @return array<string, mixed>
     */
    public static function build(Task $task, User $user): array
    {
        $task->load([
            'project:id,name,organisation_id',
            'project.organisation:id,name',
            'project.organisation.members:id,name,email',
            'team:id,name,project_id',
            'assignees:id,name,email',
            'steps',
            'creator:id,name,email',
        ]);
        $task->loadCount(['comments', 'attachments', 'subtasks']);

        $comments = $task->comments()
            ->with(['user:id,name,email', 'mentionedUsers:id,name,email', 'attachments'])
            ->oldest()
            ->get();

        return [
            'task' => $task,
            'comments' => $comments->map(fn (Comment $comment): array => self::commentPayload($comment))->all(),
            'activities' => self::activities($task),
            'attachments' => self::attachments($task),
            'blockers' => self::references($task->blockers()->orderBy('title')->get()),
            'blocking' => self::references($task->blocking()->orderBy('title')->get()),
            'subtasks' => self::subtasks($task),
            'members' => self::members($task),
            'linkable_tasks' => self::linkableTasks($task, $user),
        ];
    }

    /**
     * Serialise one comment, including mention chips and signed file URLs.
     *
     * @return array<string, mixed>
     */
    public static function commentPayload(Comment $comment): array
    {
        return [
            'id' => $comment->id,
            'parent_id' => $comment->parent_id,
            'body' => $comment->body,
            'created_at' => $comment->created_at?->toIso8601String(),
            'user' => $comment->user,
            'mentioned_users' => $comment->mentionedUsers,
            'attachments' => $comment->attachments
                ->map(fn (Attachment $attachment): array => [
                    'id' => $attachment->id,
                    'name' => $attachment->name,
                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size,
                    'download_url' => $attachment->downloadUrl(),
                ])
                ->all(),
        ];
    }

    /**
     * Serialise one attachment with a fresh signed download URL.
     *
     * @return array<string, mixed>
     */
    public static function attachmentPayload(Attachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'name' => $attachment->name,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
            'created_at' => $attachment->created_at?->toIso8601String(),
            'user' => $attachment->user,
            'download_url' => $attachment->downloadUrl(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function activities(Task $task): array
    {
        return $task->activities()
            ->with('user:id,name,email')
            ->limit(50)
            ->get()
            ->map(fn ($activity): array => [
                'id' => $activity->id,
                'action' => $activity->action,
                'field' => $activity->field,
                'old_value' => $activity->old_value,
                'new_value' => $activity->new_value,
                'user' => $activity->user,
                'created_at' => $activity->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function attachments(Task $task): array
    {
        return $task->attachments()
            ->with('user:id,name,email')
            ->latest()
            ->get()
            ->map(fn ($attachment): array => self::attachmentPayload($attachment))
            ->all();
    }

    /**
     * Map task models to the compact shape the links panel renders.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<int, array{id: int, title: string, status: string, priority: string}>
     */
    private static function references(Collection $tasks): array
    {
        return $tasks
            ->map(fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $task->priority,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function subtasks(Task $task): array
    {
        return $task->subtasks()
            ->with('assignees:id,name,email')
            ->get()
            ->map(fn (Task $subtask): array => [
                'id' => $subtask->id,
                'title' => $subtask->title,
                'status' => $subtask->status,
                'priority' => $subtask->priority,
                'expected_date' => $subtask->expected_date?->toIso8601String(),
                'assignees' => $subtask->assignees,
            ])
            ->all();
    }

    /**
     * Everyone that can be @mentioned on this task.
     *
     * @return array<int, array{id: int, name: string, email: string}>
     */
    private static function members(Task $task): array
    {
        $members = collect();

        if ($task->project?->organisation !== null) {
            $members = $members->merge(
                $task->project->organisation->members->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ]),
            );
        }

        $members = $members
            ->merge($task->assignees->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]))
            ->push([
                'id' => $task->creator->id,
                'name' => $task->creator->name,
                'email' => $task->creator->email,
            ]);

        return $members->unique('id')->values()->all();
    }

    /**
     * Tasks the viewer could link as blockers.
     *
     * @return array<int, array{id: int, title: string, status: string}>
     */
    private static function linkableTasks(Task $task, User $user): array
    {
        return Task::query()
            ->visibleTo($user)
            ->whereKeyNot($task->id)
            ->orderBy('title')
            ->limit(100)
            ->get(['id', 'title', 'status'])
            ->map(fn (Task $candidate): array => [
                'id' => $candidate->id,
                'title' => $candidate->title,
                'status' => $candidate->status,
            ])
            ->all();
    }
}
