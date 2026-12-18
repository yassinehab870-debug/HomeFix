<?php

declare(strict_types=1);

namespace App\Sorting;

use App\Models\Offer;

/** Best rated first; unrated ("New") technicians last, then more completed jobs first. */
final class RatingSortStrategy implements OfferSortStrategy
{
    public function key(): string
    {
        return 'rating';
    }

    public function label(): string
    {
        return 'Highest rating';
    }

    public function compare(Offer $a, Offer $b): int
    {
        $ra = $a->ratingAvg() ?? -1.0;
        $rb = $b->ratingAvg() ?? -1.0;
        return [$rb, $b->completedJobs()] <=> [$ra, $a->completedJobs()];
    }
}
