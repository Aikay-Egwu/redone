<?php

namespace App\Actions\Tasks;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Removes an attachment record and its stored file.
 */
class DeleteAttachmentAction
{
    public function execute(Attachment $attachment, User $actor): void
    {
        $name = $attachment->name;
        $task = $this->owningTask($attachment);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        if ($task !== null) {
            TaskActivity::record($task, $actor, 'attachment_deleted', null, $name, null);
        }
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
