<?php

namespace App\Support\Tasks;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The project picker shown wherever a task can be filed.
 *
 * The task sheet lets a task move between projects, so every page that opens
 * it needs the full list of projects the user can see, each with its teams.
 */
final class ProjectPicker
{
    /**
     * @return Collection<int, Project>
     */
    public static function for(User $user): Collection
    {
        return Project::query()
            ->visibleTo($user)
            ->with(['teams:id,project_id,name', 'organisation:id,name'])
            ->orderBy('name')
            ->get();
    }
}
