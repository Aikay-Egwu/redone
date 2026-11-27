<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Support\Recurrence\RecurrenceRule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creates the next instance of a recurring task once the current one is done.
 *
 * Idempotent by design: a task that already spawned a child is never spawned
 * again, so toggling done → todo → done cannot duplicate work.
 */
class SpawnRecurringTaskAction
{
    /**
     * Safety valve for catch-up loops on tasks that are years overdue.
     */
    private const MAX_CATCH_UP_STEPS = 10000;

    /**
     * Spawn the follow-up task, or return null when there is nothing to spawn.
     */
    public function execute(Task $task): ?Task
    {
        return DB::transaction(function () use ($task): ?Task {
            // Lock the parent so two concurrent "mark done" requests cannot
            // both pass the child check and spawn duplicates.
            $parent = Task::query()
                ->lockForUpdate()
                ->whereKey($task->getKey())
                ->first();

            if ($parent === null) {
                return null;
            }

            $rule = $this->rule($parent);

            if ($rule === null || $parent->recurrenceChildren()->exists()) {
                return null;
            }

            $next = $this->nextOccurrence($parent, $rule);

            if ($next === null) {
                return null;
            }

            return $this->createChild($parent, $next, (string) $parent->recurrence_rule);
        });
    }

    private function rule(Task $task): ?RecurrenceRule
    {
        if ($task->recurrence_rule === null || $task->recurrence_rule === '') {
            return null;
        }

        return RecurrenceRule::parse($task->recurrence_rule);
    }

    /**
     * Advance the original cadence until the occurrence falls after the
     * completion moment.
     *
     * Walking forward from the due date (instead of recurring from the moment
     * the task was ticked) keeps the weekday, day-of-month and time of day the
     * user chose. A long-overdue task simply catches up to the first future
     * occurrence.
     */
    private function nextOccurrence(Task $task, RecurrenceRule $rule): ?CarbonImmutable
    {
        $completedAt = CarbonImmutable::instance($task->completed_at ?? now());
        $from = $task->expected_date !== null
            ? CarbonImmutable::instance($task->expected_date)
            : $completedAt;

        $anchorDay = $this->anchorDay($task, $from);
        $candidate = $rule->next($from, $anchorDay);

        for ($steps = 0; $candidate !== null && $candidate->lessThanOrEqualTo($completedAt); $steps++) {
            if ($steps >= self::MAX_CATCH_UP_STEPS) {
                return null;
            }

            $candidate = $rule->next($candidate, $anchorDay);
        }

        return $candidate;
    }

    /**
     * The day-of-month the monthly cadence is anchored to.
     *
     * Follow the spawn chain because a clamped February child (the 28th) must
     * still return to the 31st its root was created on.
     */
    private function anchorDay(Task $task, CarbonImmutable $fallback): int
    {
        $current = $task;

        for ($depth = 0; $current->recurrence_parent_id !== null && $depth < 100; $depth++) {
            $parent = $current->recurrenceParent;

            if ($parent === null || $parent->expected_date === null) {
                break;
            }

            $current = $parent;
        }

        $expected = $current->expected_date;

        return $expected !== null ? CarbonImmutable::instance($expected)->day : $fallback->day;
    }

    private function createChild(Task $parent, CarbonImmutable $expectedDate, string $rule): Task
    {
        $child = Task::create([
            'created_by' => $parent->created_by,
            'project_id' => $parent->project_id,
            'team_id' => $parent->team_id,
            'title' => $parent->title,
            'notes' => $parent->notes,
            'priority' => $parent->priority,
            'status' => 'todo',
            'expected_date' => $expectedDate,
            'reminder_at' => $this->shiftedReminder($parent, $expectedDate),
            'reminder_sent_at' => null,
            'completed_at' => null,
            'recurrence_rule' => $rule,
            'recurrence_parent_id' => $parent->id,
        ]);

        // Same people stay responsible for the next occurrence.
        $child->assignees()->sync($parent->assignees()->pluck('users.id')->all());

        foreach ($parent->steps()->get() as $step) {
            $child->steps()->create([
                'title' => $step->title,
                'is_completed' => false,
                'sort_order' => $step->sort_order,
            ]);
        }

        return $child;
    }

    /**
     * Carry the reminder lead time over to the new due date.
     */
    private function shiftedReminder(Task $parent, CarbonImmutable $expectedDate): ?CarbonImmutable
    {
        if ($parent->reminder_at === null || $parent->expected_date === null) {
            return null;
        }

        $leadSeconds = (int) round($parent->expected_date->diffInSeconds($parent->reminder_at, false));

        return $expectedDate->addSeconds($leadSeconds);
    }
}
