<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the web form rejects an unsupported recurrence rule', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Standup notes',
            'recurrence_rule' => 'FREQ=HOURLY',
        ])
        ->assertSessionHasErrors('recurrence_rule');

    expect(Task::count())->toBe(0);
});

test('the web form persists a supported recurrence rule', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Standup notes',
            'recurrence_rule' => 'FREQ=WEEKLY;BYDAY=MO,WE',
        ])
        ->assertSessionHasNoErrors();

    expect(Task::sole()->recurrence_rule)->toBe('FREQ=WEEKLY;BYDAY=MO,WE');
});

test('updating a task rejects an unsupported recurrence rule', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['recurrence_rule' => 'FREQ=DAILY;COUNT=4'])
        ->assertSessionHasErrors('recurrence_rule');

    expect($task->fresh()->recurrence_rule)->toBeNull();
});

test('the api rejects an unsupported recurrence rule', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/tasks', [
            'title' => 'Mobile capture',
            'recurrence_rule' => 'FREQ=YEARLY',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('recurrence_rule');
});

test('the api accepts a supported recurrence rule', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/tasks', [
            'title' => 'Mobile capture',
            'recurrence_rule' => 'FREQ=MONTHLY',
        ])
        ->assertCreated()
        ->assertJsonPath('data.recurrence_rule', 'FREQ=MONTHLY');
});
