<?php

namespace App\Actions\Teams;

use App\Models\Team;
use App\Models\User;

/**
 * Adds a user to a team or updates their team role/responsibility.
 */
class AssignTeamMemberAction
{
    /**
     * Attach the member, or update the pivot when already attached.
     *
     * `syncWithoutDetaching` already updates the pivot attributes of an
     * existing membership, so a separate `updateExistingPivot` call would
     * only duplicate the write.
     */
    public function execute(
        Team $team,
        User $member,
        string $role = 'member',
        ?string $responsibility = null,
    ): Team {
        $team->members()->syncWithoutDetaching([
            $member->id => [
                'role' => $role,
                'responsibility' => $responsibility,
            ],
        ]);

        return $team->load('members:id,name,email');
    }
}
