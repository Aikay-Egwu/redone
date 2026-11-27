<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Build an open personal task with deterministic fields.
 *
 * @param  array<string, mixed>  $attributes
 */
function myDayTask(User $owner, array $attributes = []): Task
{
    return Task::factory()->personal()->create([
        'created_by' => $owner->id,
        'status' => 'todo',
        'priority' => 'medium',
        'completed_at' => null,
        'expected_date' => null,
        'reminder_at' => null,
        'reminder_sent_at' => null,
        ...$attributes,
    ]);
}

test('guests cannot see my day', function () {
    $this->get(route('my-day'))->assertRedirect(route('login'));
});

test('my day splits visible open tasks into overdue, today, upcoming and reminders', function () {
    $this->travelTo('2026-03-02 08:00:00'); // A Monday.

    $user = User::factory()->create();
    $outsider = User::factory()->create();

    $overdue = myDayTask($user, ['expected_date' => '2026-02-27 09:00:00']);
    $today = myDayTask($user, ['expected_date' => '2026-03-02 12:00:00']);
    $tomorrow = myDayTask($user, ['expected_date' => '2026-03-03 09:00:00']);
    $seventhDay = myDayTask($user, ['expected_date' => '2026-03-09 09:00:00']);
    $eighthDay = myDayTask($user, ['expected_date' => '2026-03-10 09:00:00']);
    $doneToday = myDayTask($user, ['status' => 'done', 'completed_at' => now(), 'expected_date' => '2026-03-02 10:00:00']);
    $foreign = myDayTask($outsider, ['expected_date' => '2026-03-02 11:00:00']);

    $reminder = myDayTask($user, ['reminder_at' => '2026-03-02 07:00:00']);
    $futureReminder = myDayTask($user, ['reminder_at' => '2026-03-05 07:00:00']);
    $reminderSent = myDayTask($user, [
        'reminder_at' => '2026-03-02 07:00:00',
        'reminder_sent_at' => '2026-03-02 07:01:00',
    ]);

    $this->actingAs($user)
        ->get(route('my-day'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('MyDay/Index')
            ->where('sections.overdue.count', 1)
            ->where('sections.overdue.tasks.0.id', $overdue->id)
            ->where('sections.today.count', 1)
            ->where('sections.today.tasks.0.id', $today->id)
            ->where('sections.upcoming.count', 2)
            ->where('sections.upcoming.tasks.0.id', $tomorrow->id)
            ->where('sections.upcoming.tasks.1.id', $seventhDay->id)
            ->where('sections.reminders.count', 1)
            ->where('sections.reminders.tasks.0.id', $reminder->id)
            ->has('projects')
        );
});
