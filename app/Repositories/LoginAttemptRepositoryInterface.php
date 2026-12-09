<?php

declare(strict_types=1);

namespace App\Repositories;

interface LoginAttemptRepositoryInterface
{
    /**
     * Failed attempts for this email + IP since a unix timestamp.
     *
     * @return array{count: int, last: ?int} last = unix time of the newest failure
     */
    public function failuresSince(string $email, string $ip, int $since): array;

    public function record(string $email, string $ip, int $at): void;

    public function clear(string $email, string $ip): void;
}
