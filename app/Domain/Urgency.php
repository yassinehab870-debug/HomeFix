<?php

declare(strict_types=1);

namespace App\Domain;

final class Urgency
{
    public const EMERGENCY = 'Emergency';
    public const TODAY = 'Today';
    public const WITHIN_3_DAYS = 'Within 3 days';
    public const FLEXIBLE = 'Flexible';

    /** Display order on the request form (Phase 1 order). */
    public const ALL = [self::FLEXIBLE, self::WITHIN_3_DAYS, self::TODAY, self::EMERGENCY];

    private function __construct()
    {
    }
}
