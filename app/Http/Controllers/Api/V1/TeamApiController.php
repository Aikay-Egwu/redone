<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Teams\AssignTeamMemberAction;
use App\Actions\Teams\CreateTeamAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Http\Requests\UpsertTeamMemberRequest;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Team endpoints for the mobile client.
 *
 * Registered as a shallow nested resource: index/store live under
 * `projects/{project}/teams`, everything else under `teams/{team}`.
 */
class TeamApiController extends Controller
{
    /**
     * List the teams of a project the user may view.
     */
    public function index(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        return response()->json([
            'data' => $project->teams()->with('members:id,name,email')->get(),
        ]);
    }

    /**
     * Create a team inside a project, including its initial members.
     */
    public function store(StoreTeamRequest $request, Project $project, CreateTeamAction $createTeam): JsonResponse
    {
        $team = $createTeam->execute($project, $request->validated());

        return response()->json(['data' => $team], 201);
    }

    /**
     * Show a team with its members.
     */
    public function show(Request $request, Team $team): JsonResponse
    {
        $this->authorize('view', $team->project);

        return response()->json([
            'data' => $team->load('members:id,name,email'),
        ]);
    }

    /**
     * Rename a team or change its description.
     */
    public function update(UpdateTeamRequest $request, Team $team): JsonResponse
    {
        $team->update($request->validated());

        return response()->json(['data' => $team->load('members:id,name,email')]);
    }

    /**
     * Delete a team; its tasks keep existing but lose their team assignment.
     */
    public function destroy(Request $request, Team $team): Response
    {
        $this->authorize('update', $team->project);

        // Keep tasks alive but unassigned from the retired team.
        $team->tasks()->update(['team_id' => null, 'updated_at' => now()]);

        $team->delete();

        return response()->noContent();
    }

    /**
     * Add a member to the team, or refresh their role and responsibility.
     */
    public function upsertMember(UpsertTeamMemberRequest $request, Team $team, AssignTeamMemberAction $assignMember): JsonResponse
    {
        $validated = $request->validated();

        $team = $assignMember->execute(
            $team,
            User::whereKey($validated['user_id'])->firstOrFail(),
            $validated['role'],
            $validated['responsibility'] ?? null,
        );

        return response()->json(['data' => $team]);
    }

    /**
     * Remove a member from the team.
     */
    public function removeMember(Request $request, Team $team, User $user): Response
    {
        $this->authorize('update', $team->project);

        $team->members()->detach($user->id);

        return response()->noContent();
    }
}
