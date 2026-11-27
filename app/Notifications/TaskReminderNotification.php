<?php

namespace App\Notifications;

use App\Models\Task;
use App\Support\Push\PushMessage;
use App\Support\Push\SendsPushNotifications;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds an assignee that a task is due.
 *
 * Queued so the reminder scheduler never blocks on SMTP.
 */
class TaskReminderNotification extends Notification implements SendsPushNotifications, ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task) {}

    /**
     * Deliver in-app (database), by email and to registered devices.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail', 'push'];
    }

    /**
     * Native push payload for every device the assignee registered.
     */
    public function toPush(object $notifiable): PushMessage
    {
        return new PushMessage(
            title: 'Task reminder',
            body: $this->task->title,
            data: ['task_id' => $this->task->id],
        );
    }

    /**
     * Email body for the reminder.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Task Reminder: '.$this->task->title)
            ->line('You have an upcoming task reminder.')
            ->line('Task: '.$this->task->title)
            ->line('Priority: '.ucfirst($this->task->priority))
            ->action('View Tasks', url('/tasks'));
    }

    /**
     * Database payload consumed by the notification bell.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'priority' => $this->task->priority,
            'expected_date' => $this->task->expected_date?->toIso8601String(),
        ];
    }
}
