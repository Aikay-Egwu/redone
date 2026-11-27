<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Task;
use App\Rules\ValidRecurrenceRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a new task, from the quick-add bar or the detail sheet.
 */
class StoreTaskRequest extends FormRequest
{
    /**
     * Users may only file a task into a project they can view, and only
     * nest it under a parent task they can see.
     */
    public function authorize(): bool
    {
        if ($this->filled('parent_id')) {
            $parent = Task::find($this->integer('parent_id'));

            if ($parent === null || ! $this->user()->can('view', $parent)) {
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
        return [
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'review', 'done'])],
            'notes' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            // A team must belong to the project the task is being filed into.
            'team_id' => [
                'nullable',
                'integer',
                Rule::exists('teams', 'id')->where('project_id', $this->input('project_id')),
            ],
            'expected_date' => ['nullable', 'date'],
            'reminder_at' => ['nullable', 'date'],
            'recurrence_rule' => ['nullable', 'string', 'max:255', new ValidRecurrenceRule],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
            'steps' => ['nullable', 'array'],
            'steps.*.title' => ['required_with:steps', 'string', 'max:255'],
            'steps.*.is_completed' => ['sometimes', 'boolean'],
            'steps.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
