<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a task together with its assignees and checklist steps.
 */
class CreateTaskAction
{
    /**
     * Persist a new task for the given actor.
     *
     * Defaults mirror the database defaults so the web and API transports
     * never have to repeat them.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $actor, array $data): Task
    {
        return DB::transaction(function () use ($actor, $data): Task {
            $status = $data['status'] ?? 'todo';

            $task = Task::create([
                'created_by' => $actor->id,
                'project_id' => $data['project_id'] ?? null,
                'team_id' => $data['team_id'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'title' => $data['title'],
                'notes' => $data['notes'] ?? null,
                'priority' => $data['priority'] ?? 'medium',
                'status' => $status,
                'expected_date' => $data['expected_date'] ?? null,
                'reminder_at' => $data['reminder_at'] ?? null,
                'recurrence_rule' => $data['recurrence_rule'] ?? null,
                'completed_at' => $status === 'done' ? now() : null,
            ]);

            // Fall back to the creator so a task is never unassigned.
            $task->assignees()->syncWithoutDetaching(
                $data['assignee_ids'] ?? [$actor->id],
            );

            foreach (array_values($data['steps'] ?? []) as $index => $step) {
                $task->steps()->create([
                    'title' => $step['title'],
                    'is_completed' => $step['is_completed'] ?? false,
                    'sort_order' => $step['sort_order'] ?? $index,
                ]);
            }

            TaskActivity::record($task, $actor, 'created');

            if ($task->parent_id !== null) {
                $parent = $task->parent;

                if ($parent !== null) {
                    TaskActivity::record($parent, $actor, 'subtask_added', null, null, $task->title);
                }
            }

            return $task->load(['project', 'team', 'assignees', 'steps', 'creator']);
        });
    }
}
