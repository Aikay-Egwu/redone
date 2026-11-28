<?php

use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Build an organisation with one owner, one admin, one plain member and a
 * project owned by the organisation.
 *
 * @return array{owner: User, admin: User, member: User, organisation: Organisation, project: Project}
 */
function organisationWithManagedProject(): array
{
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);
    $organisation->members()->attach($admin->id, ['role' => 'admin']);
    $organisation->members()->attach($member->id, ['role' => 'member']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
        'name' => 'Atlas rollout',
        'status' => 'active',
    ]);

    return compact('owner', 'admin', 'member', 'organisation', 'project');
}

test('the organisation page flags which projects the viewer can manage', function () {
    ['owner' => $owner, 'admin' => $admin, 'member' => $member, 'organisation' => $organisation] = organisationWithManagedProject();

    foreach ([$owner, $admin] as $manager) {
        $this->actingAs($manager)
            ->get(route('organisations.show', $organisation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organisations/Show')
                ->where('organisation.projects.0.can_manage', true));
    }

    $this->actingAs($member)
        ->get(route('organisations.show', $organisation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('organisation.projects.0.can_manage', false));
});

test('the projects index lists only projects the viewer can reach', function () {
    ['member' => $member, 'project' => $project, 'organisation' => $organisation] = organisationWithManagedProject();

    $outsider = User::factory()->create();

    Project::factory()->standalone()->create([
        'created_by' => $outsider->id,
        'name' => 'Private ledger',
    ]);

    $this->actingAs($member)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Index')
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.organisation.name', $organisation->name)
            ->where('projects.0.progress.percent', 0));
});

test('a project can be edited from the organisation', function () {
    ['owner' => $owner, 'project' => $project] = organisationWithManagedProject();

    $this->actingAs($owner)
        ->patch(route('projects.update', $project), [
            'name' => 'Atlas rollout v2',
            'status' => 'on_hold',
            'start_date' => '2026-01-05',
            'end_date' => '2026-03-01',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $updated = $project->fresh();

    expect($updated->name)->toBe('Atlas rollout v2')
        ->and($updated->status)->toBe('on_hold')
        ->and($updated->start_date->toDateString())->toBe('2026-01-05');
});

test('a plain organisation member cannot edit or delete a project', function () {
    ['member' => $member, 'organisation' => $organisation, 'project' => $project] = organisationWithManagedProject();

    $this->actingAs($member)
        ->patch(route('projects.update', $project), ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($member)
        ->delete(route('projects.destroy', $project))
        ->assertForbidden();

    expect($project->fresh()->name)->toBe('Atlas rollout')
        ->and(Project::find($project->id))->not->toBeNull()
        ->and($organisation->fresh())->not->toBeNull();
});

test('the project page delivers its tasks and the project picker', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = organisationWithManagedProject();

    $team = Team::factory()->create([
        'project_id' => $project->id,
        'name' => 'Backend',
    ]);

    $task = Task::factory()->create([
        'project_id' => $project->id,
        'team_id' => $team->id,
        'created_by' => $owner->id,
        'title' => 'Ship the ingest endpoint',
        'status' => 'todo',
    ]);
    $task->assignees()->attach($member->id);
    $task->steps()->create(['title' => 'Draft the schema', 'sort_order' => 0]);

    $otherProject = Project::factory()->create([
        'organisation_id' => $project->organisation_id,
        'created_by' => $owner->id,
        'name' => 'Unrelated work',
    ]);
    Task::factory()->create([
        'project_id' => $otherProject->id,
        'created_by' => $owner->id,
        'title' => 'Not on this page',
    ]);

    $this->actingAs($member)
        ->get(route('projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Projects/Show')
            ->where('can_manage', false)
            ->has('project.tasks', 1)
            ->where('project.tasks.0.title', 'Ship the ingest endpoint')
            ->where('project.tasks.0.team.name', 'Backend')
            ->where('project.tasks.0.assignees.0.id', $member->id)
            ->where('project.tasks.0.steps.0.title', 'Draft the schema')
            ->has('projects', 2)
            ->where('projects.0.teams.0.name', 'Backend')
            ->etc());
});

test('an outsider cannot open a project page', function () {
    ['project' => $project] = organisationWithManagedProject();

    $this->actingAs(User::factory()->create())
        ->get(route('projects.show', $project))
        ->assertForbidden();
});

test('deleting a project removes its teams and detaches its tasks', function () {
    ['owner' => $owner, 'organisation' => $organisation, 'project' => $project] = organisationWithManagedProject();

    $task = Task::factory()->create([
        'project_id' => $project->id,
        'created_by' => $owner->id,
    ]);
    $team = Team::factory()->create(['project_id' => $project->id]);

    $this->actingAs($owner)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('organisations.show', $organisation));

    expect(Project::find($project->id))->toBeNull()
        ->and(Team::find($team->id))->toBeNull()
        ->and($task->fresh()->project_id)->toBeNull();
});

test('deleting a standalone project returns to the dashboard', function () {
    $owner = User::factory()->create();
    $project = Project::factory()->standalone()->create([
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('dashboard'));

    expect(Project::find($project->id))->toBeNull();
});

test('the api lets the creator edit and delete a project', function () {
    ['owner' => $owner, 'project' => $project] = organisationWithManagedProject();

    $this->actingAs($owner, 'sanctum')
        ->patchJson("/api/v1/projects/{$project->id}", [
            'name' => 'Atlas rollout v3',
            'status' => 'completed',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Atlas rollout v3')
        ->assertJsonPath('data.status', 'completed');

    $this->actingAs($owner, 'sanctum')
        ->deleteJson("/api/v1/projects/{$project->id}")
        ->assertNoContent();

    expect(Project::find($project->id))->toBeNull();
});

test('the api rejects project edits and deletes from a plain member', function () {
    ['member' => $member, 'project' => $project] = organisationWithManagedProject();

    $this->actingAs($member, 'sanctum')
        ->patchJson("/api/v1/projects/{$project->id}", ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($member, 'sanctum')
        ->deleteJson("/api/v1/projects/{$project->id}")
        ->assertForbidden();

    expect($project->fresh()->name)->toBe('Atlas rollout');
});
