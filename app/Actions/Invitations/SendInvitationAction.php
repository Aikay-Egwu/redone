<?php

namespace App\Actions\Invitations;

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Creates or refreshes a pending invitation for an organisation, project or team.
 */
class SendInvitationAction
{
    /**
     * Invite an email address to the target resource.
     *
     * Re-inviting the same address refreshes the token and expiry instead of
     * creating a duplicate row, and normalises the email so lookups match.
     *
     * @return Invitation the pending invitation (new or refreshed)
     *
     * @throws AuthorizationException when the inviter may not manage the target
     */
    public function execute(
        User $inviter,
        Organisation|Project|Team $target,
        string $email,
        string $role,
    ): Invitation {
        $this->authorizeInvite($inviter, $target);

        return Invitation::updateOrCreate(
            [
                'invitable_type' => $target::class,
                'invitable_id' => $target->id,
                'email' => strtolower(trim($email)),
                'accepted_at' => null,
            ],
            [
                'invited_by' => $inviter->id,
                'role' => $role,
                'token' => Str::random(64),
                'expires_at' => now()->addDays(7),
            ],
        );
    }

    /**
     * Ensure the inviter can manage members of the target resource.
     *
     * @throws AuthorizationException
     */
    private function authorizeInvite(User $inviter, Organisation|Project|Team $target): void
    {
        $allowed = match (true) {
            $target instanceof Organisation => $target->hasAdmin($inviter),
            $target instanceof Project => $inviter->can('update', $target),
            $target instanceof Team => $inviter->can('update', $target->project),
        };

        if (! $allowed) {
            throw new AuthorizationException('You are not allowed to invite members to this resource.');
        }
    }
}
