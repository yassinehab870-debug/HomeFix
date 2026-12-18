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

    public function cancel(int $id, int $cancelledBy, ?string $reason, ?array $fromStatuses = null): bool
    {
        if (!in_array($this->rows[$id]['status'] ?? null, $fromStatuses ?? [RequestStatus::PENDING, RequestStatus::ACCEPTED], true)) {
            return false;
        }
        $this->rows[$id]['status'] = RequestStatus::CANCELLED;
        $this->rows[$id]['cancel_reason'] = $reason;
        $this->rows[$id]['cancelled_by'] = $cancelledBy;
        $this->offers?->rejectPending($id);
        return true;
    }

    public function allForAdmin(?string $status = null, int $limit = 200): array
    {
        $rows = array_filter($this->rows, static fn (array $r): bool => $status === null || $r['status'] === $status);
        return array_slice(array_values(array_map([ServiceRequest::class, 'fromRow'], array_reverse($rows, true))), 0, $limit);
    }

    public function openForTechnician(int $categoryId, int $technicianId, ?string $area = null): array
    {
        $rows = array_filter($this->rows, static fn (array $r): bool => $r['status'] === RequestStatus::PENDING
            && $r['category_id'] === $categoryId
            && ($area === null || $area === '' || stripos((string) ($r['district'] ?? ''), $area) !== false));
        $out = [];
        foreach ($rows as $row) {
            $mine = $this->offers?->findForTechnician((int) $row['id'], $technicianId);
            $out[] = ServiceRequest::fromRow($row + [
                'my_offer_id' => $mine?->id(), 'my_offer_status' => $mine?->status(), 'my_offer_price' => $mine?->price(),
            ]);
        }
        return $out;
    }

    public function openOutsideCategory(int $categoryId): array
    {
        $rows = array_filter($this->rows, static fn (array $r): bool => $r['status'] === RequestStatus::PENDING && $r['category_id'] !== $categoryId);
        return array_values(array_map([ServiceRequest::class, 'fromRow'], $rows));
    }

    public function jobsForTechnician(int $technicianId, array $statuses): array
    {
        $rows = array_filter($this->rows, static fn (array $r): bool => ($r['assigned_technician_id'] ?? null) === $technicianId
            && in_array($r['status'], $statuses, true));
        return array_values(array_map([ServiceRequest::class, 'fromRow'], $rows));
    }

    public function startJob(int $id, int $technicianId): bool
    {
        return $this->move($id, $technicianId, RequestStatus::ACCEPTED, RequestStatus::IN_PROGRESS);
    }

    public function completeJob(int $id, int $technicianId): bool
    {
        if (!$this->move($id, $technicianId, RequestStatus::IN_PROGRESS, RequestStatus::COMPLETED)) {
            return false;
        }
        $this->rows[$id]['completed_at'] = '2026-12-09 12:00:00';
        $this->completedJobs[$technicianId] = ($this->completedJobs[$technicianId] ?? 0) + 1;
        return true;
    }

    /** @var array<int, int> technician id => completed jobs counted by completeJob */
    public array $completedJobs = [];

    private function move(int $id, int $technicianId, string $from, string $to): bool
    {
        if (($this->rows[$id]['assigned_technician_id'] ?? null) !== $technicianId || ($this->rows[$id]['status'] ?? null) !== $from) {
            return false;
        }
        $this->rows[$id]['status'] = $to;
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
    public function seed(int $customerId, string $status = RequestStatus::PENDING, ?int $technicianId = null, int $categoryId = 1, ?float $budget = null, ?string $district = null): int
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = [
            'id' => $id, 'customer_id' => $customerId, 'category_id' => $categoryId, 'budget_egp' => $budget, 'district' => $district, 'title' => "Request {$id}",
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
