<?php

namespace App\Policies;

use App\Models\Organisation;
use App\Models\User;

/**
 * Authorisation rules for organisations.
 */
class OrganisationPolicy
{
    /**
     * Any member (or the owner) may view the organisation.
     */
    public function view(User $user, Organisation $organisation): bool
    {
        return $organisation->owner_id === $user->id
            || $organisation->members()->where('users.id', $user->id)->exists();
    }

    /**
     * Owners and organisation admins may change the organisation.
     */
    public function update(User $user, Organisation $organisation): bool
    {
        return $organisation->hasAdmin($user);
    }

    /**
     * Only the owner may delete the organisation.
     */
    public function delete(User $user, Organisation $organisation): bool
    {
        return $organisation->owner_id === $user->id;
    }
}
