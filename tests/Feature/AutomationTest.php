<?php

use App\Models\CalendarFeed;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\SavedView;
use App\Models\Task;
use App\Models\TaskStep;
use App\Models\User;
use App\Models\Webhook;
use App\Support\Reporting\ProgressRollup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * An organisation with an owner, a member, an outsider and a shared project.
 *
 * @return array{owner: User, member: User, outsider: User, organisation: Organisation, project: Project}
 */
function automationWorkspace(): array
{
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);
    $organisation->members()->attach($member->id, ['role' => 'member']);

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
        'name' => 'Pricing Platform',
        'status' => 'active',
    ]);

    return compact('owner', 'member', 'outsider', 'organisation', 'project');
}

/**
 * @param  array<string, mixed>  $attributes
 */
function automationTask(Project $project, User $creator, array $attributes = []): Task
{
    return Task::factory()->create([
        'project_id' => $project->id,
        'created_by' => $creator->id,
        'status' => 'todo',
        'completed_at' => null,
        ...$attributes,
    ]);
}

test('global search finds visible tasks by title, notes and comments only', function () {
    ['owner' => $owner, 'member' => $member, 'outsider' => $outsider, 'project' => $project] = automationWorkspace();

    $task = automationTask($project, $owner, ['title' => 'Quarterly pricing review', 'notes' => null]);
    $task->comments()->create(['user_id' => $owner->id, 'body' => 'Waiting on legal sign-off']);

    automationTask($project, $owner, ['title' => 'Unrelated chore']);
    Task::factory()->personal()->create(['created_by' => $outsider->id, 'title' => 'Secret pricing memo']);

    $this->actingAs($member)
        ->getJson('/search?q=pricing')
        ->assertOk()
        ->assertJsonCount(1, 'tasks')
        ->assertJsonPath('tasks.0.id', $task->id);

    $this->actingAs($member)
        ->getJson('/search?q=legal')
        ->assertOk()
        ->assertJsonCount(1, 'tasks')
        ->assertJsonPath('tasks.0.id', $task->id);

    $this->actingAs($member)
        ->getJson('/search?q=pricing')
        ->assertJsonPath('projects.0.id', $project->id);
});

test('search strips wildcards and ignores one-character queries', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = automationWorkspace();
    automationTask($project, $owner, ['title' => 'Visible task']);

    $this->actingAs($member)
        ->getJson('/search?q=%25')
        ->assertOk()
        ->assertJsonCount(0, 'tasks')
        ->assertJsonCount(0, 'projects');

    $this->actingAs($member)
        ->getJson('/search?q=x')
        ->assertOk()
        ->assertJsonCount(0, 'tasks');
});

test('saved views persist a users filters and apply to the task board', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = automationWorkspace();

    $mine = automationTask($project, $owner, ['title' => 'Fix billing', 'priority' => 'high']);
    $mine->assignees()->attach($member->id);
    automationTask($project, $owner, ['title' => 'Low priority backlog', 'priority' => 'low']);

    $this->actingAs($member)
        ->post(route('tasks.views.store'), [
            'name' => 'My high priority',
            'filters' => ['assigned' => 'me', 'priorities' => ['high']],
        ])
        ->assertRedirect();

    $view = SavedView::sole();

    expect($view->user_id)->toBe($member->id)
        ->and($view->filters)->toBe(['assigned' => 'me', 'priorities' => ['high']]);

    $this->actingAs($member)
        ->get(route('tasks.index', ['assigned' => 'me', 'priorities' => ['high']]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tasks/Index')
            ->has('tasks', 1)
            ->where('tasks.0.id', $mine->id)
            ->has('saved_views', 1)
            ->where('saved_views.0.name', 'My high priority')
        );
});

test('only the owner can delete a saved view', function () {
    ['owner' => $owner, 'member' => $member] = automationWorkspace();

    $view = $owner->savedViews()->create(['name' => 'Owner view', 'filters' => ['status' => 'open']]);

    $this->actingAs($member)
        ->delete(route('tasks.views.destroy', $view))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('tasks.views.destroy', $view))
        ->assertRedirect();

    expect(SavedView::count())->toBe(0);
});

