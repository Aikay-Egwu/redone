<?php

use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('sync returns the visible work with checklist steps', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id, 'status' => 'todo']);
    TaskStep::factory()->create(['task_id' => $task->id, 'title' => 'Call the supplier']);

    Task::factory()->personal()->create(['created_by' => User::factory()->create()->id]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/sync')
        ->assertOk()
        ->assertJsonCount(1, 'tasks.upserted')
        ->assertJsonPath('tasks.upserted.0.id', $task->id)
        ->assertJsonPath('tasks.upserted.0.steps.0.title', 'Call the supplier')
        ->assertJsonPath('tasks.deleted_ids', []);
});

test('sync reports deleted tasks and steps instead of dropping them', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);
    $step = TaskStep::factory()->create(['task_id' => $task->id, 'title' => 'Gone']);
    $step->delete();

    $deleted = Task::factory()->personal()->create(['created_by' => $user->id]);
    $deleted->delete();

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/sync')
        ->assertOk()
        ->assertJsonCount(1, 'tasks.upserted')
        ->assertJsonPath('tasks.upserted.0.steps.0.deleted_at', fn ($value): bool => $value !== null);

    expect($response->json('tasks.deleted_ids'))->toBe([$deleted->id]);
});

test('a delta sync only returns rows changed after the cursor', function () {
    $user = User::factory()->create();
    $stale = Task::factory()->personal()->create(['created_by' => $user->id]);
    $fresh = Task::factory()->personal()->create(['created_by' => $user->id]);

    DB::table('tasks')->where('id', $stale->id)->update(['updated_at' => now()->subDay()]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/sync?updated_since='.urlencode(now()->subHour()->toIso8601String()))
        ->assertOk()
        ->assertJsonCount(1, 'tasks.upserted')
        ->assertJsonPath('tasks.upserted.0.id', $fresh->id);
});

test('the cursor buffer absorbs a few seconds of clock drift', function () {
    $user = User::factory()->create();

    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    DB::table('tasks')->where('id', $task->id)->update(['updated_at' => now()->subSeconds(3)]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/sync?updated_since='.urlencode(now()->toIso8601String()))
        ->assertOk()
        ->assertJsonPath('tasks.upserted.0.id', $task->id);
});

test('sync covers organisation projects and never leaks foreign work', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);
    $organisation->members()->attach($member->id, ['role' => 'member']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
    ]);
    $task = Task::factory()->create(['created_by' => $owner->id, 'project_id' => $project->id]);

    $this->actingAs($member, 'sanctum')
        ->getJson('/api/v1/sync')
        ->assertOk()
        ->assertJsonPath('projects.upserted.0.id', $project->id)
        ->assertJsonPath('tasks.upserted.0.id', $task->id);

    $this->actingAs($outsider, 'sanctum')
        ->getJson('/api/v1/sync')
        ->assertOk()
        ->assertJsonCount(0, 'projects.upserted')
        ->assertJsonCount(0, 'tasks.upserted');

    $project->delete();

    $this->actingAs($member, 'sanctum')
        ->getJson('/api/v1/sync')
        ->assertOk()
        ->assertJsonPath('projects.deleted_ids', [$project->id]);
});
