<?php

namespace App\Models;

use Database\Factories\TaskStepFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A single checklist item on a task.
 *
 * @property int $id
 * @property int $task_id
 * @property string $title
 * @property bool $is_completed
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Task $task
 */
class TaskStep extends Model
{
    /** @use HasFactory<TaskStepFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['task_id', 'title', 'is_completed', 'sort_order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The task the step belongs to.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
