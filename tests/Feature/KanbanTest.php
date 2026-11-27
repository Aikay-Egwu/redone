<?php

use App\Events\TaskCompleted;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('dragging a card updates its status and position', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'todo',
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.reorder', $task), [
            'status' => 'in_progress',
            'position' => 2000,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $task->refresh();

    expect($task->status)->toBe('in_progress')
        ->and($task->position)->toBe(2000);
});

test('dropping a card into done stamps completion and fires the event', function () {
    Event::fake([TaskCompleted::class]);

    $user = User::factory()->create();
    $task = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'review',
        'completed_at' => null,
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.reorder', $task), [
            'status' => 'done',
            'position' => 1000,
        ])
        ->assertRedirect();

    expect($task->fresh()->completed_at)->not->toBeNull();

    Event::assertDispatched(TaskCompleted::class, fn (TaskCompleted $event): bool => $event->task->id === $task->id);
});

test('reordering validates the status and position payload', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    $this->actingAs($user)
        ->patch(route('tasks.reorder', $task), [
            'status' => 'archived',
            'position' => -5,
        ])
        ->assertSessionHasErrors(['status', 'position']);

    expect($task->fresh()->status)->not->toBe('archived');
});

test('only users who can see a task may reorder it', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $owner->id]);

    $this->actingAs($outsider)
        ->patch(route('tasks.reorder', $task), [
            'status' => 'in_progress',
            'position' => 1000,
        ])
        ->assertForbidden();

    expect($task->fresh()->status)->toBe($task->status);
});

test('the board view includes completed tasks while the list hides them', function () {
    $user = User::factory()->create();
    $active = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'todo',
        'completed_at' => null,
    ]);
    $finished = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'done',
        'completed_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('tasks.index', ['view' => 'board']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Index')
            ->has('tasks', 2)
            ->where('filters.view', 'board'));

    $this->actingAs($user)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.id', $active->id));
});

test('tasks are ordered by their kanban position before recency', function () {
    $user = User::factory()->create();
    $later = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'todo',
        'position' => 3000,
        'completed_at' => null,
    ]);
    $earlier = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'todo',
        'position' => 1000,
        'completed_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 2)
            ->where('tasks.0.id', $earlier->id)
            ->where('tasks.1.id', $later->id));
});
