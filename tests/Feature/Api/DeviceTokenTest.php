<?php

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a device registers a push token against its sanctum token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('pixel-9');

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/device-tokens', [
            'token' => str_repeat('a', 64),
            'platform' => 'android',
        ])
        ->assertCreated()
        ->assertJsonPath('data.platform', 'android');

    $device = DeviceToken::sole();

    expect($device->user_id)->toBe($user->id)
        ->and($device->personal_access_token_id)->toBe($token->accessToken->id)
        ->and($device->last_seen_at)->not->toBeNull();
});

test('re-registering a token moves it to the current device session', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/device-tokens', ['token' => 'shared-token', 'platform' => 'ios'])
        ->assertCreated();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/device-tokens', ['token' => 'shared-token', 'platform' => 'web'])
        ->assertCreated();

    expect(DeviceToken::count())->toBe(1)
        ->and(DeviceToken::sole()->platform)->toBe('web');
});

test('registration rejects unsupported platforms and oversized tokens', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/device-tokens', ['token' => 'abc', 'platform' => 'symbian'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('platform');

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/device-tokens', ['token' => str_repeat('a', 513), 'platform' => 'ios'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('token');
});

test('a device token can only be removed by its owner', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    $device = DeviceToken::create([
        'user_id' => $owner->id,
        'platform' => 'ios',
        'token' => 'owner-device',
    ]);

    $this->actingAs($stranger, 'sanctum')
        ->deleteJson('/api/v1/device-tokens/'.$device->token)
        ->assertNotFound();

    expect(DeviceToken::count())->toBe(1);

    $this->actingAs($owner, 'sanctum')
        ->deleteJson('/api/v1/device-tokens/'.$device->token)
        ->assertNoContent();

    expect(DeviceToken::count())->toBe(0);
});

test('logging out revokes the devices registered with that token', function () {
    $user = User::factory()->create();
    $phone = $user->createToken('pixel-9');
    $tablet = $user->createToken('tab-s9');

    DeviceToken::create([
        'user_id' => $user->id,
        'personal_access_token_id' => $phone->accessToken->id,
        'platform' => 'android',
        'token' => 'phone-device',
    ]);

    DeviceToken::create([
        'user_id' => $user->id,
        'personal_access_token_id' => $tablet->accessToken->id,
        'platform' => 'android',
        'token' => 'tablet-device',
    ]);

    $this->withToken($phone->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    expect(DeviceToken::count())->toBe(1)
        ->and(DeviceToken::sole()->token)->toBe('tablet-device')
        ->and($phone->accessToken->fresh())->toBeNull();
});
