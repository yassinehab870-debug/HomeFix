<?php

declare(strict_types=1);

namespace App\Sorting;

use App\Models\Offer;

/** Cheapest first. */
final class PriceSortStrategy implements OfferSortStrategy
{
    public function key(): string
    {
        return 'price';
    }

    public function label(): string
    {
        return 'Lowest price';
    }

    public function compare(Offer $a, Offer $b): int
    {
        return $a->price() <=> $b->price();
    }
}
