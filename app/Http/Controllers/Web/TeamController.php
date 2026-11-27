<?php

namespace App\Http\Controllers\Web;

use App\Actions\Teams\AssignTeamMemberAction;
use App\Actions\Teams\CreateTeamAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpsertTeamMemberRequest;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Inertia transport for team and team-member management.
 */
class TeamController extends Controller
{
    /**
     * Create a team inside a project, including its initial members.
     */
    public function store(StoreTeamRequest $request, Project $project, CreateTeamAction $createTeam): RedirectResponse
    {
        $createTeam->execute($project, $request->validated());

        return back();
    }

    /**
     * Add a member to a team, or update their role and responsibility.
     */
    public function upsertMember(UpsertTeamMemberRequest $request, Team $team, AssignTeamMemberAction $assignMember): RedirectResponse
    {
        $validated = $request->validated();

        $assignMember->execute(
            $team,
            User::whereKey($validated['user_id'])->firstOrFail(),
            $validated['role'],
            $validated['responsibility'] ?? null,
        );

        return back();
    }

    /**
     * Remove a member from a team.
     */
    public function removeMember(Request $request, Team $team, User $user): RedirectResponse
    {
        $this->authorize('update', $team->project);

        $team->members()->detach($user->id);

        return back();
    }
}
