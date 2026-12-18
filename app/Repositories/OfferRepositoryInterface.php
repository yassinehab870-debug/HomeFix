<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Offer;

interface OfferRepositoryInterface
{
    /** Non-withdrawn offers on a request, with the technician's public stats. @return Offer[] */
    public function forRequest(int $requestId): array;

    public function findById(int $id): ?Offer;

    /** The technician's offers with request title, status and budget, newest first. @return Offer[] */
    public function forTechnician(int $technicianId): array;

    /** The technician's offer on a request in any status (one row per pair). */
    public function findForTechnician(int $requestId, int $technicianId): ?Offer;

    /** Insert, or re-open the technician's withdrawn offer on the same request with new terms. */
    public function submit(Offer $offer): Offer;

    /** Change terms of a pending offer on a pending request. */
    public function updateTerms(
        int $id,
        int $technicianId,
        float $price,
        string $eta,
        bool $includesMaterials,
        ?string $note
    ): bool;

    /** Pending offer on a pending request → withdrawn. */
    public function withdraw(int $id, int $technicianId): bool;

    /**
     * FR-2.3 accept, in one transaction with the request row locked:
     * request → accepted, technician assigned, final_price = offer price,
     * this offer → accepted, other pending offers → rejected.
     * Returns null (and changes nothing) unless the request is still pending, the offer is pending
     * and belongs to it, and the technician is active and verified.
     *
     * @return array{technician_id: int, price: float, rejected_technicians: int[]}|null
     */
    public function accept(int $requestId, int $offerId): ?array;
}
