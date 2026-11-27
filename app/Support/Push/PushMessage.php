<?php

namespace App\Support\Push;

/**
 * The payload handed to a native push provider.
 */
final readonly class PushMessage
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $title,
        public string $body,
        public array $data = [],
    ) {}
}
