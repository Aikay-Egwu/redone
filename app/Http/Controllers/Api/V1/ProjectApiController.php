<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Projects\CreateProjectAction;
use App\Actions\Projects\DeleteProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Project endpoints for the mobile client.
 */
class ProjectApiController extends Controller
{
    /**
     * List the projects the authenticated user may see.
     */
    public function index(Request $request): JsonResponse
    {
        $projects = Project::query()
            ->visibleTo($request->user())
            ->with(['organisation:id,name', 'teams:id,project_id,name'])
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $projects]);
    }

    /**
     * Create a project owned by the authenticated user.
     */
    public function store(StoreProjectRequest $request, CreateProjectAction $createProject): JsonResponse
    {
        $project = $createProject->execute($request->user(), $request->validated());

        return response()->json(['data' => $project], 201);
    }

    /**
     * Show a project with its teams, members and tasks.
     */
    public function show(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        return response()->json([
            'data' => $project->load(['organisation', 'teams.members', 'tasks']),
        ]);
    }

    /**
     * Update project details, dates or status.
     */
    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $project->update($request->validated());

        return response()->json(['data' => $project->fresh()]);
    }

    /**
     * Delete a project; its tasks are detached and become personal.
     */
    public function destroy(Request $request, Project $project, DeleteProjectAction $deleteProject): Response
    {
        $this->authorize('delete', $project);

        $deleteProject->execute($project);

        return response()->noContent();
    }
}
