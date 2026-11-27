<?php

namespace App\Http\Requests;

use App\Models\Organisation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a new project, personal or organisation owned.
 */
class StoreProjectRequest extends FormRequest
{
    /**
     * Users may only create projects inside an organisation they can view.
     */
    public function authorize(): bool
    {
        if (! $this->filled('organisation_id')) {
            return true;
        }

        $organisation = Organisation::find($this->integer('organisation_id'));

        return $organisation !== null && $this->user()->can('view', $organisation);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'organisation_id' => ['nullable', 'integer', 'exists:organisations,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['sometimes', Rule::in(['planning', 'active', 'on_hold', 'completed', 'archived'])],
        ];
    }
}
