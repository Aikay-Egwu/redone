<?php

namespace App\Http\Requests;

use App\Actions\Invitations\SendInvitationAction;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validates an invitation and resolves its polymorphic target.
 */
class StoreInvitationRequest extends FormRequest
{
    /**
     * Membership rules are enforced by {@see SendInvitationAction},
     * because the permission depends on the resolved target type.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invitable_type' => ['required', Rule::in(['organisation', 'project', 'team'])],
            'invitable_id' => ['required', 'integer'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'lead', 'member', 'viewer'])],
        ];
    }

    /**
     * Resolve the target the invitation is for.
     *
     * @throws ValidationException when the type is unknown
     */
    public function resolveInvitable(): Organisation|Project|Team
    {
        $id = $this->integer('invitable_id');

        return match ($this->string('invitable_type')->toString()) {
            'organisation' => Organisation::findOrFail($id),
            'project' => Project::findOrFail($id),
            'team' => Team::findOrFail($id),
            default => throw ValidationException::withMessages([
                'invitable_type' => ['Unsupported invitation target.'],
            ]),
        };
    }
}
