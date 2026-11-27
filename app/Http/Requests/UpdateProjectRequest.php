<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates project edits. Mirrors {@see StoreProjectRequest} but every
 * field is optional, except that a supplied name may not be empty.
 */
class UpdateProjectRequest extends FormRequest
{
    /**
     * Only users allowed to update the project may submit changes.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['sometimes', Rule::in(['planning', 'active', 'on_hold', 'completed', 'archived'])],
        ];
    }
}
