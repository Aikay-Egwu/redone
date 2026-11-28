<?php

use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creating an organisation flashes a success toast', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('organisations.store'), ['name' => 'Acme']);

    $response->assertInertiaFlash('toast', [
        'type' => 'success',
        'message' => 'Organisation created.',
    ]);
});

test('creating a project flashes a success toast', function () {
    $owner = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);

    $this->actingAs($owner)
        ->post(route('projects.store'), [
            'organisation_id' => $organisation->id,
            'name' => 'Atlas rollout',
        ])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Project added.',
        ]);
});

test('updating and deleting a project flash success toasts', function () {
    $owner = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->patch(route('projects.update', $project), ['name' => 'Renamed project'])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Project updated.',
        ]);

    $this->actingAs($owner)
        ->delete(route('projects.destroy', $project))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Project deleted.',
        ]);
});

test('creating a task flashes a success toast', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), ['title' => 'Write the launch checklist'])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Task added.',
        ]);
});

test('creating a subtask flashes a subtask toast', function () {
    $user = User::factory()->create();
    $parent = Task::factory()->personal()->create(['created_by' => $user->id]);

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Break it down',
            'parent_id' => $parent->id,
        ])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Subtask added.',
        ]);
});

test('editing a task flashes an edited toast', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id, 'status' => 'todo']);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['title' => 'Renamed task'])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Task updated.',
        ]);
});

test('completing a task flashes a completed toast', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id, 'status' => 'todo']);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['status' => 'done'])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Task completed.',
        ]);
});

test('editing an already completed task does not flash the completed toast again', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'done',
        'completed_at' => now(),
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['title' => 'Renamed task'])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Task updated.',
        ]);
});

test('deleting a task flashes a success toast', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    $this->actingAs($user)
        ->delete(route('tasks.destroy', $task))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Task deleted.',
        ]);
});

test('dragging a card into done flashes a completed toast', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id, 'status' => 'in_progress']);

    $this->actingAs($user)
        ->patch(route('tasks.reorder', $task), [
            'status' => 'done',
            'position' => 1000,
        ])
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Task completed.',
        ]);
});

test('dragging a card that is not completed stays quiet', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id, 'status' => 'todo']);

    $this->actingAs($user)
        ->patch(route('tasks.reorder', $task), [
            'status' => 'in_progress',
            'position' => 2000,
        ])
        ->assertInertiaFlashMissing('toast');
});
