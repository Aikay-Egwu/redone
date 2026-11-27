<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a new comment (with optional mentions and one attachment).
 */
class StoreCommentRequest extends FormRequest
{
    /**
     * Commenting requires the same access as viewing the task.
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && $this->user()->can('view', $task);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $task = $this->route('task');
        $mentionable = $task instanceof Task ? $this->mentionableIds($task) : [];

        return [
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('comments', 'id')
                    ->where('commentable_type', Task::class)
                    ->where('commentable_id', $task instanceof Task ? $task->id : 0),
            ],
            'mentioned_user_ids' => ['nullable', 'array', 'max:50'],
            'mentioned_user_ids.*' => ['integer', Rule::in($mentionable)],
            'file' => ['nullable', 'file', 'max:10240'],
        ];
    }

    /**
     * Users that may be @mentioned: organisation members, assignees and the
     * creator. Mentions outside that circle would alert people who cannot
     * even open the task.
     *
     * @return array<int, int>
     */
    private function mentionableIds(Task $task): array
    {
        $task->loadMissing('project.organisation');

        $ids = collect([$task->created_by]);

        if ($task->project?->organisation !== null) {
            $ids = $ids->merge(
                $task->project->organisation->members()->pluck('users.id'),
            );
        }

        return $ids
            ->merge($task->assignees()->pluck('users.id'))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
