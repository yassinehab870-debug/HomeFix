<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\Offer;
use App\Repositories\OfferRepositoryInterface;

final class InMemoryOfferRepository implements OfferRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];
    private ?InMemoryServiceRequestRepository $requests = null;

    public function linkRequests(InMemoryServiceRequestRepository $requests): void
    {
        $this->requests = $requests;
    }

    /** @param array<string, mixed> $technician is_verified, technician_status, rating_avg, completed_jobs */
    public function add(int $requestId, int $technicianId, float $price, string $eta = '1 hour', array $technician = []): int
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = $technician + [
            'id' => $id, 'request_id' => $requestId, 'technician_id' => $technicianId, 'price_egp' => $price,
            'eta_or_duration' => $eta, 'status' => OfferStatus::PENDING, 'technician_name' => "Tech {$technicianId}",
            'technician_status' => 'active', 'is_verified' => 1, 'rating_avg' => null, 'completed_jobs' => 0,
        ];
        return $id;
    }

    public function forRequest(int $requestId): array
    {
        $rows = array_filter($this->rows, static fn (array $r): bool => $r['request_id'] === $requestId && $r['status'] !== OfferStatus::WITHDRAWN);
        return array_values(array_map([Offer::class, 'fromRow'], $rows));
    }

    public function findById(int $id): ?Offer
    {
        return isset($this->rows[$id]) ? Offer::fromRow($this->rows[$id]) : null;
    }

    public function accept(int $requestId, int $offerId): ?array
    {
        $request = $this->requests?->rows[$requestId] ?? null;
        $offer = $this->rows[$offerId] ?? null;
        if ($request === null || $request['status'] !== RequestStatus::PENDING || $offer === null
            || $offer['request_id'] !== $requestId || $offer['status'] !== OfferStatus::PENDING
            || $offer['technician_status'] !== 'active' || !$offer['is_verified']) {
            return null;
        }
        $rejected = [];
        foreach ($this->rows as $id => $row) {
            if ($row['request_id'] === $requestId && $id !== $offerId && $row['status'] === OfferStatus::PENDING) {
                $this->rows[$id]['status'] = OfferStatus::REJECTED;
                $rejected[] = (int) $row['technician_id'];
            }
        }
        $this->rows[$offerId]['status'] = OfferStatus::ACCEPTED;
        $this->requests->setStatus($requestId, RequestStatus::ACCEPTED, (int) $offer['technician_id'], $offerId, (float) $offer['price_egp']);
        return ['technician_id' => (int) $offer['technician_id'], 'price' => (float) $offer['price_egp'], 'rejected_technicians' => $rejected];
    }

    public function rejectPending(int $requestId): void
    {
        foreach ($this->rows as $id => $row) {
            if ($row['request_id'] === $requestId && $row['status'] === OfferStatus::PENDING) {
                $this->rows[$id]['status'] = OfferStatus::REJECTED;
            }
        }
    }
}
