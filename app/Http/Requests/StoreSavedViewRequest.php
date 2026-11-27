<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a saved task filter set.
 */
class StoreSavedViewRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:80'],
            'filters' => ['required', 'array'],
            'filters.q' => ['nullable', 'string', 'max:120'],
            'filters.project_id' => ['nullable', 'integer'],
            'filters.team_id' => ['nullable', 'integer'],
            'filters.personal_only' => ['nullable', 'boolean'],
            'filters.assigned' => ['nullable', 'in:me'],
            'filters.status' => ['nullable', 'in:open,done,all,todo,in_progress,review'],
            'filters.priority' => ['nullable', 'in:low,medium,high,urgent'],
            'filters.priorities' => ['nullable', 'array'],
            'filters.priorities.*' => ['in:low,medium,high,urgent'],
            'filters.due' => ['nullable', 'in:overdue,today,week'],
        ];
    }
}
