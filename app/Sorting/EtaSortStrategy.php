<?php

declare(strict_types=1);

namespace App\Sorting;

use App\Models\Offer;

/**
 * Soonest first. ETA is free text ("Within 2 hours", "Same day", "2 days"), so it is turned into
 * an approximate number of hours; text that cannot be read sorts last.
 */
final class EtaSortStrategy implements OfferSortStrategy
{
    private const UNIT_HOURS = ['min' => 1 / 60, 'hour' => 1, 'hr' => 1, 'day' => 24, 'week' => 168];

    public function key(): string
    {
        return 'eta';
    }

    public function label(): string
    {
        return 'Soonest arrival';
    }

    public function compare(Offer $a, Offer $b): int
    {
        return self::hours($a->eta()) <=> self::hours($b->eta());
    }

    public static function hours(string $eta): float
    {
        $text = strtolower($eta);
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:-\s*\d+(?:\.\d+)?\s*)?(min|hour|hr|day|week)/', $text, $m)) {
            return (float) $m[1] * self::UNIT_HOURS[$m[2]];
        }
        if (preg_match('/\b(an?|one)\s+(hour|day|week)\b/', $text, $m)) {
            return (float) self::UNIT_HOURS[$m[2]];
        }
        return match (true) {
            str_contains($text, 'asap'), str_contains($text, 'immediately') => 0.5,
            str_contains($text, 'today'), str_contains($text, 'same day') => 8.0,
            str_contains($text, 'tomorrow') => 24.0,
            default => INF,
        };
    }
}
