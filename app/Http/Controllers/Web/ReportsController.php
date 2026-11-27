<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Support\Reporting\ProgressRollup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reporting hub: progress rollups, workload, calendar feeds and webhooks.
 */
class ReportsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->with('organisation:id,name')
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn (Builder $query) => $query->where('status', 'done'),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'organisation_id']);

        $teams = Team::query()
            ->whereHas('project', fn (Builder $project) => $project->visibleTo($user))
            ->with('project:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'project_id']);

        $openTasks = Task::query()
            ->visibleTo($user)
            ->where('status', '!=', 'done')
            ->with('assignees:id,name')
            ->get(['id', 'status']);

        return Inertia::render('Reports/Index', [
            'projects' => $projects->map(fn (Project $project): array => [
                ...$project->toArray(),
                'progress' => ProgressRollup::forProject($project->id),
            ]),
            'teams' => $teams->map(fn (Team $team): array => [
                ...$team->toArray(),
                'progress' => ProgressRollup::forTeam($team),
            ]),
            'workload' => ProgressRollup::workload($openTasks),
            'calendar_feeds' => $user->calendarFeeds()
                ->with(['project:id,name', 'team:id,name'])
                ->latest()
                ->get(),
            'organisations' => $this->adminOrganisations($user),
        ]);
    }

    /**
     * Organisations the user can manage, each with its webhook endpoints.
     *
     * @return array<int, Organisation>
     */
    private function adminOrganisations(User $user): array
    {
        return $user->organisations()
            ->with('webhooks:id,organisation_id,name,url,event,is_active,last_triggered_at,last_status')
            ->orderBy('name')
            ->get()
            ->filter(fn (Organisation $organisation): bool => $organisation->hasAdmin($user))
            ->values()
            ->all();
    }
}
