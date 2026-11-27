<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Authorisation rules for projects.
 */
class ProjectPolicy
{
    /**
     * The creator, organisation members and team members may view a project.
     */
    public function view(User $user, Project $project): bool
    {
        if ($project->created_by === $user->id) {
            return true;
        }

        if ($project->organisation !== null) {
            return $project->organisation->members()
                ->where('users.id', $user->id)
                ->exists();
        }

        // Personal projects have no organisation, so team membership is the
        // only way to share them.
        return $project->teams()
            ->whereHas('members', fn (Builder $members) => $members->where('users.id', $user->id))
            ->exists();
    }

    /**
     * The creator or an organisation admin may change the project.
     */
    public function update(User $user, Project $project): bool
    {
        if ($project->created_by === $user->id) {
            return true;
        }

        return $project->organisation?->hasAdmin($user) ?? false;
    }

    /**
     * Deleting a project follows the same rules as updating it.
     */
    public function delete(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }
}