test('progress rollups blend completed tasks with checklist steps', function () {
    ['owner' => $owner, 'project' => $project] = automationWorkspace();

    $done = automationTask($project, $owner, ['status' => 'done', 'completed_at' => now()]);
    automationTask($project, $owner, ['status' => 'done', 'completed_at' => now()]);
    $open = automationTask($project, $owner);

    TaskStep::create(['task_id' => $done->id, 'title' => 'Write copy', 'is_completed' => true, 'sort_order' => 0]);
    TaskStep::create(['task_id' => $open->id, 'title' => 'Review copy', 'is_completed' => false, 'sort_order' => 0]);

    $progress = ProgressRollup::forProject($project->id);

    expect($progress['tasks_total'])->toBe(3)
        ->and($progress['tasks_done'])->toBe(2)
        ->and($progress['steps_total'])->toBe(2)
        ->and($progress['steps_done'])->toBe(1)
        ->and($progress['task_percent'])->toBe(67)
        ->and($progress['step_percent'])->toBe(50)
        ->and($progress['percent'])->toBe(60);
});

test('workload ranks assignees by their open task count', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = automationWorkspace();

    $first = automationTask($project, $owner);
    $second = automationTask($project, $owner);
    $third = automationTask($project, $owner);

    $first->assignees()->attach([$member->id]);
    $second->assignees()->attach([$member->id, $owner->id]);
    $third->assignees()->attach([$owner->id]);

    $workload = ProgressRollup::workload(
        Task::whereIn('id', [$first->id, $second->id, $third->id])->with('assignees:id,name')->get(['id', 'status']),
    );

    expect($workload[0]['id'])->toBe($member->id)
        ->and($workload[0]['open'])->toBe(2)
        ->and($workload[1]['id'])->toBe($owner->id)
        ->and($workload[1]['open'])->toBe(2);
});

