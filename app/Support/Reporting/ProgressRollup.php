<?php

namespace App\Support\Reporting;

use App\Models\Task;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Progress and workload rollups for projects, teams and assignees.
 *
 * Completion is blended from finished tasks and finished checklist steps so
 * a project with one large checklist is not reported as "done" merely because
 * its task rows are closed.
 */
final class ProgressRollup
{
    /**
     * @return array{tasks_total: int, tasks_done: int, steps_total: int, steps_done: int, task_percent: int, step_percent: int, percent: int}
     */
    public static function forProject(int $projectId): array
    {
        return self::build(
            DB::table('tasks')->where('project_id', $projectId)->whereNull('deleted_at'),
            function ($steps) use ($projectId): void {
                $steps->join('tasks', 'tasks.id', '=', 'task_steps.task_id')
                    ->where('tasks.project_id', $projectId)
                    ->whereNull('tasks.deleted_at')
                    ->whereNull('task_steps.deleted_at');
            },
        );
    }

    /**
     * @return array{tasks_total: int, tasks_done: int, steps_total: int, steps_done: int, task_percent: int, step_percent: int, percent: int}
     */
    public static function forTeam(Team $team): array
    {
        return self::build(
            DB::table('tasks')->where('team_id', $team->id)->whereNull('deleted_at'),
            function ($steps) use ($team): void {
                $steps->join('tasks', 'tasks.id', '=', 'task_steps.task_id')
                    ->where('tasks.team_id', $team->id)
                    ->whereNull('tasks.deleted_at')
                    ->whereNull('task_steps.deleted_at');
            },
        );
    }

    /**
     * Open task counts per assignee, busiest first.
     *
     * Expects tasks with the `assignees` relation loaded.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array<int, array{id: int, name: string, open: int, total: int}>
     */
    public static function workload(Collection $tasks, int $limit = 8): array
    {
        $rows = [];

        foreach ($tasks as $task) {
            foreach ($task->assignees as $assignee) {
                $row = $rows[$assignee->id] ?? [
                    'id' => $assignee->id,
                    'name' => $assignee->name,
                    'open' => 0,
                    'total' => 0,
                ];

                $row['total']++;
                $row['open'] += $task->status === 'done' ? 0 : 1;
                $rows[$assignee->id] = $row;
            }
        }

        $rows = array_values($rows);

        usort($rows, fn (array $a, array $b): int => [$b['open'], $b['total']] <=> [$a['open'], $a['total']]);

        return array_slice($rows, 0, $limit);
    }

    /**
     * @param  Builder  $tasks
     * @param  callable(Builder): void  $stepScope
     * @return array{tasks_total: int, tasks_done: int, steps_total: int, steps_done: int, task_percent: int, step_percent: int, percent: int}
     */
    private static function build($tasks, callable $stepScope): array
    {
        $taskRow = $tasks
            ->selectRaw('count(*) as total, coalesce(sum(case when status = ? then 1 else 0 end), 0) as done', ['done'])
            ->first();

        $stepQuery = DB::table('task_steps');
        $stepScope($stepQuery);

        $stepRow = $stepQuery
            ->selectRaw('count(*) as total, coalesce(sum(case when task_steps.is_completed = 1 then 1 else 0 end), 0) as done')
            ->first();

        $tasksTotal = (int) ($taskRow->total ?? 0);
        $tasksDone = (int) ($taskRow->done ?? 0);
        $stepsTotal = (int) ($stepRow->total ?? 0);
        $stepsDone = (int) ($stepRow->done ?? 0);

        $total = $tasksTotal + $stepsTotal;
        $done = $tasksDone + $stepsDone;

        return [
            'tasks_total' => $tasksTotal,
            'tasks_done' => $tasksDone,
            'steps_total' => $stepsTotal,
            'steps_done' => $stepsDone,
            'task_percent' => self::percent($tasksDone, $tasksTotal),
            'step_percent' => self::percent($stepsDone, $stepsTotal),
            'percent' => self::percent($done, $total),
        ];
    }

    private static function percent(int $part, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return min(100, max(0, (int) round($part / $total * 100)));
    }
}
