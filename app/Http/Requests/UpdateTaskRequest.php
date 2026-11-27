<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Task;
use App\Rules\ValidRecurrenceRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates partial task updates from the web board and the mobile client.
 */
class UpdateTaskRequest extends FormRequest
{
    /**
     * Editing a task requires the same permission as viewing it, and moving
     * the task into a project requires access to that project.
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (! $task instanceof Task || ! $this->user()->can('update', $task)) {
            return false;
        }

        if ($this->filled('parent_id')) {
            $parent = Task::find($this->integer('parent_id'));

            if ($parent === null || $parent->id === $task->id || ! $this->user()->can('view', $parent)) {
                return false;
            }
        }

        if (! $this->filled('project_id')) {
            return true;
        }

        $project = Project::find($this->integer('project_id'));

        return $project !== null && $this->user()->can('view', $project);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $task = $this->route('task');
        $projectId = $this->input('project_id', $task instanceof Task ? $task->project_id : null);

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'review', 'done'])],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string'],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:tasks,id',
                Rule::notIn([$task instanceof Task ? $task->id : 0]),
            ],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            // A team must belong to the project the task ends up in, not the
            // one it started in.
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('teams', 'id')->where('project_id', $projectId),
            ],
            'expected_date' => ['nullable', 'date'],
            'reminder_at' => ['nullable', 'date'],
            'recurrence_rule' => ['nullable', 'string', 'max:255', new ValidRecurrenceRule],
            'completed_at' => ['nullable', 'date'],
            'assignee_ids' => ['sometimes', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
            'steps' => ['sometimes', 'array'],
            // Steps may only reference this task's own checklist.
            'steps.*.id' => [
                'sometimes',
                'integer',
                Rule::exists('task_steps', 'id')->where('task_id', $task instanceof Task ? $task->id : null),
            ],
            'steps.*.title' => ['required_with:steps', 'string', 'max:255'],
            'steps.*.is_completed' => ['sometimes', 'boolean'],
            'steps.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
