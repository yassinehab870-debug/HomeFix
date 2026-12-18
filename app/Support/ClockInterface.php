<?php

declare(strict_types=1);

namespace App\Support;

/** Source of the current time, so time-based rules (login lockout) can be unit-tested. */
interface ClockInterface
{
    /** Current unix timestamp. */
    public function now(): int;
}
