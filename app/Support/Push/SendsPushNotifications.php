<?php

namespace App\Support\Push;

/**
 * Notifications that can also be delivered as a native push message.
 */
interface SendsPushNotifications
{
    public function toPush(object $notifiable): ?PushMessage;
}
