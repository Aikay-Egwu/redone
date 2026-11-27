<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One audit entry: who changed what on a task, and when.
 *
 * @property int $id
 * @property int $task_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $field
 * @property string|null $old_value
 * @property string|null $new_value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Task $task
 * @property-read User|null $user
 */
class TaskActivity extends Model
{
    /** @var list<string> */
    protected $fillable = ['task_id', 'user_id', 'action', 'field', 'old_value', 'new_value'];

    /**
     * The task the entry belongs to.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * The actor that made the change (null when the actor was deleted).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Append one audit entry, trimming values to the column width so long
     * titles and assignee lists can never break the insert.
     */
    public static function record(
        Task $task,
        ?User $actor,
        string $action,
        ?string $field = null,
        ?string $oldValue = null,
        ?string $newValue = null,
    ): self {
        return self::create([
            'task_id' => $task->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'field' => $field,
            'old_value' => self::trim($oldValue),
            'new_value' => self::trim($newValue),
        ]);
    }

    private static function trim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return Str::limit($value, 250, '…');
    }
}
