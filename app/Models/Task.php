<?php

namespace App\Models;

use App\Support\Recurrence\RecurrenceRule;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A unit of work.
 *
 * A task is either personal (no project) or attached to a project and
 * optionally one of that project's teams. It is visible to its creator,
 * its assignees and every member of the owning organisation.
 *
 * @property int $id
 * @property int $created_by
 * @property int|null $project_id
 * @property int|null $team_id
 * @property int|null $parent_id
 * @property string $title
 * @property string|null $notes
 * @property string $priority
 * @property string $status
 * @property int $position
 * @property Carbon|null $expected_date
 * @property Carbon|null $reminder_at
 * @property Carbon|null $reminder_sent_at
 * @property Carbon|null $completed_at
 * @property string|null $recurrence_rule
 * @property int|null $recurrence_parent_id
 * @property-read string|null $recurrence_label
 * @property-read bool $is_blocked
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User $creator
 * @property-read Project|null $project
 * @property-read Team|null $team
 * @property-read Collection<int, User> $assignees
 * @property-read Collection<int, TaskStep> $steps
 * @property-read Task|null $recurrenceParent
 * @property-read Collection<int, Task> $recurrenceChildren
 * @property-read Task|null $parent
 * @property-read Collection<int, Task> $subtasks
 * @property-read Collection<int, Task> $blockers
 * @property-read Collection<int, Task> $blocking
 * @property-read Collection<int, Comment> $comments
 * @property-read Collection<int, Attachment> $attachments
 * @property-read Collection<int, TaskActivity> $activities
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, SoftDeletes;

    protected $appends = [
        'recurrence_label',
        'is_blocked',
    ];

    protected $fillable = [
        'created_by',
        'project_id',
        'team_id',
        'parent_id',
        'title',
        'notes',
        'priority',
        'status',
        'position',
        'expected_date',
        'reminder_at',
        'reminder_sent_at',
        'completed_at',
        'recurrence_rule',
        'recurrence_parent_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_date' => 'datetime',
            'reminder_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Human readable recurrence label, shared by the web and API transports.
     */
    public function getRecurrenceLabelAttribute(): ?string
    {
        if ($this->recurrence_rule === null || $this->recurrence_rule === '') {
            return null;
        }

        return RecurrenceRule::parse($this->recurrence_rule)->describe();
    }

    /**
     * The user that created the task.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The owning project, or null for personal tasks.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The owning team, or null when the task is only project-wide.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Users the task is assigned to.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Checklist items, always ordered by their manual sort order.
     *
     * @return HasMany<TaskStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(TaskStep::class)->orderBy('sort_order');
    }

    /**
     * The task this one was spawned from when a recurrence completed.
     *
     * @return BelongsTo<Task, $this>
     */
    public function recurrenceParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'recurrence_parent_id');
    }

    /**
     * The follow-up instances spawned when this task was completed.
     *
     * @return HasMany<Task, $this>
     */
    public function recurrenceChildren(): HasMany
    {
        return $this->hasMany(self::class, 'recurrence_parent_id');
    }

    /**
     * The parent task when this task is a subtask.
     *
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Subtasks filed under this task.
     *
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

    /**
     * Tasks this one cannot start before finishing.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function blockers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'task_dependencies', 'task_id', 'depends_on_task_id')
            ->withTimestamps();
    }

    /**
     * Tasks waiting on this one.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function blocking(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'task_dependencies', 'depends_on_task_id', 'task_id')
            ->withTimestamps();
    }

    /**
     * Discussion entries attached to the task.
     *
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /**
     * Files attached directly to the task.
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Audit trail for the task.
     *
     * @return HasMany<TaskActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class)->latest();
    }

    /**
     * Whether at least one blocking task is still open.
     *
     * Honours `withCount('blockers as open_blockers_count')` so list views do
     * not issue one query per row.
     */
    public function getIsBlockedAttribute(): bool
    {
        $count = $this->attributes['open_blockers_count'] ?? null;

        if ($count !== null) {
            return (int) $count > 0;
        }

        return $this->blockers()->where('status', '!=', 'done')->exists();
    }

    /**
     * Limit the query to tasks the given user may see.
     *
     * Kept in one place so the web index, the API index and any future
     * export all apply the exact same visibility rules.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('created_by', $user->id)
                ->orWhereHas('assignees', fn (Builder $assignees) => $assignees->where('users.id', $user->id))
                ->orWhereHas('project.organisation.members', fn (Builder $members) => $members->where('users.id', $user->id));
        });
    }
}
