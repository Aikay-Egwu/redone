<?php

namespace App\Actions\Teams;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

/**
 * Creates a team inside a project together with its initial members.
 *
 * Shared by the Inertia and API transports so both accept the same payload
 * shape (`name`, `description`, `members[].user_id`).
 */
class CreateTeamAction
{
    /**
     * Persist the team and sync its members in a single transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Project $project, array $data): Team
    {
        return DB::transaction(function () use ($project, $data): Team {
            /** @var Team $team */
            $team = $project->teams()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            // One sync call attaches every member, instead of one query each.
            /** @var array<int, array<string, mixed>> $members */
            $members = $data['members'] ?? [];

            $team->members()->sync(
                collect($members)
                    ->mapWithKeys(fn (array $member): array => [
                        $member['user_id'] => [
                            'role' => $member['role'] ?? 'member',
                            'responsibility' => $member['responsibility'] ?? null,
                        ],
                    ])
                    ->all(),
            );

            return $team->load('members:id,name,email');
        });
    }
}
