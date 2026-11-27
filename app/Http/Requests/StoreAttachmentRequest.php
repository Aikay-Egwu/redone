<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a task attachment upload.
 */
class StoreAttachmentRequest extends FormRequest
{
    /**
     * Anyone who can see the task may attach files to it.
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && $this->user()->can('view', $task);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,pdf,txt,md,csv,doc,docx,xls,xlsx,ppt,pptx,zip',
            ],
        ];
    }
}
