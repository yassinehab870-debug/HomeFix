<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\RequestAttachment;
use App\Models\ServiceRequest;

interface ServiceRequestRepositoryInterface
{
    /** With category, assigned technician, offer count, review id and attachments. */
    public function findById(int $id): ?ServiceRequest;

    /** @return ServiceRequest[] newest first */
    public function forCustomer(int $customerId): array;

    public function create(ServiceRequest $request): ServiceRequest;

    /**
     * Update the editable fields; only succeeds while the request is still pending.
     *
     * @param array<string, mixed> $fields column => value
     */
    public function updateDetails(int $id, array $fields): bool;

    /**
     * Cancel if the status is one of $fromStatuses (default: pending or accepted), rejecting any
     * pending offers, in one transaction. Returns false when the status no longer allows it.
     *
     * @param string[]|null $fromStatuses
     */
    public function cancel(int $id, int $cancelledBy, ?string $reason, ?array $fromStatuses = null): bool;

    /**
     * FR-4.5 admin overview, newest first: customer contact, assigned technician, offer count.
     *
     * @return ServiceRequest[]
     */
    public function allForAdmin(?string $status = null, int $limit = 200): array;

    /**
     * FR-3.1 feed: pending requests in the technician's category, optionally filtered by area
     * (district / address contains the text), with the technician's own offer joined in.
     * Customer contact details are not selected.
     *
     * @return ServiceRequest[] emergencies first, then newest
     */
    public function openForTechnician(int $categoryId, int $technicianId, ?string $area = null): array;

    /** Read-only list of pending requests in every other category. @return ServiceRequest[] */
    public function openOutsideCategory(int $categoryId): array;

    /**
     * Requests assigned to the technician in the given statuses, with customer contact,
     * agreed offer and (for completed jobs) the review.
     *
     * @param string[] $statuses
     * @return ServiceRequest[]
     */
    public function jobsForTechnician(int $technicianId, array $statuses): array;

    /** FR-3.3 accepted → in_progress, only by the assigned technician. */
    public function startJob(int $id, int $technicianId): bool;

    /** FR-3.3 in_progress → completed (sets completed_at, bumps completed_jobs) in one transaction. */
    public function completeJob(int $id, int $technicianId): bool;

    /** @return RequestAttachment[] */
    public function attachments(int $requestId): array;

    public function addAttachment(RequestAttachment $attachment): RequestAttachment;

    /** Removes the row and returns it, or null if it does not belong to the request. */
    public function removeAttachment(int $attachmentId, int $requestId): ?RequestAttachment;
}
