<?php

declare(strict_types=1);

namespace App\Repositories;

final class LoginAttemptRepository extends Repository implements LoginAttemptRepositoryInterface
{
    public function failuresSince(string $email, string $ip, int $since): array
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS n, UNIX_TIMESTAMP(MAX(attempted_at)) AS last
             FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at >= FROM_UNIXTIME(?)',
            [$email, $ip, $since]
        );

        return [
            'count' => (int) ($row['n'] ?? 0),
            'last'  => isset($row['last']) ? (int) $row['last'] : null,
        ];
    }

    public function record(string $email, string $ip, int $at): void
    {
        $this->execute(
            'INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, FROM_UNIXTIME(?))',
            [$email, $ip, $at]
        );
    }

    public function clear(string $email, string $ip): void
    {
        $this->execute('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ip]);
    }
}
