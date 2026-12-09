<?php

declare(strict_types=1);

namespace Tests\Unit\Sorting;

use App\Models\Offer;
use App\Sorting\EtaSortStrategy;
use App\Sorting\OfferSorter;
use PHPUnit\Framework\TestCase;

final class OfferSorterTest extends TestCase
{
    /** @return Offer[] */
    private function offers(): array
    {
        return [
            new Offer(1, 1, 11, 450, '2 days', false, null, 'pending', null, ['technician_name' => 'A', 'rating_avg' => 4.0, 'completed_jobs' => 3]),
            new Offer(2, 1, 12, 300, 'Same day', false, null, 'pending', null, ['technician_name' => 'B', 'rating_avg' => null, 'completed_jobs' => 0]),
            new Offer(3, 1, 13, 300, 'Within 2 hours', false, null, 'pending', null, ['technician_name' => 'C', 'rating_avg' => 4.8, 'completed_jobs' => 1]),
            new Offer(4, 1, 14, 600, 'whenever suits', false, null, 'pending', null, ['technician_name' => 'D', 'rating_avg' => 4.0, 'completed_jobs' => 9]),
        ];
    }

    /** @param Offer[] $offers @return int[] */
    private function ids(array $offers): array
    {
        return array_map(static fn (Offer $o): int => (int) $o->id(), $offers);
    }

    public function testPriceIsTheDefaultAndKeepsOriginalOrderOnTies(): void
    {
        $sorter = new OfferSorter();
        self::assertSame([2, 3, 1, 4], $this->ids($sorter->sort($this->offers(), null)));
        self::assertSame([2, 3, 1, 4], $this->ids($sorter->sort($this->offers(), 'unknown')));
        self::assertSame('price', $sorter->strategy('unknown')->key());
    }

    public function testRatingPutsNewTechniciansLastAndBreaksTiesByJobs(): void
    {
        self::assertSame([3, 4, 1, 2], $this->ids((new OfferSorter())->sort($this->offers(), 'rating')));
    }

    public function testEtaSortsByParsedHoursWithUnreadableLast(): void
    {
        self::assertSame([3, 2, 1, 4], $this->ids((new OfferSorter())->sort($this->offers(), 'eta')));
    }

    /** @dataProvider etaExamples */
    public function testEtaParsing(string $text, float $hours): void
    {
        self::assertSame($hours, EtaSortStrategy::hours($text));
    }

    /** @return array<string, array{string, float}> */
    public static function etaExamples(): array
    {
        return [
            'minutes'      => ['Within 30 minutes', 0.5],
            'hours'        => ['Today within 2 hours', 2.0],
            'range'        => ['1-2 hours on site', 1.0],
            'days'         => ['2 days', 48.0],
            'an hour'      => ['in an hour', 1.0],
            'same day'     => ['Same day', 8.0],
            'tomorrow'     => ['Tomorrow morning', 24.0],
            'unreadable'   => ['when possible', INF],
        ];
    }

    public function testOptionsListEveryStrategy(): void
    {
        self::assertSame(['price' => 'Lowest price', 'rating' => 'Highest rating', 'eta' => 'Soonest arrival'], (new OfferSorter())->options());
    }
}
