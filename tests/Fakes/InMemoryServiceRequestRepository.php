<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\RequestStatus;
use App\Models\RequestAttachment;
use App\Models\ServiceRequest;
use App\Repositories\ServiceRequestRepository;
use App\Repositories\ServiceRequestRepositoryInterface;

/** Stores rows as arrays so status changes made by the offer fake are visible here. */
final class InMemoryServiceRequestRepository implements ServiceRequestRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];
    /** @var array<int, RequestAttachment> */
    public array $attachments = [];
    private int $nextAttachment = 1;

    public function __construct(private ?InMemoryOfferRepository $offers = null)
    {
    }

    public function findById(int $id): ?ServiceRequest
    {
        if (!isset($this->rows[$id])) {
            return null;
        }
        $request = ServiceRequest::fromRow($this->rows[$id] + ['category_name' => 'Plumbing']);
        $request->setAttachments($this->attachments($id));
        return $request;
    }

    public function forCustomer(int $customerId): array
    {
        $mine = array_filter($this->rows, static fn (array $r): bool => $r['customer_id'] === $customerId);
        return array_values(array_map(fn (array $r) => $this->findById((int) $r['id']), array_reverse($mine, true)));
    }

    public function create(ServiceRequest $request): ServiceRequest
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = ['id' => $id] + $request->toArray();
        return $this->findById($id);
    }

    public function updateDetails(int $id, array $fields): bool
    {
        if (($this->rows[$id]['status'] ?? null) !== RequestStatus::PENDING) {
            return false;
        }
        $this->rows[$id] = array_intersect_key($fields, array_flip(ServiceRequestRepository::EDITABLE)) + $this->rows[$id];
        return true;
    }

    public function cancel(int $id, int $cancelledBy, ?string $reason): bool
    {
        if (!in_array($this->rows[$id]['status'] ?? null, [RequestStatus::PENDING, RequestStatus::ACCEPTED], true)) {
            return false;
        }
        $this->rows[$id]['status'] = RequestStatus::CANCELLED;
        $this->rows[$id]['cancel_reason'] = $reason;
        $this->offers?->rejectPending($id);
        return true;
    }

    public function attachments(int $requestId): array
    {
        return array_values(array_filter($this->attachments, static fn (RequestAttachment $a): bool => $a->requestId() === $requestId));
    }

    public function addAttachment(RequestAttachment $attachment): RequestAttachment
    {
        $id = $this->nextAttachment++;
        $this->attachments[$id] = new RequestAttachment($id, $attachment->requestId(), $attachment->filePath(), $attachment->originalName(), $attachment->mime(), $attachment->sizeBytes());
        return $this->attachments[$id];
    }

    public function removeAttachment(int $attachmentId, int $requestId): ?RequestAttachment
    {
        $attachment = $this->attachments[$attachmentId] ?? null;
        if ($attachment === null || $attachment->requestId() !== $requestId) {
            return null;
        }
        unset($this->attachments[$attachmentId]);
        return $attachment;
    }

    /** Test helper: put a request straight into a given state. */
    public function seed(int $customerId, string $status = RequestStatus::PENDING, ?int $technicianId = null): int
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = [
            'id' => $id, 'customer_id' => $customerId, 'category_id' => 1, 'title' => "Request {$id}",
            'description' => 'A description that is long enough.', 'urgency' => 'Flexible', 'status' => $status,
            'assigned_technician_id' => $technicianId, 'created_at' => '2026-12-01 10:00:00',
        ];
        $this->offers?->linkRequests($this);
        return $id;
    }

    public function setStatus(int $id, string $status, ?int $technicianId = null, ?int $offerId = null, ?float $price = null): void
    {
        $this->rows[$id]['status'] = $status;
        $this->rows[$id]['assigned_technician_id'] = $technicianId ?? ($this->rows[$id]['assigned_technician_id'] ?? null);
        $this->rows[$id]['accepted_offer_id'] = $offerId;
        $this->rows[$id]['final_price'] = $price;
    }
}
