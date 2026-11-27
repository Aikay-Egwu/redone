<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "My Day": the open work that needs attention now, grouped into four slices.
 *
 * Every slice starts from {@see Task::scopeVisibleTo()} so the page can never
 * reveal another user's tasks. Reminders are the unsent ones already due by
 * the end of today, which is exactly what the minute scheduler will deliver.
 */
class MyDayController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = today();

        // Plain ranges instead of whereDate(): the index on expected_date is
        // usable and the boundaries stay easy to reason about.
        $startOfToday = $today->copy()->startOfDay();
        $endOfToday = $today->copy()->endOfDay();
        $endOfNextWeek = $today->copy()->addDays(7)->endOfDay();

        $open = Task::query()
            ->visibleTo($user)
            ->where('status', '!=', 'done')
            ->with(['project:id,name', 'team:id,name', 'assignees:id,name,email', 'steps'])
            ->withCount([
                'blockers as open_blockers_count' => fn ($query) => $query->where('status', '!=', 'done'),
                'comments',
                'attachments',
                'subtasks',
            ]);

        $overdue = (clone $open)
            ->whereNotNull('expected_date')
            ->where('expected_date', '<', $startOfToday)
            ->orderBy('expected_date')
            ->get();

        $dueToday = (clone $open)
            ->where('expected_date', '>=', $startOfToday)
            ->where('expected_date', '<=', $endOfToday)
            ->orderBy('expected_date')
            ->get();

        $upcoming = (clone $open)
            ->where('expected_date', '>', $endOfToday)
            ->where('expected_date', '<=', $endOfNextWeek)
            ->orderBy('expected_date')
            ->get();

        $reminders = (clone $open)
            ->whereNotNull('reminder_at')
            ->whereNull('reminder_sent_at')
            ->where('reminder_at', '<=', $endOfToday)
            ->orderBy('reminder_at')
            ->get();

        return Inertia::render('MyDay/Index', [
            'sections' => [
                'overdue' => $this->section($overdue),
                'today' => $this->section($dueToday),
                'upcoming' => $this->section($upcoming),
                'reminders' => $this->section($reminders),
            ],
            'projects' => Project::query()
                ->visibleTo($user)
                ->with(['teams:id,project_id,name', 'organisation:id,name'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return array{count: int, tasks: Collection<int, Task>}
     */
    private function section(Collection $tasks): array
    {
        return [
            'count' => $tasks->count(),
            'tasks' => $tasks,
        ];
    }
}
