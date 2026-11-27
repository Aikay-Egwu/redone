<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Offline-first delta sync for the mobile client.
 *
 * Returns everything the user may see that changed after the last pull,
 * split into live rows to upsert and ids to remove locally.
 */
class SyncApiController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'updated_since' => ['nullable', 'date'],
        ]);

        // The buffer absorbs clock drift between the device and the server.
        $since = isset($validated['updated_since'])
            ? CarbonImmutable::parse((string) $validated['updated_since'])->subSeconds(5)
            : CarbonImmutable::createFromTimestamp(0);

        /** @var User $user */
        $user = $request->user();

        $projects = Project::withTrashed()
            ->visibleTo($user)
            ->where('updated_at', '>=', $since)
            ->orderBy('updated_at')
            ->get();

        $tasks = Task::withTrashed()
            ->where(function (Builder $query) use ($user): void {
                $query->where('created_by', $user->id)
                    ->orWhereHas('assignees', fn (Builder $assignees) => $assignees->where('users.id', $user->id))
                    // A deleted project must not hide its deletions from members.
                    ->orWhereHas('project', fn (Builder $project) => $project->withTrashed()->visibleTo($user));
            })
            ->where('updated_at', '>=', $since)
            ->with([
                'steps' => fn ($steps) => $steps->withTrashed(),
                'assignees:id,name,email',
            ])
            ->orderBy('updated_at')
            ->get();

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'projects' => [
                'upserted' => $projects->whereNull('deleted_at')->values(),
                'deleted_ids' => $projects->whereNotNull('deleted_at')->pluck('id')->values()->all(),
            ],
            'tasks' => [
                'upserted' => $tasks->whereNull('deleted_at')->values(),
                'deleted_ids' => $tasks->whereNotNull('deleted_at')->pluck('id')->values()->all(),
            ],
        ]);
    }
}
