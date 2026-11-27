<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a task shared from an OS share sheet or a mobile shortcut.
 *
 * A share can be as thin as a URL or as rich as a title plus notes, so only
 * the combination of all three fields is required.
 */
class IngestTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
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
            'title' => ['nullable', 'string', 'max:255', 'required_without_all:text,url'],
            'text' => ['nullable', 'string', 'max:20000'],
            'url' => ['nullable', 'url', 'max:2048'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ];
    }
}
