<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a new team, including its initial members.
 */
class StoreTeamRequest extends FormRequest
{
    /**
     * Teams are created by users allowed to update the parent project.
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'members' => ['nullable', 'array'],
            'members.*.user_id' => ['required_with:members', 'integer', 'exists:users,id'],
            'members.*.role' => ['sometimes', Rule::in(['lead', 'member', 'viewer'])],
            'members.*.responsibility' => ['nullable', 'string', 'max:255'],
        ];
    }
}
