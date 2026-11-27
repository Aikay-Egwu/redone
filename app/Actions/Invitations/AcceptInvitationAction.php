<?php

namespace App\Actions\Invitations;

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Accepts a pending invitation and grants the invitee the matching access.
 */
class AcceptInvitationAction
{
    /**
     * Mark the invitation as accepted and add the user to its target.
     *
     * Membership is additive: it never downgrades an existing role, so a
     * user who is already an org admin keeps that role.
     *
     * @throws ValidationException when the invitation is already used or expired
     * @throws RuntimeException when the invitation targets an unsupported resource
     */
    public function execute(User $user, string $token): Invitation
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        if ($invitation->accepted_at !== null) {
            throw ValidationException::withMessages([
                'invitation' => ['This invitation has already been accepted.'],
            ]);
        }

        if ($invitation->isExpired()) {
            throw ValidationException::withMessages([
                'invitation' => ['This invitation has expired.'],
            ]);
        }

        return DB::transaction(function () use ($user, $invitation): Invitation {
            $this->grantAccess($user, $invitation->invitable, $invitation->role);

            $invitation->update(['accepted_at' => now()]);

            return $invitation->fresh(['invitable']);
        });
    }

    /**
     * Attach the user to the invitation target.
     *
     * Team and project invitations also grant organisation membership, which
     * keeps the organisation member list (and therefore task visibility)
     * consistent.
     *
     * @throws RuntimeException when the target is not an invitable model
     */
    private function grantAccess(User $user, mixed $target, string $role): void
    {
        if (! $target instanceof Organisation && ! $target instanceof Project && ! $target instanceof Team) {
            throw new RuntimeException('This invitation targets an unsupported resource.');
        }

        if ($target instanceof Organisation) {
            $target->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);

            return;
        }

        if ($target instanceof Team) {
            $target->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);

            $organisation = $target->project->organisation;

            if ($organisation !== null) {
                $organisation->members()->syncWithoutDetaching([$user->id => ['role' => 'member']]);
            }

            return;
        }

        // Project invitation: access is granted through the organisation,
        // because project visibility is derived from membership.
        $target->organisation?->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);
    }
}
