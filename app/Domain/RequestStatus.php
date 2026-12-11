<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Service request lifecycle (D7: constant class, PHP 8.0 has no enums).
 *
 *   pending (Open) → accepted (Assigned) → in_progress → completed
 *   pending | accepted → cancelled        pending → expired
 */
final class RequestStatus
{
    public const PENDING = 'pending';
    public const ACCEPTED = 'accepted';
    public const IN_PROGRESS = 'in_progress';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';

    public const ALL = [
        self::PENDING,
        self::ACCEPTED,
        self::IN_PROGRESS,
        self::COMPLETED,
        self::CANCELLED,
        self::EXPIRED,
    ];

    /** @var array<string, string[]> allowed next states */
    private const TRANSITIONS = [
        self::PENDING     => [self::ACCEPTED, self::CANCELLED, self::EXPIRED],
        self::ACCEPTED    => [self::IN_PROGRESS, self::CANCELLED],
        self::IN_PROGRESS => [self::COMPLETED],
        self::COMPLETED   => [],
        self::CANCELLED   => [],
        self::EXPIRED     => [],
    ];

    private function __construct()
    {
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** FR-2.1: a request can be edited only while it is still open for offers. */
    public static function isEditable(string $status): bool
    {
        return $status === self::PENDING;
    }

    /** FR-2.5: the customer can cancel before work starts. */
    public static function isCancellable(string $status): bool
    {
        return self::canTransition($status, self::CANCELLED);
    }

    /**
     * FR-4.5 (D19): an administrator may also stop a job that is already in progress
     * when it breaks platform policy. Finished requests stay as they are.
     */
    public static function isAdminCancellable(string $status): bool
    {
        return in_array($status, [self::PENDING, self::ACCEPTED, self::IN_PROGRESS], true);
    }

    public static function isAssigned(string $status): bool
    {
        return in_array($status, [self::ACCEPTED, self::IN_PROGRESS, self::COMPLETED], true);
    }
}
