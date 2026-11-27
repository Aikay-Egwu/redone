<?php

use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('a share sheet payload becomes a task with a derived title', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/tasks/ingest', [
            'text' => "Follow up with design\nAgree on the final icon set.",
        ])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Follow up with design');

    $task = Task::sole();

    expect($task->notes)->toBe("Follow up with design\nAgree on the final icon set.")
        ->and($task->created_by)->toBe($user->id)
        ->and($task->priority)->toBe('medium');
});

test('a shared url alone becomes a task that keeps the source link', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/tasks/ingest', ['url' => 'https://example.com/article'])
        ->assertCreated()
        ->assertJsonPath('data.title', 'https://example.com/article')
        ->assertJsonPath('data.notes', 'Source: https://example.com/article');
});

test('sharing into a visible project files the task there', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);
    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
    ]);

    $this->actingAs($owner, 'sanctum')
        ->postJson('/api/v1/tasks/ingest', [
            'title' => 'Draft the launch note',
            'project_id' => $project->id,
            'priority' => 'high',
        ])
        ->assertCreated()
        ->assertJsonPath('data.project_id', $project->id)
        ->assertJsonPath('data.priority', 'high');
});

test('sharing into a foreign project is forbidden', function () {
    $user = User::factory()->create();
    $project = Project::factory()->standalone()->create([
        'created_by' => User::factory()->create()->id,
    ]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/tasks/ingest', [
            'title' => 'Sneaky task',
            'project_id' => $project->id,
        ])
        ->assertForbidden();

    expect(Task::count())->toBe(0);
});

test('an inbound email to the user address creates a personal task', function () {
    $user = User::factory()->create();

    $this->postJson(URL::signedRoute('api.mail-ingest'), [
        'Subject' => 'Renew the SSL certificate',
        'TextBody' => 'It expires in ten days.',
        'To' => 'tasks+'.$user->ingest_token.'@mail.example.com',
    ])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Renew the SSL certificate')
        ->assertJsonPath('data.notes', 'It expires in ten days.');

    expect(Task::sole()->created_by)->toBe($user->id)
        ->and(Task::sole()->project_id)->toBeNull();
});

test('an email to a project address files the task into that project', function () {
    $owner = User::factory()->create();
    $project = Project::factory()->standalone()->create(['created_by' => $owner->id]);

    $this->postJson(URL::signedRoute('api.mail-ingest'), [
        'Subject' => 'Check the staging deploy',
        'TextBody' => 'Please verify the build.',
        'ToFull' => [['Email' => 'tasks+'.$project->ingest_token.'@mail.example.com']],
    ])
        ->assertCreated()
        ->assertJsonPath('data.project_id', $project->id);

    expect(Task::sole()->created_by)->toBe($owner->id);
});

test('unsigned or unknown ingest requests are rejected', function () {
    $this->postJson('/api/v1/mail-ingest', [
        'Subject' => 'No signature',
        'To' => 'tasks+something@mail.example.com',
    ])->assertForbidden();

    $this->postJson(URL::signedRoute('api.mail-ingest'), [
        'Subject' => 'Unknown token',
        'To' => 'tasks+unknown-token@mail.example.com',
    ])->assertUnprocessable();

    expect(Task::count())->toBe(0);
});

test('the profile exposes the address users can forward mail to', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.ingest_address', 'tasks+'.$user->ingest_token.'@mail.example.com')
        ->assertJsonMissingPath('data.ingest_token');
});
