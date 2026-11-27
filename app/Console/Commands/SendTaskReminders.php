<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Delivers the reminders that the UI schedules through `tasks.reminder_at`.
 *
 * `reminder_sent_at` makes the command idempotent, so running it every minute
 * (see routes/console.php) never sends the same reminder twice.
 */
class SendTaskReminders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'tasks:send-reminders {--dry-run : List due tasks without notifying anyone}';

    /**
     * @var string
     */
    protected $description = 'Notify assignees of tasks whose reminder time has passed';

    /**
     * Notify every assignee (falling back to the creator) of each due task.
     */
    public function handle(): int
    {
        $tasks = $this->dueTasks();

        if ($tasks->isEmpty()) {
            $this->info('No task reminders are due.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->table(
                ['ID', 'Title', 'Reminder at'],
                $tasks->map(fn (Task $task): array => [
                    $task->id,
                    $task->title,
                    $task->reminder_at?->toDateTimeString(),
                ])->all(),
            );

            return self::SUCCESS;
        }

        foreach ($tasks as $task) {
            $this->notifyRecipients($task);

            // Stamped after delivery so a crash mid-run retries on the next minute.
            $task->update(['reminder_sent_at' => now()]);
        }

        $this->info("Sent reminders for {$tasks->count()} task(s).");

        return self::SUCCESS;
    }

    /**
     * Tasks whose reminder time has passed and that were not reminded yet.
     *
     * @return Collection<int, Task>
     */
    private function dueTasks(): Collection
    {
        return Task::query()
            ->whereNotNull('reminder_at')
            ->where('reminder_at', '<=', now())
            ->whereNull('reminder_sent_at')
            ->whereNull('completed_at')
            ->with(['assignees', 'creator'])
            ->get();
    }

    /**
     * Send the reminder to the assignees, or to the creator when unassigned.
     */
    private function notifyRecipients(Task $task): void
    {
        $recipients = $task->assignees->isNotEmpty()
            ? $task->assignees
            : new Collection([$task->creator]);

        /** @var User $recipient */
        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(new TaskReminderNotification($task));
            } catch (\Throwable $e) {
                // A single undeliverable address must not block the remaining reminders.
                Log::error('Task reminder failed', [
                    'task_id' => $task->id,
                    'user_id' => $recipient->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