test('the reports page exposes rollups, workloads, feeds and webhooks', function () {
    ['owner' => $owner, 'project' => $project] = automationWorkspace();
    automationTask($project, $owner, ['status' => 'done', 'completed_at' => now()]);
    automationTask($project, $owner);

    $webhook = Webhook::create([
        'organisation_id' => $project->organisation_id,
        'created_by' => $owner->id,
        'name' => 'Ops hook',
        'url' => 'https://hooks.example.test/tasks',
        'secret' => str_repeat('a', 48),
    ]);

    $this->actingAs($owner)
        ->get(route('reports'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Index')
            ->has('projects', 1)
            ->where('projects.0.progress.tasks_total', 2)
            ->where('projects.0.progress.tasks_done', 1)
            ->has('workload', 0)
            ->has('calendar_feeds', 0)
            ->has('organisations.0.webhooks', 1)
            ->where('organisations.0.webhooks.0.name', 'Ops hook')
        );

    expect($webhook->toArray())->not->toHaveKey('secret');
});

test('calendar feeds export dated open tasks and reject unknown tokens', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    Task::factory()->personal()->create([
        'created_by' => $owner->id,
        'title' => 'Ship ; release, now',
        'notes' => "Line one\nLine two",
        'status' => 'todo',
        'completed_at' => null,
        'expected_date' => '2026-12-01 09:00:00',
    ]);

    Task::factory()->personal()->create([
        'created_by' => $owner->id,
        'title' => 'Finished deadline',
        'status' => 'done',
        'completed_at' => now(),
        'expected_date' => '2026-12-02 09:00:00',
    ]);

    Task::factory()->personal()->create([
        'created_by' => $stranger->id,
        'title' => 'Stranger deadline',
        'status' => 'todo',
        'expected_date' => '2026-12-03 09:00:00',
    ]);

    $feed = $owner->calendarFeeds()->create([
        'name' => 'My deadlines',
        'token' => CalendarFeed::issueToken(),
    ]);

    $response = $this->get(route('calendar.show', ['token' => $feed->token]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

    $ics = $response->getContent();

    expect($ics)->toContain('BEGIN:VCALENDAR')
        ->and($ics)->toContain('X-WR-CALNAME:My deadlines')
        ->and($ics)->toContain('SUMMARY:Ship \; release\, now')
        ->and($ics)->toContain('DTSTART:20261201T')
        ->and($ics)->not->toContain('Finished deadline')
        ->and($ics)->not->toContain('Stranger deadline');

    $this->get('/calendar/'.str_repeat('z', 48).'.ics')->assertNotFound();
});

test('calendar feed creation checks that the scope is visible', function () {
    ['owner' => $owner, 'outsider' => $outsider, 'project' => $project] = automationWorkspace();

    $this->actingAs($outsider)
        ->post(route('calendar-feeds.store'), ['name' => 'Peeking', 'project_id' => $project->id])
        ->assertSessionHasErrors('project_id');

    expect(CalendarFeed::count())->toBe(0);

    $this->actingAs($owner)
        ->post(route('calendar-feeds.store'), ['name' => 'Delivery', 'project_id' => $project->id])
        ->assertRedirect();

    $feed = CalendarFeed::sole();

    expect($feed->project_id)->toBe($project->id)
        ->and($feed->token)->toHaveLength(48)
        ->and($feed->url)->toContain($feed->token);

    $this->actingAs($outsider)
        ->delete(route('calendar-feeds.destroy', $feed))
        ->assertForbidden();
});

test('completing a task posts one signed webhook', function () {
    ['owner' => $owner, 'project' => $project] = automationWorkspace();

    Http::fake(['https://hooks.example.test/*' => Http::response('ok', 200)]);

    $webhook = Webhook::create([
        'organisation_id' => $project->organisation_id,
        'created_by' => $owner->id,
        'name' => 'Ops hook',
        'url' => 'https://hooks.example.test/tasks',
        'secret' => str_repeat('s', 48),
    ]);

    $task = automationTask($project, $owner);

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'in_progress']);
    Http::assertNothingSent();

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['status' => 'done']);
    Http::assertSentCount(1);

    Http::assertSent(function (ClientRequest $request) use ($webhook, $task): bool {
        $payload = json_decode($request->body(), true);

        return $request->url() === $webhook->url
            && $request->hasHeader('X-Webhook-Event', 'task.completed')
            && $request->hasHeader('X-Webhook-Signature', 'sha256='.hash_hmac('sha256', $request->body(), $webhook->secret))
            && $payload['task']['id'] === $task->id;
    });

    $this->actingAs($owner)->patch(route('tasks.update', $task), ['title' => 'Renamed after completion']);
    Http::assertSentCount(1);

    expect($webhook->fresh()->last_status)->toBe(200)
        ->and($webhook->fresh()->last_triggered_at)->not->toBeNull();
});

test('webhooks are scoped to their organisation and only admins manage them', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project, 'organisation' => $organisation] = automationWorkspace();

    Http::fake(['https://hooks.example.test/*' => Http::response('ok', 200)]);

    $this->actingAs($member)
        ->post(route('organisations.webhooks.store', $organisation), [
            'name' => 'Member hook',
            'url' => 'https://hooks.example.test/member',
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('organisations.webhooks.store', $organisation), [
            'name' => 'Owner hook',
            'url' => 'https://hooks.example.test/owner',
        ])
        ->assertRedirect();

    $webhook = Webhook::sole();

    expect($webhook->organisation_id)->toBe($organisation->id)
        ->and($webhook->secret)->toHaveLength(48);

    // A task completed in a different organisation never reaches this hook.
    $otherOrganisation = Organisation::factory()->create(['owner_id' => $member->id]);
    $otherProject = Project::factory()->create([
        'organisation_id' => $otherOrganisation->id,
        'created_by' => $member->id,
    ]);
    $otherTask = automationTask($otherProject, $member);

    $this->actingAs($member)->patch(route('tasks.update', $otherTask), ['status' => 'done']);
    Http::assertNothingSent();

    $this->actingAs($owner)->patch(route('tasks.update', automationTask($project, $owner)), ['status' => 'done']);
    Http::assertSentCount(1);
});
