<?php

namespace App\Actions\Tasks;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Removes a comment, its files and records the removal in the audit trail.
 */
class DeleteCommentAction
{
    public function execute(Comment $comment, User $actor): void
    {
        $task = $comment->commentable;

        $comment->attachments()->get()->each(function (Attachment $attachment): void {
            Storage::disk($attachment->disk)->delete($attachment->path);
            $attachment->delete();
        });

        $comment->delete();

        if ($task instanceof Task) {
            TaskActivity::record($task, $actor, 'comment_deleted');
        }
    }
}
