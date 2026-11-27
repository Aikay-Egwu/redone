<?php

namespace App\Actions\Tasks;

use App\Models\TaskStep;

/**
 * Flips the completion state of a checklist step.
 */
class ToggleTaskStepAction
{
    /**
     * Toggle the step and return the persisted state.
     */
    public function execute(TaskStep $step): TaskStep
    {
        $step->update([
            'is_completed' => ! $step->is_completed,
        ]);

        return $step->refresh();
    }
}
