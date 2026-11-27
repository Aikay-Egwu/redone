<?php

use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStep;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('a user can create a personal task', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Write the launch checklist',
            'priority' => 'high',
        ])
        ->assertRedirect();

    $task = Task::sole();

    expect($task->title)->toBe('Write the launch checklist')
        ->and($task->priority)->toBe('high')
        ->and($task->status)->toBe('todo')
        ->and($task->created_by)->toBe($user->id)
        ->and($task->project_id)->toBeNull();
});

test('a task defaults to the creator as its only assignee', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tasks.store'), ['title' => 'Unowned work']);

    expect(Task::sole()->assignees->pluck('id')->all())->toBe([$user->id]);
});

test('creating a task as done stamps the completion date', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'Already finished',
        'status' => 'done',
    ]);

    expect(Task::sole()->completed_at)->not->toBeNull();
});

test('marking a task done via update stamps completion and clearing it resets', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id, 'status' => 'todo']);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['status' => 'done'])
        ->assertRedirect();

    expect($task->fresh()->completed_at)->not->toBeNull();

    $this->actingAs($user)->patch(route('tasks.update', $task), ['status' => 'todo']);

    expect($task->fresh()->completed_at)->toBeNull();
});

test('tasks are only listed for creators, assignees and organisation members', function () {
    $owner = User::factory()->create();
    $colleague = User::factory()->create();
    $outsider = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);
    $organisation->members()->attach($colleague->id, ['role' => 'member']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
    ]);

    $task = Task::factory()->create([
        'created_by' => $owner->id,
        'project_id' => $project->id,
    ]);

    expect(Task::query()->visibleTo($colleague)->whereKey($task->id)->exists())->toBeTrue()
        ->and(Task::query()->visibleTo($outsider)->whereKey($task->id)->exists())->toBeFalse();
});

test('a task only accepts a team from the project it belongs to', function () {
    $owner = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);

    $firstProject = Project::factory()->create(['organisation_id' => $organisation->id]);
    $secondProject = Project::factory()->create(['organisation_id' => $organisation->id]);

    $firstTeam = Team::factory()->create(['project_id' => $firstProject->id]);
    $secondTeam = Team::factory()->create(['project_id' => $secondProject->id]);

    $task = Task::factory()->personal()->create(['created_by' => $owner->id]);

    $this->actingAs($owner)
        ->patch(route('tasks.update', $task), [
            'project_id' => $secondProject->id,
            'team_id' => $firstTeam->id,
        ])
        ->assertSessionHasErrors('team_id');

    expect($task->fresh()->project_id)->toBeNull();

    $this->actingAs($owner)
        ->patch(route('tasks.update', $task), [
            'project_id' => $secondProject->id,
            'team_id' => $secondTeam->id,
        ])
        ->assertSessionHasNoErrors();

    expect($task->fresh()->project_id)->toBe($secondProject->id)
        ->and($task->fresh()->team_id)->toBe($secondTeam->id);
});

test('a task cannot move into a project the user cannot see', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $stranger->id]);
    $organisation->members()->attach($stranger->id, ['role' => 'owner']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $stranger->id,
    ]);

    $task = Task::factory()->personal()->create(['created_by' => $owner->id]);

    $this->actingAs($owner)
        ->patch(route('tasks.update', $task), ['project_id' => $project->id])
        ->assertForbidden();

    expect($task->fresh()->project_id)->toBeNull();
});

test('a task can be created with checklist steps', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Prepare the launch',
            'steps' => [
                ['title' => 'Write the copy'],
                ['title' => 'Publish', 'is_completed' => true, 'sort_order' => 3],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $steps = Task::sole()->steps;

    expect($steps)->toHaveCount(2)
        ->and($steps[0]->title)->toBe('Write the copy')
        ->and($steps[0]->is_completed)->toBeFalse()
        ->and($steps[0]->sort_order)->toBe(0)
        ->and($steps[1]->is_completed)->toBeTrue()
        ->and($steps[1]->sort_order)->toBe(3);
});

test('saving a task updates, adds and removes checklist steps', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);
    $editable = TaskStep::factory()->create([
        'task_id' => $task->id,
        'title' => 'Old title',
        'is_completed' => false,
        'sort_order' => 0,
    ]);
    $dropped = TaskStep::factory()->create(['task_id' => $task->id, 'sort_order' => 1]);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'steps' => [
                ['id' => $editable->id, 'title' => 'New title', 'is_completed' => true, 'sort_order' => 0],
                ['title' => 'Fresh step', 'sort_order' => 1],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $steps = $task->fresh()->steps;

    expect($steps)->toHaveCount(2)
        ->and($steps[0]->id)->toBe($editable->id)
        ->and($steps[0]->title)->toBe('New title')
        ->and($steps[0]->is_completed)->toBeTrue()
        ->and($steps[1]->title)->toBe('Fresh step')
        ->and($steps[1]->sort_order)->toBe(1)
        ->and(TaskStep::find($dropped->id))->toBeNull();
});

test('a task cannot adopt a checklist step from another task', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);
    $otherTask = Task::factory()->personal()->create(['created_by' => $user->id]);
    $foreign = TaskStep::factory()->create(['task_id' => $otherTask->id, 'title' => 'Not yours']);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'steps' => [['id' => $foreign->id, 'title' => 'Hijacked']],
        ])
        ->assertSessionHasErrors('steps.0.id');

    expect($foreign->fresh()->title)->toBe('Not yours');
});

test('the tasks page hides completed work unless a status is requested', function () {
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
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Index')
            ->has('tasks', 1)
            ->where('tasks.0.id', $active->id));

    $this->actingAs($user)
        ->get(route('tasks.index', ['status' => 'done']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.id', $finished->id));
});

test('the completed page lists finished tasks newest first', function () {
    $user = User::factory()->create();
    $older = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'done',
        'completed_at' => now()->subDay(),
    ]);
    $newer = Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'done',
        'completed_at' => now(),
    ]);
    Task::factory()->personal()->create([
        'created_by' => $user->id,
        'status' => 'todo',
        'completed_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('tasks.completed'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Completed')
            ->has('tasks', 2)
            ->where('tasks.0.id', $newer->id)
            ->where('tasks.1.id', $older->id)
            ->has('projects'));
});

test('the completed page filters by project and never leaks foreign tasks', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
    ]);

    $inProject = Task::factory()->create([
        'created_by' => $owner->id,
        'project_id' => $project->id,
        'status' => 'done',
        'completed_at' => now()->subMinutes(2),
    ]);
    $personal = Task::factory()->personal()->create([
        'created_by' => $owner->id,
        'status' => 'done',
        'completed_at' => now()->subMinute(),
    ]);
    Task::factory()->personal()->create([
        'created_by' => $outsider->id,
        'status' => 'done',
        'completed_at' => now(),
    ]);

    $this->actingAs($owner)
        ->get(route('tasks.completed'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 2)
            ->where('tasks.0.id', $personal->id)
            ->where('tasks.1.id', $inProject->id));

    $this->actingAs($owner)
        ->get(route('tasks.completed', ['project_id' => $project->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.id', $inProject->id));
});

test('only the creator or a project admin may delete a task', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();

    $task = Task::factory()->personal()->create(['created_by' => $creator->id]);
    $task->assignees()->attach($assignee->id);

    $this->actingAs($assignee)
        ->delete(route('tasks.destroy', $task))
        ->assertForbidden();

    $this->actingAs($creator)
        ->delete(route('tasks.destroy', $task))
        ->assertRedirect();

    expect(Task::find($task->id))->toBeNull();
});
