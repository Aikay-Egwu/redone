<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A capability URL that exports a user's dated tasks as an iCal feed.
 *
 * The token is the whole credential, so the feed route lives outside auth
 * and anyone holding the URL can read the subscribed deadlines.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token
 * @property string $name
 * @property int|null $project_id
 * @property int|null $team_id
 * @property-read string $url
 * @property-read User $user
 * @property-read Project|null $project
 * @property-read Team|null $team
 */
class CalendarFeed extends Model
{
    protected $fillable = ['user_id', 'token', 'name', 'project_id', 'team_id'];

    protected $appends = ['url'];

    public static function issueToken(): string
    {
        return Str::random(48);
    }

    public function getUrlAttribute(): string
    {
        return url("/calendar/{$this->token}.ics");
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
