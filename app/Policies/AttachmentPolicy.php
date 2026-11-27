<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

/**
 * Authorisation rules for uploaded files.
 */
class AttachmentPolicy
{
    /**
     * Uploaders may remove their own files; anyone allowed to edit the owning
     * task may remove files attached to it.
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        if ($attachment->user_id === $user->id) {
            return true;
        }

        $task = $this->owningTask($attachment);

        return $task !== null && $user->can('update', $task);
    }

    private function owningTask(Attachment $attachment): ?Task
    {
        $attachable = $attachment->attachable;

        if ($attachable instanceof Task) {
            return $attachable;
        }

        if ($attachable instanceof Comment && $attachable->commentable instanceof Task) {
            return $attachable->commentable;
        }

        return null;
    }
}
