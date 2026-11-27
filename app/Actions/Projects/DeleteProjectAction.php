<?php

namespace App\Actions\Projects;

use App\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * Retires a project without losing the work filed under it.
 *
 * Tasks are detached and become personal, and the project's teams are
 * soft-deleted, mirroring the previous hard-delete cascade. Soft deletes
 * let the delta sync tell devices the project is gone.
 */
class DeleteProjectAction
{
    public function execute(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $project->tasks()->update([
                'project_id' => null,
                'team_id' => null,
                'updated_at' => now(),
            ]);

            $project->teams()->delete();

            $project->delete();
        });
    }
}
