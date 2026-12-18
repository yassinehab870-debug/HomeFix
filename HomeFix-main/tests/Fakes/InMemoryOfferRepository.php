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
        return isset($this->rows[$id]) ? $this->hydrate($this->rows[$id]) : null;
    }

    public function forTechnician(int $technicianId): array
    {
        $rows = array_filter($this->rows, static fn (array $r): bool => $r['technician_id'] === $technicianId);
        return array_values(array_map(fn (array $r) => $this->hydrate($r), $rows));
    }

    public function findForTechnician(int $requestId, int $technicianId): ?Offer
    {
        foreach ($this->rows as $row) {
            if ($row['request_id'] === $requestId && $row['technician_id'] === $technicianId) {
                return $this->hydrate($row);
            }
        }
        return null;
    }

    public function submit(Offer $offer): Offer
    {
        $existing = $this->findForTechnician($offer->requestId(), $offer->technicianId());
        $id = $existing?->id() ?? count($this->rows) + 1;
        $this->rows[$id] = [
            'id' => $id, 'request_id' => $offer->requestId(), 'technician_id' => $offer->technicianId(),
            'price_egp' => $offer->price(), 'eta_or_duration' => $offer->eta(), 'includes_materials' => $offer->includesMaterials(),
            'note' => $offer->note(), 'status' => OfferStatus::PENDING, 'technician_status' => 'active', 'is_verified' => 1,
            'technician_name' => 'Tech ' . $offer->technicianId(), 'rating_avg' => null, 'completed_jobs' => 0,
        ];
        return $this->hydrate($this->rows[$id]);
    }

    public function updateTerms(int $id, int $technicianId, float $price, string $eta, bool $includesMaterials, ?string $note): bool
    {
        if (!$this->editable($id, $technicianId)) {
            return false;
        }
        $this->rows[$id] = ['price_egp' => $price, 'eta_or_duration' => $eta, 'includes_materials' => $includesMaterials, 'note' => $note] + $this->rows[$id];
        return true;
    }

    public function withdraw(int $id, int $technicianId): bool
    {
        if (!$this->editable($id, $technicianId)) {
            return false;
        }
        $this->rows[$id]['status'] = OfferStatus::WITHDRAWN;
        return true;
    }

    private function editable(int $id, int $technicianId): bool
    {
        $row = $this->rows[$id] ?? null;
        return $row !== null && $row['technician_id'] === $technicianId && $row['status'] === OfferStatus::PENDING
            && ($this->requests?->rows[$row['request_id']]['status'] ?? RequestStatus::PENDING) === RequestStatus::PENDING;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Offer
    {
        $request = $this->requests?->rows[$row['request_id']] ?? [];
        return Offer::fromRow($row + [
            'request_title' => $request['title'] ?? null,
            'request_status' => $request['status'] ?? null,
            'request_budget' => $request['budget_egp'] ?? null,
        ]);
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
