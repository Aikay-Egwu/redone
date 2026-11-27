<?php

namespace App\Http\Requests;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a single team membership change on an existing team.
 */
class UpsertTeamMemberRequest extends FormRequest
{
    /**
     * Team membership is managed by whoever can update the parent project.
     */
    public function authorize(): bool
    {
        /** @var Team|null $team */
        $team = $this->route('team');

        return $team !== null && $this->user()->can('update', $team->project);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', Rule::in(['lead', 'member', 'viewer'])],
            'responsibility' => ['nullable', 'string', 'max:255'],
        ];
    }
}
