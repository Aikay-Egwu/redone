<?php

use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Build an organisation with one owner/admin and one plain member.
 *
 * @return array{owner: User, admin: User, member: User, organisation: Organisation}
 */
function organisationWithRoles(): array
{
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $member = User::factory()->create();

    $organisation = Organisation::factory()->create(['owner_id' => $owner->id]);
    $organisation->members()->attach($owner->id, ['role' => 'owner']);
    $organisation->members()->attach($admin->id, ['role' => 'admin']);
    $organisation->members()->attach($member->id, ['role' => 'member']);

    return compact('owner', 'admin', 'member', 'organisation');
}

test('an organisation admin can invite a new member', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationWithRoles();

    $this->actingAs($admin)
        ->post(route('invitations.store'), [
            'invitable_type' => 'organisation',
            'invitable_id' => $organisation->id,
            'email' => 'New.Hire@Example.com',
            'role' => 'member',
        ])
        ->assertRedirect();

    $invitation = Invitation::sole();

    expect($invitation->email)->toBe('new.hire@example.com')
        ->and($invitation->role)->toBe('member')
        ->and($invitation->accepted_at)->toBeNull()
        ->and($invitation->expires_at->isFuture())->toBeTrue();
});

test('a plain member cannot invite other users', function () {
    ['member' => $member, 'organisation' => $organisation] = organisationWithRoles();

    $this->actingAs($member)
        ->post(route('invitations.store'), [
            'invitable_type' => 'organisation',
            'invitable_id' => $organisation->id,
            'email' => 'sneaky@example.com',
            'role' => 'admin',
        ])
        ->assertForbidden();

    expect(Invitation::count())->toBe(0);
});

test('inviting the same address twice refreshes the pending invitation', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationWithRoles();

    $payload = [
        'invitable_type' => 'organisation',
        'invitable_id' => $organisation->id,
        'email' => 'repeat@example.com',
        'role' => 'member',
    ];

    $this->actingAs($admin)->post(route('invitations.store'), $payload);
    $firstToken = Invitation::sole()->token;

    $this->actingAs($admin)->post(route('invitations.store'), $payload);

    expect(Invitation::count())->toBe(1)
        ->and(Invitation::sole()->token)->not->toBe($firstToken);
});

test('accepting an organisation invitation makes the user a member', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationWithRoles();

    $invitee = User::factory()->create();

    $this->actingAs($admin)->post(route('invitations.store'), [
        'invitable_type' => 'organisation',
        'invitable_id' => $organisation->id,
        'email' => $invitee->email,
        'role' => 'member',
    ]);

    $invitation = Invitation::sole();

    $this->actingAs($invitee)
        ->get(route('invitations.accept', $invitation->token))
        ->assertRedirect(route('tasks.index'));

    expect($organisation->members()->whereKey($invitee->id)->exists())->toBeTrue()
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('a team invitation also grants organisation membership', function () {
    ['owner' => $owner, 'organisation' => $organisation] = organisationWithRoles();

    $project = Project::factory()->create([
        'organisation_id' => $organisation->id,
        'created_by' => $owner->id,
    ]);
    $team = Team::factory()->create(['project_id' => $project->id]);

    $invitee = User::factory()->create();

    $this->actingAs($owner)->post(route('invitations.store'), [
        'invitable_type' => 'team',
        'invitable_id' => $team->id,
        'email' => $invitee->email,
        'role' => 'lead',
    ]);

    $this->actingAs($invitee)
        ->get(route('invitations.accept', Invitation::sole()->token))
        ->assertRedirect(route('tasks.index'));

    expect($team->members()->whereKey($invitee->id)->exists())->toBeTrue()
        ->and($organisation->members()->whereKey($invitee->id)->exists())->toBeTrue();
});

test('an expired invitation is rejected with a validation error', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationWithRoles();

    $invitee = User::factory()->create();

    $this->actingAs($admin)->post(route('invitations.store'), [
        'invitable_type' => 'organisation',
        'invitable_id' => $organisation->id,
        'email' => $invitee->email,
        'role' => 'member',
    ]);

    $invitation = Invitation::sole();
    $invitation->update(['expires_at' => now()->subDay()]);

    $this->actingAs($invitee)
        ->from(route('tasks.index'))
        ->get(route('invitations.accept', $invitation->token))
        ->assertRedirect(route('tasks.index'))
        ->assertSessionHasErrors('invitation');

    expect($organisation->members()->whereKey($invitee->id)->exists())->toBeFalse();
});
