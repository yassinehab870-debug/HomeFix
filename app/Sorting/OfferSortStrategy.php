<?php

declare(strict_types=1);

namespace App\Sorting;

use App\Models\Offer;

/** Strategy pattern: one interchangeable ordering of a request's offers (FR-2.3). */
interface OfferSortStrategy
{
    /** Value of the ?sort= query parameter. */
    public function key(): string;

    /** Label in the sort dropdown. */
    public function label(): string;

    /** Negative when $a comes first. */
    public function compare(Offer $a, Offer $b): int;
}
