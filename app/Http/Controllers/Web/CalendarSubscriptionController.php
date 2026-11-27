<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CalendarFeed;
use App\Support\Calendar\IcsFeedBuilder;
use Illuminate\Http\Response;

/**
 * Public capability endpoint: calendar apps poll it with no session.
 */
class CalendarSubscriptionController extends Controller
{
    public function show(string $token): Response
    {
        $feed = CalendarFeed::query()->where('token', $token)->firstOrFail();

        return response(IcsFeedBuilder::build($feed), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="task-deadlines.ics"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
