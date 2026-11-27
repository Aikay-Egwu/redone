<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCalendarFeedRequest;
use App\Models\CalendarFeed;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Manages the capability URLs that export deadlines as iCal feeds.
 */
class CalendarFeedController extends Controller
{
    public function store(StoreCalendarFeedRequest $request): RedirectResponse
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

            // Keep the scope coherent: a team always lives inside its project.
            $projectId ??= $team->project_id;
        }

        $user->calendarFeeds()->create([
            'name' => $request->validated('name'),
            'token' => CalendarFeed::issueToken(),
            'project_id' => $projectId,
            'team_id' => $teamId,
        ]);

        return back();
    }

    public function destroy(Request $request, CalendarFeed $calendarFeed): RedirectResponse
    {
        abort_unless($calendarFeed->user_id === $request->user()->id, 403);

        $calendarFeed->delete();

        return back();
    }
}
