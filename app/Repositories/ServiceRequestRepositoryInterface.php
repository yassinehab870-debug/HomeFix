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
     * Cancel if still pending or accepted, rejecting any pending offers, in one transaction.
     * Returns false when the status no longer allows it.
     */
    public function cancel(int $id, int $cancelledBy, ?string $reason): bool;

    /** @return RequestAttachment[] */
    public function attachments(int $requestId): array;

    public function addAttachment(RequestAttachment $attachment): RequestAttachment;

    /** Removes the row and returns it, or null if it does not belong to the request. */
    public function removeAttachment(int $attachmentId, int $requestId): ?RequestAttachment;
}
