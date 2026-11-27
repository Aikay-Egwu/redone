<?php

namespace App\Actions\Organisations;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates an organisation and registers the creator as its owner.
 */
class CreateOrganisationAction
{
    /**
     * Persist the organisation owned by `$owner`.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $owner, array $data): Organisation
    {
        return DB::transaction(function () use ($owner, $data): Organisation {
            $organisation = Organisation::create([
                'name' => $data['name'],
                'slug' => Organisation::uniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
                'owner_id' => $owner->id,
            ]);

            $organisation->members()->attach($owner->id, ['role' => 'owner']);

            return $organisation->load('members:id,name,email');
        });
    }
}
