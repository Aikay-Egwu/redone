<?php

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * Create an open personal task with an explicit reminder schedule.
 *
 * The factory randomises `status`/`completed_at`, so both are pinned here to
 * keep the reminder assertions deterministic.
 *
 * @param  array<string, mixed>  $attributes
 */
function taskWithReminder(User $creator, array $attributes = []): Task
{
    /** @var Task $task */
    $task = Task::factory()->personal()->create([
        'created_by' => $creator->id,
        'status' => 'todo',
        'completed_at' => null,
        'reminder_at' => now()->subMinute(),
        'reminder_sent_at' => null,
        ...$attributes,
    ]);

    return $task;
}

test('due reminders are sent to every assignee exactly once', function () {
    Notification::fake();

    $creator = User::factory()->create();
    $firstAssignee = User::factory()->create();
    $secondAssignee = User::factory()->create();

    $task = taskWithReminder($creator);
    $task->assignees()->attach([$firstAssignee->id, $secondAssignee->id]);

    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertSentTo([$firstAssignee, $secondAssignee], TaskReminderNotification::class);
    Notification::assertNotSentTo($creator, TaskReminderNotification::class);

    expect($task->fresh()->reminder_sent_at)->not->toBeNull();

    // The reminder stamp keeps the next scheduled run idempotent.
    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertSentToTimes($firstAssignee, TaskReminderNotification::class, 1);
});

test('an unassigned task falls back to its creator', function () {
    Notification::fake();

    $creator = User::factory()->create();
    taskWithReminder($creator);

    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertSentTo($creator, TaskReminderNotification::class);
});

test('reminders in the future are left alone', function () {
    Notification::fake();

    $creator = User::factory()->create();
    $task = taskWithReminder($creator, ['reminder_at' => now()->addHour()]);

    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
    expect($task->fresh()->reminder_sent_at)->toBeNull();
});

test('completed tasks never trigger reminders', function () {
    Notification::fake();

    $creator = User::factory()->create();
    $task = taskWithReminder($creator);
    $task->assignees()->attach($creator->id);
    $task->update(['status' => 'done', 'completed_at' => now()]);

    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
    expect($task->fresh()->reminder_sent_at)->toBeNull();
});

test('a dry run lists due tasks without notifying or stamping them', function () {
    Notification::fake();

    $creator = User::factory()->create();
    $task = taskWithReminder($creator);
    $task->assignees()->attach($creator->id);

    $this->artisan('tasks:send-reminders', ['--dry-run' => true])->assertSuccessful();

    Notification::assertNothingSent();
    expect($task->fresh()->reminder_sent_at)->toBeNull();
});
