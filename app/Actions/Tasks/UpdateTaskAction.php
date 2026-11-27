<?php

namespace App\Actions\Tasks;

use App\Events\TaskCompleted;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskStep;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Applies partial task updates while keeping derived fields consistent.
 */
class UpdateTaskAction
{
    public function __construct(
        private readonly SpawnRecurringTaskAction $spawnRecurringTask,
    ) {}

    /**
     * Update the task with the validated payload.
     *
     * Only fillable attributes are written, so transport-specific extras
     * (such as `assignee_ids`) never reach the database layer by accident.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, Task $task, array $data): Task
    {
        $completed = false;

        $updated = DB::transaction(function () use ($actor, $task, $data, &$completed): Task {
            $previousStatus = $task->status;
            $before = [
                'status' => $task->status,
                'priority' => $task->priority,
                'expected_date' => $task->expected_date?->toDateTimeString(),
            ];
            $assigneesBefore = array_key_exists('assignee_ids', $data)
                ? $task->assignees()->orderBy('name')->pluck('name')->all()
                : null;

            if (array_key_exists('status', $data) && ! array_key_exists('completed_at', $data)) {
                // Keep `completed_at` in sync with the status transition.
                $data['completed_at'] = $data['status'] === 'done'
                    ? ($task->completed_at ?? now())
                    : null;
            }

            // A team only makes sense inside its own project, so drop it when
            // the task moves to another project (or becomes personal).
            if (array_key_exists('project_id', $data) && (int) $data['project_id'] !== $task->project_id) {
                $data['team_id'] = $data['team_id'] ?? null;
            }

            $steps = $data['steps'] ?? null;
            unset($data['steps']);

            $task->update(array_intersect_key($data, array_flip($task->getFillable())));

            if (array_key_exists('assignee_ids', $data)) {
                $task->assignees()->sync($data['assignee_ids']);
            }

            if (is_array($steps)) {
                $this->syncSteps($task, $steps);
            }

            $this->recordChanges($task, $actor, $before, $assigneesBefore);

            $updated = $task->fresh(['project', 'team', 'assignees', 'steps', 'creator']);

            // Spawn only on the transition into done, never on repeated saves.
            if ($previousStatus !== 'done' && $updated->status === 'done') {
                $this->spawnRecurringTask->execute($updated);
                $completed = true;
            }

            return $updated;
        });

        if ($completed) {
            TaskCompleted::dispatch($updated, $actor);
        }

        return $updated;
    }

    /**
     * Append audit entries for the accountability-critical fields only:
     * status, priority, due date and assignees.
     *
     * @param  array{status: string, priority: string, expected_date: string|null}  $before
     * @param  array<int, string>|null  $assigneesBefore
     */
    private function recordChanges(Task $task, User $actor, array $before, ?array $assigneesBefore): void
    {
        if ($before['status'] !== $task->status) {
            TaskActivity::record($task, $actor, 'status_changed', 'status', $before['status'], $task->status);
        }

        if ($before['priority'] !== $task->priority) {
            TaskActivity::record($task, $actor, 'priority_changed', 'priority', $before['priority'], $task->priority);
        }

        $expectedDate = $task->expected_date?->toDateTimeString();

        if ($before['expected_date'] !== $expectedDate) {
            TaskActivity::record($task, $actor, 'due_date_changed', 'expected_date', $before['expected_date'], $expectedDate);
        }

        if ($assigneesBefore === null) {
            return;
        }

        $assigneesAfter = $task->assignees()->orderBy('name')->pluck('name')->all();

        if ($assigneesBefore !== $assigneesAfter) {
            TaskActivity::record(
                $task,
                $actor,
                'assignees_changed',
                'assignees',
                $assigneesBefore === [] ? null : implode(', ', $assigneesBefore),
                $assigneesAfter === [] ? null : implode(', ', $assigneesAfter),
            );
        }
    }

    /**
     * Make the task's checklist match the submitted list.
     *
     * Steps carrying their own id are updated in place, unknown entries are
     * appended, and anything omitted is deleted so removals survive a save.
     *
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function syncSteps(Task $task, array $steps): void
    {
        $existing = $task->steps()->get()->keyBy('id');
        $kept = [];

        foreach (array_values($steps) as $index => $payload) {
            $attributes = [
                'title' => $payload['title'],
                'is_completed' => $payload['is_completed'] ?? false,
                'sort_order' => $payload['sort_order'] ?? $index,
            ];

            $step = isset($payload['id']) ? $existing->get((int) $payload['id']) : null;

            if ($step === null) {
                $kept[] = $task->steps()->create($attributes)->id;

                continue;
            }

            $step->update($attributes);
            $kept[] = $step->id;
        }

        $existing
            ->except($kept)
            ->each(fn (TaskStep $step) => $step->delete());
    }
}
