<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Support\Reporting\ProgressRollup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Landing page for authenticated users: a read-only summary of their workload.
 *
 * Every number is scoped by {@see Task::scopeVisibleTo()} and
 * {@see Project::scopeVisibleTo()} so the dashboard never reveals work the
 * policies would reject elsewhere in the app.
 */
class DashboardController extends Controller
{
    /**
     * Collect the task, project, team and organisation statistics for the user.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        // Base query for every task aggregate; cloned so the scopes stay intact.
        $tasks = Task::query()->visibleTo($user);

        /** @var Collection<string, int|string> $byStatus */
        $byStatus = (clone $tasks)
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        /** @var Collection<string, int|string> $byPriority */
        $byPriority = (clone $tasks)
            ->where('status', '!=', 'done')
            ->select('priority', DB::raw('count(*) as aggregate'))
            ->groupBy('priority')
            ->pluck('aggregate', 'priority');

        $total = array_sum($this->ints($byStatus));
        $completed = $this->countFor($byStatus, 'done');

        return Inertia::render('dashboard', [
            'stats' => [
                'tasks' => [
                    'total' => $total,
                    'open' => $total - $completed,
                    'completed' => $completed,
                    'overdue' => $this->overdueCount(clone $tasks),
                    'due_today' => (clone $tasks)
                        ->where('status', '!=', 'done')
                        ->whereDate('expected_date', today())
                        ->count(),
                    'completed_this_week' => (clone $tasks)
                        ->whereNotNull('completed_at')
                        ->where('completed_at', '>=', now()->subDays(7))
                        ->count(),
                    'assigned_to_me' => (clone $tasks)
                        ->where('status', '!=', 'done')
                        ->whereHas('assignees', fn (Builder $assignees) => $assignees->where('users.id', $user->id))
                        ->count(),
                    'completion_rate' => $total > 0 ? (int) round($completed / $total * 100) : 0,
                ],
                'projects' => ['total' => Project::query()->visibleTo($user)->count()],
                'teams' => [
                    'total' => Team::query()
                        ->whereHas('members', fn (Builder $members) => $members->where('users.id', $user->id))
                        ->count(),
                ],
                'organisations' => ['total' => $user->organisations()->count()],
            ],
            'tasksByStatus' => [
                'todo' => $this->countFor($byStatus, 'todo'),
                'in_progress' => $this->countFor($byStatus, 'in_progress'),
                'review' => $this->countFor($byStatus, 'review'),
                'done' => $completed,
            ],
            'tasksByPriority' => [
                'low' => $this->countFor($byPriority, 'low'),
                'medium' => $this->countFor($byPriority, 'medium'),
                'high' => $this->countFor($byPriority, 'high'),
                'urgent' => $this->countFor($byPriority, 'urgent'),
            ],
            'projects' => $this->activeProjects($user),
            'organisations' => $user->organisations()
                ->withCount(['members', 'projects'])
                ->orderBy('name')
                ->limit(3)
                ->get(['id', 'name']),
            'upcoming' => $this->upcomingTasks(clone $tasks),
            'workload' => ProgressRollup::workload(
                (clone $tasks)
                    ->where('status', '!=', 'done')
                    ->with('assignees:id,name')
                    ->get(['id', 'status']),
            ),
        ]);
    }

    /**
     * Open tasks whose expected date has already passed.
     *
     * @param  Builder<Task>  $tasks
     */
    private function overdueCount(Builder $tasks): int
    {
        return $tasks
            ->where('status', '!=', 'done')
            ->whereNotNull('expected_date')
            ->whereDate('expected_date', '<', today())
            ->count();
    }

    /**
     * The next few tasks that have a due date, soonest first.
     *
     * @param  Builder<Task>  $tasks
     * @return EloquentCollection<int, Task>
     */
    private function upcomingTasks(Builder $tasks): EloquentCollection
    {
        return $tasks
            ->where('status', '!=', 'done')
            ->whereNotNull('expected_date')
            ->with('project:id,name')
            ->orderBy('expected_date')
            ->limit(5)
            ->get(['id', 'project_id', 'title', 'priority', 'status', 'expected_date']);
    }

    /**
     * Visible projects with their task progress, most recently touched first.
     *
     * @return Collection<int, mixed>
     */
    private function activeProjects(User $user): Collection
    {
        return Project::query()
            ->visibleTo($user)
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn (Builder $query) => $query->where('status', 'done'),
            ])
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get(['id', 'name', 'status', 'updated_at'])
            ->map(function (Project $project): array {
                /** @var array<string, mixed> $row */
                $row = $project->toArray();
                $row['progress'] = ProgressRollup::forProject($project->id);

                return $row;
            });
    }

    /**
     * Read a grouped count while tolerating a missing key.
     *
     * @param  Collection<string, int|string>  $counts
     */
    private function countFor(Collection $counts, string $key): int
    {
        return (int) ($counts->get($key) ?? 0);
    }

    /**
     * Cast grouped counts to integers so the JSON payload has no strings.
     *
     * @param  Collection<string, int|string>  $counts
     * @return array<string, int>
     */
    private function ints(Collection $counts): array
    {
        return $counts->map(fn (int|string $count): int => (int) $count)->all();
    }
}
