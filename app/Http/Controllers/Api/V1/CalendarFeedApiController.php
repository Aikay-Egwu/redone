<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCalendarFeedRequest;
use App\Models\CalendarFeed;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * iCal subscription URLs managed from the mobile client.
 */
class CalendarFeedApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->calendarFeeds()
                ->with(['project:id,name', 'team:id,name'])
                ->latest()
                ->get(),
        ]);
    }

    public function store(StoreCalendarFeedRequest $request): JsonResponse
    {
        $user = $request->user();
        $projectId = $request->integer('project_id') ?: null;
        $teamId = $request->integer('team_id') ?: null;

        if ($projectId !== null && ! Project::query()->visibleTo($user)->whereKey($projectId)->exists()) {
            throw ValidationException::withMessages(['project_id' => 'Pick a project you can see.']);
        }

        if ($teamId !== null) {
            $team = Team::query()
                ->whereKey($teamId)
                ->whereHas('project', fn (Builder $project) => $project->visibleTo($user))
                ->first();

            if ($team === null) {
                throw ValidationException::withMessages(['team_id' => 'Pick a team you can see.']);
            }

            $projectId ??= $team->project_id;
        }

        $feed = $user->calendarFeeds()->create([
            'name' => $request->validated('name'),
            'token' => CalendarFeed::issueToken(),
            'project_id' => $projectId,
            'team_id' => $teamId,
        ]);

        return response()->json(['data' => $feed], 201);
    }

    public function destroy(Request $request, CalendarFeed $calendarFeed): Response
    {
        abort_unless($calendarFeed->user_id === $request->user()->id, 403);

        $calendarFeed->delete();

        return response()->noContent();
    }
}
