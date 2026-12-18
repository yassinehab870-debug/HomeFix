<?php

declare(strict_types=1);

namespace App\Events;

/** One in-app notification an event wants delivered (FR-5.1). */
final class UserNotice
{
    public function __construct(
        public int $userId,
        public string $message,
        public ?string $link = null
    ) {
    }
}
