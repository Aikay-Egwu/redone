<?php

use App\Models\DeviceToken;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Notifications\TaskReminderNotification;
use App\Support\Push\InvalidPushTokenException;
use App\Support\Push\PushGateway;
use App\Support\Push\PushMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Gateway double that records deliveries and can reject one token.
 */
function pushGatewayDouble(?string $deadToken = null): PushGateway
{
    return new class($deadToken) implements PushGateway
    {
        /** @var array<int, array{token: string, platform: string, message: PushMessage}> */
        public array $sent = [];

        public function __construct(private ?string $deadToken) {}

        public function send(string $token, string $platform, PushMessage $message): void
        {
            if ($this->deadToken === $token) {
                throw InvalidPushTokenException::forToken($platform);
            }

            $this->sent[] = ['token' => $token, 'platform' => $platform, 'message' => $message];
        }
    };
}

test('the reminder notification includes the push channel', function () {
    $task = Task::factory()->personal()->create();

    expect((new TaskReminderNotification($task))->via(User::factory()->create()))->toContain('push');
});

test('the push channel delivers to every registered device', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    DeviceToken::create(['user_id' => $user->id, 'platform' => 'ios', 'token' => 'ios-token']);
    DeviceToken::create(['user_id' => $user->id, 'platform' => 'android', 'token' => 'android-token']);

    $gateway = pushGatewayDouble();

    (new PushChannel($gateway))->send($user, new TaskReminderNotification($task));

    expect($gateway->sent)->toHaveCount(2)
        ->and($gateway->sent[0]['message']->body)->toBe($task->title)
        ->and($gateway->sent[0]['message']->data)->toBe(['task_id' => $task->id]);
});

test('a token the provider no longer recognises is pruned', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    DeviceToken::create(['user_id' => $user->id, 'platform' => 'ios', 'token' => 'live-token']);
    DeviceToken::create(['user_id' => $user->id, 'platform' => 'ios', 'token' => 'dead-token']);

    $gateway = pushGatewayDouble('dead-token');

    (new PushChannel($gateway))->send($user, new TaskReminderNotification($task));

    expect($gateway->sent)->toHaveCount(1)
        ->and(DeviceToken::where('token', 'dead-token')->exists())->toBeFalse()
        ->and(DeviceToken::where('token', 'live-token')->exists())->toBeTrue();
});

test('the notification pipeline resolves the push channel from the container', function () {
    $user = User::factory()->create();
    $task = Task::factory()->personal()->create(['created_by' => $user->id]);

    DeviceToken::create(['user_id' => $user->id, 'platform' => 'ios', 'token' => 'ios-token']);

    $gateway = pushGatewayDouble();
    app()->instance(PushGateway::class, $gateway);

    $user->notifyNow(new TaskReminderNotification($task), ['push']);

    expect($gateway->sent)->toHaveCount(1)
        ->and($gateway->sent[0]['token'])->toBe('ios-token');
});
