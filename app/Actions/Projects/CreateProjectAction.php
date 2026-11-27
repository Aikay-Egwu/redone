<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\User;

/**
 * Creates a project owned by the acting user.
 *
 * Shared by the Inertia and API transports so both apply the same status
 * default and ownership rule.
 */
class CreateProjectAction
{
    /**
     * Persist the project with `$actor` as its creator.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, array $data): Project
    {
        return Project::create([
            ...$data,
            'created_by' => $actor->id,
            'status' => $data['status'] ?? 'active',
        ]);
    }
}
