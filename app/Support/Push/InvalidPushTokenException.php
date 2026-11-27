<?php

namespace App\Support\Push;

use RuntimeException;

/**
 * The provider rejected a token because the app was uninstalled or the
 * registration expired; the stored device token should be pruned.
 */
class InvalidPushTokenException extends RuntimeException
{
    public static function forToken(string $platform): self
    {
        return new self("The {$platform} push token is no longer registered.");
    }
}
