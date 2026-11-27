<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

/**
 * Authorisation rules for task comments.
 */
class CommentPolicy
{
    /**
     * Authors may remove their own comments; the task creator or a project
     * admin may remove anyone's.
     */
    public function delete(User $user, Comment $comment): bool
    {
        if ($comment->user_id === $user->id) {
            return true;
        }

        $task = $comment->commentable;

        return $task instanceof Task && $user->can('delete', $task);
    }
}
