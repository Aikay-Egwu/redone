<?php

namespace App\Support\Push;

use Illuminate\Support\Facades\Log;

/**
 * Default gateway used until a real provider is configured.
 *
 * It records what would have been delivered so local and staging
 * environments exercise the full notification path without credentials.
 */
class LogPushGateway implements PushGateway
{
    public function send(string $token, string $platform, PushMessage $message): void
    {
        Log::info('push.message.sent', [
            'platform' => $platform,
            'token' => $token,
            'title' => $message->title,
            'body' => $message->body,
            'data' => $message->data,
        ]);
    }
}
