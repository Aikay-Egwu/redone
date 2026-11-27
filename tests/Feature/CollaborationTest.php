<?php

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Organisation with an owner, a plain member and a project both can see.
 *
 * @return array{owner: User, member: User, outsider: User, organisation: Organisation, project: Project}
 */
function collaborationWorkspace(): array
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
        'status' => 'active',
    ]);

    return compact('owner', 'member', 'outsider', 'organisation', 'project');
}

/**
 * A project task owned by the workspace owner.
 *
 * @param  array<string, mixed>  $attributes
 */
function collaborationTask(Project $project, User $owner, array $attributes = []): Task
{
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'created_by' => $owner->id,
        'status' => 'todo',
        'priority' => 'medium',
        'expected_date' => null,
        'completed_at' => null,
        ...$attributes,
    ]);

    $task->assignees()->attach($owner->id);

    return $task;
}

test('a comment stores mentions, notifies teammates and lands in the audit trail', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)
        ->post(route('tasks.comments.store', $task), [
            'body' => 'Hey @'.$member->name.', can you review this?',
            'mentioned_user_ids' => [$member->id],
        ])
        ->assertRedirect();

    $comment = Comment::sole();

    expect($comment->body)->toContain('review this')
        ->and($comment->user_id)->toBe($owner->id)
        ->and($comment->mentionedUsers->pluck('id')->all())->toBe([$member->id]);

    expect($member->notifications()->count())->toBe(1)
        ->and($member->notifications()->sole()->data['type'])->toBe('mention')
        ->and($member->notifications()->sole()->data['task_id'])->toBe($task->id)
        ->and($owner->notifications()->count())->toBe(0);

    expect(TaskActivity::where('task_id', $task->id)->where('action', 'commented')->exists())->toBeTrue();
});

test('mentions are limited to people who can see the task', function () {
    ['owner' => $owner, 'outsider' => $outsider, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)
        ->post(route('tasks.comments.store', $task), [
            'body' => 'Paging @stranger',
            'mentioned_user_ids' => [$outsider->id],
        ])
        ->assertSessionHasErrors('mentioned_user_ids.0');

    expect(Comment::count())->toBe(0);
});

test('outsiders cannot comment on a task they cannot see', function () {
    ['owner' => $owner, 'outsider' => $outsider, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($outsider)
        ->post(route('tasks.comments.store', $task), ['body' => 'Sneaking in'])
        ->assertForbidden();
});

test('only the author or a task admin may delete a comment', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $comment = $task->comments()->create(['user_id' => $owner->id, 'body' => 'Owner note']);

    $this->actingAs($member)
        ->delete(route('comments.destroy', $comment))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('comments.destroy', $comment))
        ->assertRedirect();

    expect(Comment::count())->toBe(0);
});

test('a comment can carry an attachment that is cleaned up with the comment', function () {
    Storage::fake('local');
    ['owner' => $owner, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)->post(route('tasks.comments.store', $task), [
        'body' => 'Spec attached',
        'file' => UploadedFile::fake()->create('spec.pdf', 120, 'application/pdf'),
    ])->assertRedirect();

    $comment = Comment::sole();
    $attachment = Attachment::sole();

    expect($attachment->attachable_id)->toBe($comment->id)
        ->and($attachment->attachable_type)->toBe(Comment::class)
        ->and($attachment->name)->toBe('spec.pdf');

    Storage::disk('local')->assertExists($attachment->path);

    $this->actingAs($owner)
        ->delete(route('comments.destroy', $comment))
        ->assertRedirect();

    Storage::disk('local')->assertMissing($attachment->path);
    expect(Attachment::count())->toBe(0);
});

