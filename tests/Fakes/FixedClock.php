<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Support\ClockInterface;

final class FixedClock implements ClockInterface
{
    public function __construct(public int $time = 1_800_000_000)
    {
    }

    public function now(): int
    {
        return $this->time;
    }

    public function advance(int $seconds): void
    {
        $this->time += $seconds;
    }
}
