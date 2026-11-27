<?php

namespace App\Support\Push;

/**
 * Delivers one push message to one device.
 *
 * Bind a concrete provider (APNs, FCM, Web Push) to this interface; the
 * notification channel stays provider-agnostic.
 */
interface PushGateway
{
    /**
     * @throws InvalidPushTokenException when the provider reports the device
     *                                   is no longer registered
     */
    public function send(string $token, string $platform, PushMessage $message): void;
}
