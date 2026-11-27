<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Task;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notifies a teammate that they were @mentioned on a task.
 *
 * Delivered synchronously to the database channel so the bell updates as
 * soon as the comment is posted.
 */
class MentionNotification extends Notification
{
    public function __construct(public Comment $comment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $task = $this->comment->commentable;
        $taskId = $task instanceof Task ? $task->id : null;

        return [
            'type' => 'mention',
            'task_id' => $taskId,
            'task_title' => $task instanceof Task ? $task->title : 'a task',
            'comment_id' => $this->comment->id,
            'actor_name' => $this->comment->user->name,
            'excerpt' => Str::limit($this->comment->body, 140),
            'url' => $taskId !== null ? '/tasks?task='.$taskId : '/tasks',
        ];
    }
}
