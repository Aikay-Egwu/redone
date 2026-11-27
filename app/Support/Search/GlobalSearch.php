<?php

namespace App\Support\Search;

use App\Models\Organisation;
use App\Models\Project;
use App\Models\SavedView;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Global search across task titles, notes and comments, plus projects and
 * organisations the user can already see.
 *
 * The search is intentionally LIKE-based: it works on SQLite and MySQL with
 * no extra index management, and visibility always starts from the same
 * scopes the task board uses.
 */
final class GlobalSearch
{
    /**
     * Remove LIKE wildcards so free-text input cannot broaden its own scope.
     */
    public static function clean(string $query): string
    {
        return trim((string) preg_replace('/[%_]+/', ' ', $query));
    }

    /**
     * Apply the free-text condition to a task query.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public static function applyToTasks(Builder $query, string $term): Builder
    {
        $like = '%'.$term.'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query->where('title', 'like', $like)
                ->orWhere('notes', 'like', $like)
                ->orWhereHas('comments', fn (Builder $comments) => $comments->where('body', 'like', $like));
        });
    }

    /**
     * @return array{
     *     tasks: array<int, array<string, mixed>>,
     *     projects: array<int, array<string, mixed>>,
     *     organisations: array<int, array<string, mixed>>,
     *     saved_views: array<int, mixed>
     * }
     */
    public static function run(User $user, string $query): array
    {
        $term = self::clean($query);

        if (mb_strlen($term) < 2) {
            return ['tasks' => [], 'projects' => [], 'organisations' => [], 'saved_views' => []];
        }

        $like = '%'.$term.'%';

        $tasks = self::applyToTasks(Task::query()->visibleTo($user), $term)
            ->with('project:id,name')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get(['id', 'title', 'status', 'priority', 'project_id'])
            ->map(fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $task->priority,
                'project' => $task->project?->only(['id', 'name']),
            ])
            ->all();

        $projects = Project::query()
            ->visibleTo($user)
            ->where('name', 'like', $like)
            ->with('organisation:id,name')
            ->orderBy('name')
            ->limit(4)
            ->get(['id', 'name', 'organisation_id'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'organisation' => $project->organisation?->only(['id', 'name']),
            ])
            ->all();

        $organisations = $user->organisations()
            ->where('name', 'like', $like)
            ->orderBy('name')
            ->limit(4)
            ->get(['organisations.id', 'organisations.name'])
            ->map(fn (Organisation $organisation): array => [
                'id' => $organisation->id,
                'name' => $organisation->name,
            ])
            ->all();

        $savedViews = SavedView::query()
            ->where('user_id', $user->id)
            ->where('name', 'like', $like)
            ->latest()
            ->limit(4)
            ->get()
            ->map(fn (SavedView $view): array => [
                'id' => $view->id,
                'name' => $view->name,
                'filters' => $view->filters,
            ])
            ->all();

        return [
            'tasks' => $tasks,
            'projects' => $projects,
            'organisations' => $organisations,
            'saved_views' => $savedViews,
        ];
    }
}
