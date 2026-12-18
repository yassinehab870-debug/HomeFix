<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Repositories\LoginAttemptRepositoryInterface;

final class InMemoryLoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    /** @var array<int, array{email: string, ip: string, at: int}> */
    public array $attempts = [];

    public function failuresSince(string $email, string $ip, int $since): array
    {
        $times = [];
        foreach ($this->attempts as $a) {
            if ($a['email'] === $email && $a['ip'] === $ip && $a['at'] >= $since) {
                $times[] = $a['at'];
            }
        }
        return ['count' => count($times), 'last' => $times === [] ? null : max($times)];
    }

    public function record(string $email, string $ip, int $at): void
    {
        $this->attempts[] = ['email' => $email, 'ip' => $ip, 'at' => $at];
    }

    public function clear(string $email, string $ip): void
    {
        $this->attempts = array_values(array_filter(
            $this->attempts,
            static fn (array $a): bool => !($a['email'] === $email && $a['ip'] === $ip)
        ));
    }
}
