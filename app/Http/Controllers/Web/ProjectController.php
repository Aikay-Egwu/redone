<?php

namespace App\Http\Controllers\Web;

use App\Actions\Projects\CreateProjectAction;
use App\Actions\Projects\DeleteProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\Team;
use App\Support\Reporting\ProgressRollup;
use App\Support\Tasks\ProjectPicker;
use App\Support\Tasks\TaskListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inertia transport for projects.
 */
class ProjectController extends Controller
{
    /**
     * List every project the authenticated user can reach, with its
     * organisation and task progress.
     */
    public function index(Request $request): Response
    {
        $projects = Project::query()
            ->visibleTo($request->user())
            ->with('organisation:id,name')
            ->withCount(['tasks', 'teams'])
            ->orderBy('name')
            ->get()
            ->map(fn (Project $project): array => [
                ...$project->toArray(),
                'progress' => ProgressRollup::forProject($project->id),
            ]);

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
        ]);
    }

    /**
     * Show a project with its teams, members and tasks.
     */
    public function show(Request $request, Project $project): Response
    {
        $this->authorize('view', $project);

        $project->load([
            'organisation:id,name',
            'organisation.members:id,name,email',
            'teams.members:id,name,email',
        ]);

        // Finished work stays on the page: the summary counts open and done
        // tasks, and the rows carry the counters the detail sheet refreshes.
        $project->setRelation(
            'tasks',
            TaskListQuery::apply($project->tasks()->getQuery())
                ->orderBy('position')
                ->latest()
                ->get(),
        );

        $teams = $project->teams->map(fn (Team $team): array => [
            ...$team->toArray(),
            'progress' => ProgressRollup::forTeam($team),
        ]);

        return Inertia::render('Projects/Show', [
            'project' => [
                ...$project->toArray(),
                'teams' => $teams,
            ],
            'progress' => ProgressRollup::forProject($project->id),
            'can_manage' => $request->user()->can('update', $project),
            'projects' => ProjectPicker::for($request->user()),
        ]);
    }

    /**
     * Create a project owned by the authenticated user.
     */
    public function store(StoreProjectRequest $request, CreateProjectAction $createProject): RedirectResponse
    {
        $project = $createProject->execute($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project added.')]);

        return redirect()->route('projects.show', $project);
    }

    /**
     * Update project details, dates or status.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project updated.')]);

        return back();
    }

    /**
     * Delete a project. Its tasks are detached and become personal so no
     * task history is lost with the project.
     */
    public function destroy(Request $request, Project $project, DeleteProjectAction $deleteProject): RedirectResponse
    {
        $this->authorize('delete', $project);

        $organisationId = $project->organisation_id;

        $deleteProject->execute($project);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project deleted.')]);

        return $organisationId !== null
            ? redirect()->route('organisations.show', $organisationId)
            : redirect()->route('dashboard');
    }
}