test('task attachments upload through the app and download through a signed url', function () {
    Storage::fake('local');
    ['owner' => $owner, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)
        ->post(route('tasks.attachments.store', $task), [
            'file' => UploadedFile::fake()->create('brief.docx', 80, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])
        ->assertRedirect();

    $attachment = Attachment::sole();

    expect($attachment->name)->toBe('brief.docx')
        ->and($attachment->user_id)->toBe($owner->id);

    Storage::disk('local')->assertExists($attachment->path);
    expect(TaskActivity::where('action', 'attachment_added')->sole()->new_value)->toBe('brief.docx');

    $this->get($attachment->downloadUrl())
        ->assertOk()
        ->assertDownload('brief.docx');
});

test('an attachment expires without a signature and outsiders cannot delete files', function () {
    Storage::fake('local');
    ['owner' => $owner, 'outsider' => $outsider, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)->post(route('tasks.attachments.store', $task), [
        'file' => UploadedFile::fake()->create('plan.txt', 1, 'text/plain'),
    ]);

    $attachment = Attachment::sole();

    $this->get(route('attachments.download', $attachment))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->delete(route('attachments.destroy', $attachment))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('attachments.destroy', $attachment))
        ->assertRedirect();

    Storage::disk('local')->assertMissing($attachment->path);
    expect(Attachment::count())->toBe(0);
});

test('blockers mark a task as blocked until the blocker is finished', function () {
    ['owner' => $owner, 'project' => $project] = collaborationWorkspace();
    $blocker = collaborationTask($project, $owner, ['title' => 'Design handoff', 'status' => 'in_progress']);
    $task = collaborationTask($project, $owner, ['title' => 'Build landing page']);

    $this->actingAs($owner)
        ->post(route('tasks.dependencies.store', $task), ['depends_on_task_id' => $blocker->id])
        ->assertRedirect();

    expect($task->blockers()->pluck('tasks.id')->all())->toBe([$blocker->id])
        ->and($task->fresh()->is_blocked)->toBeTrue()
        ->and(TaskActivity::where('action', 'dependency_added')->exists())->toBeTrue();

    $this->actingAs($owner)->patch(route('tasks.update', $blocker), ['status' => 'done']);

    expect($task->fresh()->is_blocked)->toBeFalse();

    $this->actingAs($owner)
        ->delete(route('tasks.dependencies.destroy', [$task, $blocker]))
        ->assertRedirect();

    expect($task->blockers()->count())->toBe(0);
});

test('dependency cycles and self links are rejected', function () {
    ['owner' => $owner, 'project' => $project] = collaborationWorkspace();
    $first = collaborationTask($project, $owner, ['title' => 'Draft spec']);
    $second = collaborationTask($project, $owner, ['title' => 'Review spec']);

    $this->actingAs($owner)
        ->post(route('tasks.dependencies.store', $first), ['depends_on_task_id' => $first->id])
        ->assertSessionHasErrors('depends_on_task_id');

    $this->actingAs($owner)
        ->post(route('tasks.dependencies.store', $second), ['depends_on_task_id' => $first->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)
        ->post(route('tasks.dependencies.store', $first), ['depends_on_task_id' => $second->id])
        ->assertSessionHasErrors('depends_on_task_id');

    expect($first->blockers()->count())->toBe(0);
});

test('the audit trail records status, priority, due date and assignee changes', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)->patch(route('tasks.update', $task), [
        'status' => 'in_progress',
        'priority' => 'urgent',
        'expected_date' => '2026-12-01T09:00:00Z',
        'assignee_ids' => [$owner->id, $member->id],
    ])->assertRedirect();

    $actions = TaskActivity::where('task_id', $task->id)->pluck('action')->all();

    expect($actions)->toContain('status_changed')
        ->and($actions)->toContain('priority_changed')
        ->and($actions)->toContain('due_date_changed')
        ->and($actions)->toContain('assignees_changed');

    $assignees = TaskActivity::where('action', 'assignees_changed')->sole();

    expect($assignees->old_value)->toBe($owner->name)
        ->and($assignees->new_value)->toContain($member->name);
});

test('subtasks are nested and recorded on the parent timeline', function () {
    ['owner' => $owner, 'project' => $project] = collaborationWorkspace();
    $parent = collaborationTask($project, $owner, ['title' => 'Ship release']);

    $this->actingAs($owner)->post(route('tasks.store'), [
        'title' => 'Write changelog',
        'parent_id' => $parent->id,
        'project_id' => $project->id,
    ])->assertRedirect();

    $subtask = Task::where('title', 'Write changelog')->sole();

    expect($subtask->parent_id)->toBe($parent->id)
        ->and($parent->subtasks()->count())->toBe(1)
        ->and(TaskActivity::where('task_id', $parent->id)->where('action', 'subtask_added')->exists())->toBeTrue();
});

