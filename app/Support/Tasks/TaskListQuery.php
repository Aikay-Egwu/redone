<?php

namespace App\Support\Tasks;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;

/**
 * The relations and counters every task list renders.
 *
 * Kept in one place so the task board, the completed page and the project
 * page all hydrate rows identically.
 */
final class TaskListQuery
{
    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public static function apply(Builder $query): Builder
    {
        return $query
            ->with([
                'project:id,name,organisation_id',
                'team:id,name,project_id',
                'assignees:id,name,email',
                'steps',
            ])
            ->withCount([
                'blockers as open_blockers_count' => fn (Builder $blockers) => $blockers->where('status', '!=', 'done'),
                'comments',
                'attachments',
                'subtasks',
            ]);
    }
}
