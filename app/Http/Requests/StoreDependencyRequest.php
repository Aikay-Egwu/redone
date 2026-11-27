<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates a "blocked by" link between two tasks.
 */
class StoreDependencyRequest extends FormRequest
{
    /**
     * Editing the dependency requires edit access to the blocked task and
     * view access to the blocker.
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (! $task instanceof Task || ! $this->user()->can('update', $task)) {
            return false;
        }

        $blocker = Task::find($this->integer('depends_on_task_id'));

        return $blocker !== null && $this->user()->can('view', $blocker);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $task = $this->route('task');

        return [
            'depends_on_task_id' => [
                'required',
                'integer',
                'exists:tasks,id',
                Rule::notIn([$task instanceof Task ? $task->id : 0]),
            ],
        ];
    }

    /**
     * Reject links that would create a dependency cycle (A waits on B while
     * B already waits on A, directly or transitively).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $task = $this->route('task');
            $blocker = Task::find($this->integer('depends_on_task_id'));

            if (! $task instanceof Task || $blocker === null) {
                return;
            }

            if ($blocker->id === $task->id) {
                $validator->errors()->add('depends_on_task_id', 'A task cannot block itself.');

                return;
            }

            if ($this->dependsTransitivelyOn($blocker, $task)) {
                $validator->errors()->add(
                    'depends_on_task_id',
                    'That task already depends on this one, directly or through another task.',
                );
            }
        });
    }

    /**
     * Walk the blocker's own blockers looking for the target task.
     */
    private function dependsTransitivelyOn(Task $start, Task $target): bool
    {
        $stack = [$start->id];
        $seen = [];

        while ($stack !== []) {
            $id = array_pop($stack);

            if ($id === $target->id) {
                return true;
            }

            if (isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;

            $parents = DB::table('task_dependencies')
                ->where('task_id', $id)
                ->pluck('depends_on_task_id')
                ->all();

            array_push($stack, ...$parents);
        }

        return false;
    }
}
