<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Support\Push\InvalidPushTokenException;
use App\Support\Push\PushGateway;
use App\Support\Push\SendsPushNotifications;
use Illuminate\Notifications\Notification;

/**
 * Fans a notification out to every device the user registered.
 *
 * A token the provider reports as unregistered is deleted so future sends
 * stop paying for a dead device.
 */
class PushChannel
{
    public function __construct(private PushGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof SendsPushNotifications) {
            return;
        }

        $message = $notification->toPush($notifiable);

        if ($message === null) {
            return;
        }

        foreach ($notifiable->deviceTokens()->get() as $deviceToken) {
            try {
                $this->gateway->send($deviceToken->token, $deviceToken->platform, $message);
            } catch (InvalidPushTokenException) {
                $deviceToken->delete();
            }
        }
    }
}