test('the detail endpoint returns discussion, files, activity, subtasks and blockers', function () {
    Storage::fake('local');
    ['owner' => $owner, 'project' => $project] = collaborationWorkspace();
    $blocker = collaborationTask($project, $owner, ['title' => 'Infra ready']);
    $task = collaborationTask($project, $owner, ['title' => 'Deploy app']);

    $task->comments()->create(['user_id' => $owner->id, 'body' => 'Waiting on infra']);
    $task->attachments()->create([
        'user_id' => $owner->id,
        'disk' => 'local',
        'name' => 'runbook.md',
        'path' => 'attachments/tasks/'.$task->id.'/runbook.md',
        'mime_type' => 'text/markdown',
        'size' => 12,
    ]);
    $task->blockers()->attach($blocker->id);
    $task->subtasks()->create([
        'created_by' => $owner->id,
        'project_id' => $project->id,
        'title' => 'Warm caches',
        'status' => 'todo',
        'priority' => 'medium',
    ]);

    $this->actingAs($owner)
        ->getJson(route('tasks.detail', $task))
        ->assertOk()
        ->assertJsonPath('task.id', $task->id)
        ->assertJsonPath('comments.0.body', 'Waiting on infra')
        ->assertJsonPath('attachments.0.name', 'runbook.md')
        ->assertJsonPath('blockers.0.id', $blocker->id)
        ->assertJsonPath('blocking', [])
        ->assertJsonPath('subtasks.0.title', 'Warm caches')
        ->assertJsonCount(2, 'members');

    $this->actingAs(User::factory()->create())
        ->getJson(route('tasks.detail', $task))
        ->assertForbidden();
});

test('the api exposes comments, attachments, dependencies and notifications', function () {
    Storage::fake('local');
    ['owner' => $owner, 'member' => $member, 'project' => $project] = collaborationWorkspace();
    $blocker = collaborationTask($project, $owner, ['title' => 'Legal sign-off']);
    $task = collaborationTask($project, $owner, ['title' => 'Publish pricing']);

    $this->actingAs($owner, 'sanctum')
        ->postJson("/api/v1/tasks/{$task->id}/comments", [
            'body' => 'Looped in @'.$member->name,
            'mentioned_user_ids' => [$member->id],
        ])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Looped in @'.$member->name)
        ->assertJsonPath('data.mentioned_users.0.id', $member->id);

    $this->actingAs($owner, 'sanctum')
        ->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->image('pricing.png'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'pricing.png')
        ->assertJsonStructure(['data' => ['download_url']]);

    $downloadUrl = $this->actingAs($owner, 'sanctum')
        ->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->create('quotes.csv', 2, 'text/csv'),
        ])
        ->json('data.download_url');

    $this->get($downloadUrl)->assertOk();

    $this->actingAs($owner, 'sanctum')
        ->postJson("/api/v1/tasks/{$task->id}/dependencies", [
            'depends_on_task_id' => $blocker->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.0.id', $blocker->id);

    $this->actingAs($owner, 'sanctum')
        ->getJson("/api/v1/tasks/{$task->id}")
        ->assertOk()
        ->assertJsonPath('data.task.id', $task->id)
        ->assertJsonPath('data.blockers.0.id', $blocker->id)
        ->assertJsonPath('data.comments.0.body', 'Looped in @'.$member->name);

    $feed = $this->actingAs($member, 'sanctum')
        ->getJson('/api/v1/notifications')
        ->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->json();

    $this->actingAs($member, 'sanctum')
        ->postJson("/api/v1/notifications/{$feed['data'][0]['id']}/read")
        ->assertNoContent();

    $this->actingAs($member, 'sanctum')
        ->getJson('/api/v1/notifications')
        ->assertJsonPath('unread_count', 0);
});

test('mention notifications deep link to the task sheet', function () {
    ['owner' => $owner, 'member' => $member, 'project' => $project] = collaborationWorkspace();
    $task = collaborationTask($project, $owner);

    $this->actingAs($owner)->post(route('tasks.comments.store', $task), [
        'body' => '@'.$member->name.' take a look',
        'mentioned_user_ids' => [$member->id],
    ]);

    $payload = $member->notifications()->sole()->data;

    expect($payload['url'])->toBe('/tasks?task='.$task->id)
        ->and($payload['actor_name'])->toBe($owner->name);
});
