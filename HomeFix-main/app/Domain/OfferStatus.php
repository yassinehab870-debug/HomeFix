<?php

declare(strict_types=1);

namespace App\Domain;

final class OfferStatus
{
    public const PENDING = 'pending';
    public const ACCEPTED = 'accepted';
    public const REJECTED = 'rejected';
    public const WITHDRAWN = 'withdrawn';

    public const ALL = [self::PENDING, self::ACCEPTED, self::REJECTED, self::WITHDRAWN];

    private function __construct()
    {
    }
}
