<?php

declare(strict_types=1);

namespace App\Sorting;

use App\Models\Offer;

/** Strategy context: picks a strategy by key (default: price) and sorts with it. Stable on ties. */
final class OfferSorter
{
    /** @var array<string, OfferSortStrategy> */
    private array $strategies = [];

    public function __construct(OfferSortStrategy ...$strategies)
    {
        if ($strategies === []) {
            $strategies = [new PriceSortStrategy(), new RatingSortStrategy(), new EtaSortStrategy()];
        }
        foreach ($strategies as $strategy) {
            $this->strategies[$strategy->key()] = $strategy;
        }
    }

    public function strategy(?string $key): OfferSortStrategy
    {
        return $this->strategies[(string) $key] ?? reset($this->strategies);
    }

    /** @return array<string, string> key => label, for the dropdown */
    public function options(): array
    {
        return array_map(static fn (OfferSortStrategy $s): string => $s->label(), $this->strategies);
    }

    /**
     * @param Offer[] $offers
     * @return Offer[]
     */
    public function sort(array $offers, ?string $key): array
    {
        $strategy = $this->strategy($key);
        $indexed = array_values($offers);
        $order = array_keys($indexed);
        usort($order, static fn (int $i, int $j): int => $strategy->compare($indexed[$i], $indexed[$j]) ?: $i <=> $j);
        return array_map(static fn (int $i): Offer => $indexed[$i], $order);
    }
}
