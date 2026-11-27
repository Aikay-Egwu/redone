<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * Build a recurring personal task owned by the given user.
 *
 * @param  array<string, mixed>  $attributes
 */
function recurringTask(User $owner, string $rule, array $attributes = []): Task
{
    return Task::factory()->personal()->create([
        'created_by' => $owner->id,
        'status' => 'todo',
        'priority' => 'medium',
        'notes' => null,
        'completed_at' => null,
        'reminder_at' => null,
        'recurrence_rule' => $rule,
        ...$attributes,
    ]);
}

test('completing a recurring task spawns exactly one follow-up task', function () {
    Notification::fake();
    $this->travelTo('2026-03-02 08:00:00');

    $owner = User::factory()->create();
    $assignee = User::factory()->create();

    $task = recurringTask($owner, 'FREQ=WEEKLY', [
        'title' => 'Weekly planning',
        'notes' => 'Bring the roadmap',
        'priority' => 'high',
        'expected_date' => '2026-03-02 09:00:00',
        'reminder_at' => '2026-03-02 08:30:00',
    ]);
    $task->assignees()->sync([$owner->id, $assignee->id]);
    $task->steps()->create(['title' => 'Collect updates', 'is_completed' => true, 'sort_order' => 2]);

    $this->actingAs($owner)
        ->patch(route('tasks.update', $task), ['status' => 'done'])
        ->assertRedirect();

    $children = Task::query()->where('recurrence_parent_id', $task->id)->get();

    expect($children)->toHaveCount(1);

    $child = $children->first();

    expect($child->title)->toBe('Weekly planning')
        ->and($child->notes)->toBe('Bring the roadmap')
        ->and($child->priority)->toBe('high')
        ->and($child->status)->toBe('todo')
        ->and($child->completed_at)->toBeNull()
        ->and($child->recurrence_rule)->toBe('FREQ=WEEKLY')
        ->and($child->expected_date?->toDateTimeString())->toBe('2026-03-09 09:00:00')
        ->and($child->reminder_at?->toDateTimeString())->toBe('2026-03-09 08:30:00')
        ->and($child->assignees->pluck('id')->sort()->values()->all())
        ->toBe(collect([$owner->id, $assignee->id])->sort()->values()->all())
        ->and($child->steps->pluck('title')->all())->toBe(['Collect updates'])
        ->and($child->steps->pluck('is_completed')->all())->toBe([false])
        ->and($child->steps->pluck('sort_order')->all())->toBe([2]);

    // Spawning must never re-notify; the next reminder is the scheduler's job.
    Notification::assertNothingSent();
});

test('reopening and completing again does not duplicate the follow-up', function () {
    $this->travelTo('2026-03-02 08:00:00');

    $owner = User::factory()->create();
    $task = recurringTask($owner, 'FREQ=DAILY', [
        'expected_date' => '2026-03-02 09:00:00',
    ]);

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);
    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'todo']);
    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);

    expect(Task::query()->where('recurrence_parent_id', $task->id)->count())->toBe(1);
});

test('a long overdue task catches up without losing its weekly cadence', function () {
    $this->travelTo('2026-03-10 10:00:00');

    $owner = User::factory()->create();
    $task = recurringTask($owner, 'FREQ=WEEKLY', [
        'expected_date' => '2026-02-01 09:00:00',
    ]);

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);

    $child = Task::query()->where('recurrence_parent_id', $task->id)->sole();

    // Sundays at 09:00; the first occurrence after the Tuesday completion.
    expect($child->expected_date?->toDateTimeString())->toBe('2026-03-15 09:00:00');
});

test('a monthly recurrence returns to its original day after a short month', function () {
    $owner = User::factory()->create();

    $this->travelTo('2026-01-31 10:00:00');
    $task = recurringTask($owner, 'FREQ=MONTHLY', [
        'expected_date' => '2026-01-31 09:00:00',
    ]);

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);

    $child = Task::query()->where('recurrence_parent_id', $task->id)->sole();

    expect($child->expected_date?->toDateTimeString())->toBe('2026-02-28 09:00:00');

    $this->travelTo('2026-02-28 10:00:00');
    $this->actingAs($owner)->patch(route('tasks.update', $child), ['status' => 'done']);

    $grandchild = Task::query()->where('recurrence_parent_id', $child->id)->sole();

    expect($grandchild->expected_date?->toDateTimeString())->toBe('2026-03-31 09:00:00');
});

test('tasks expose a human readable recurrence label', function () {
    $labelled = Task::factory()
        ->personal()
        ->recurring('FREQ=WEEKLY;BYDAY=MO,WE')
        ->make();

    expect($labelled->recurrence_label)->toBe('Weekly on Mon, Wed')
        ->and(Task::factory()->personal()->make()->recurrence_label)->toBeNull();
});

test('a rule whose until already passed spawns nothing', function () {
    $this->travelTo('2026-03-02 08:00:00');

    $owner = User::factory()->create();
    $task = recurringTask($owner, 'FREQ=DAILY;UNTIL=2026-03-01T23:59:59', [
        'expected_date' => '2026-03-02 09:00:00',
    ]);

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);

    expect(Task::query()->where('recurrence_parent_id', $task->id)->count())->toBe(0);
});

test('the api completes the same recurring behaviour as the web form', function () {
    $this->travelTo('2026-03-02 08:00:00');

    $owner = User::factory()->create();
    $task = recurringTask($owner, 'FREQ=WEEKLY', [
        'expected_date' => '2026-03-02 09:00:00',
    ]);

    $this->actingAs($owner, 'sanctum')
        ->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'done'])
        ->assertOk()
        ->assertJsonPath('data.status', 'done');

    $child = Task::query()->where('recurrence_parent_id', $task->id)->sole();

    expect($child->expected_date?->toDateTimeString())->toBe('2026-03-09 09:00:00');
});

test('a task without a rule never spawns a follow-up', function () {
    $this->travelTo('2026-03-02 08:00:00');

    $owner = User::factory()->create();
    $task = recurringTask($owner, 'FREQ=DAILY', [
        'recurrence_rule' => null,
        'expected_date' => '2026-03-02 09:00:00',
    ]);

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);

    expect(Task::query()->whereNotNull('recurrence_parent_id')->count())->toBe(0);
});
