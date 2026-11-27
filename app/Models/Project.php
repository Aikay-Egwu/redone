<?php

namespace App\Models;

use App\Policies\ProjectPolicy;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A body of work, optionally owned by an organisation.
 *
 * A project without an organisation is a personal project and is only
 * visible to the user that created it.
 *
 * @property int $id
 * @property int|null $organisation_id
 * @property int $created_by
 * @property string $name
 * @property string|null $ingest_token
 * @property string|null $description
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Organisation|null $organisation
 * @property-read User $creator
 * @property-read Collection<int, Team> $teams
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Invitation> $invitations
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Ingest tokens are capability secrets and stay out of serialised payloads.
     *
     * @var list<string>
     */
    protected $hidden = ['ingest_token'];

    protected $fillable = [
        'organisation_id',
        'created_by',
        'name',
        'description',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * Give every project a private inbox token for email-to-task capture.
     */
    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            $project->ingest_token ??= Str::random(48);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * The owning organisation, or null for personal projects.
     *
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * The user that created the project.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Teams delivering the project.
     *
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /**
     * Tasks that live directly on the project (independent of a team).
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Invitations that target this project.
     *
     * @return MorphMany<Invitation, $this>
     */
    public function invitations(): MorphMany
    {
        return $this->morphMany(Invitation::class, 'invitable');
    }

    /**
     * Limit the query to projects the given user may see.
     *
     * Mirrors {@see ProjectPolicy::view()} so the project
     * pickers never offer something the policy would reject.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('created_by', $user->id)
                ->orWhereHas('organisation.members', fn (Builder $members) => $members->where('users.id', $user->id))
                ->orWhereHas('teams.members', fn (Builder $members) => $members->where('users.id', $user->id));
        });
    }
}
