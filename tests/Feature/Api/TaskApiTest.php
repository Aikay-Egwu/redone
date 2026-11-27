<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a new device can register and receive a token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Mobile User',
        'email' => 'mobile@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'pixel-9',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.email', 'mobile@example.com')
        ->assertJsonStructure(['user', 'token']);

    expect(User::where('email', 'mobile@example.com')->exists())->toBeTrue();
});

test('a registered user can log in and read their own profile', function () {
    $user = User::factory()->create(['email' => 'login@example.com']);

    $token = $this->postJson('/api/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'password',
        'device_name' => 'pixel-9',
    ])->assertOk()->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

test('invalid credentials are rejected', function () {
    User::factory()->create(['email' => 'login@example.com']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'not-the-password',
        'device_name' => 'pixel-9',
    ])->assertUnprocessable();
});

test('a task can be created and listed through the api', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/tasks', ['title' => 'Ship the API', 'priority' => 'urgent'])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Ship the API');

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/tasks')
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Ship the API');
});

test('the api only lists tasks the user may see', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Task::factory()->personal()->create(['created_by' => $other->id, 'title' => 'Not mine']);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/tasks')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('the api hides completed tasks unless that status is requested', function () {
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

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/tasks')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $active->id);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/tasks?status=done')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $finished->id);
});

test('logging out revokes the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('pixel-9')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

test('guests cannot reach the task api', function () {
    $this->getJson('/api/v1/tasks')->assertUnauthorized();
});
