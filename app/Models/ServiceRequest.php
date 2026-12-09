<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Domain\RequestStatus;

/**
 * A customer's repair job. Joined read-only fields (category name, assigned technician,
 * offer count, review id) are filled when the repository query selects them.
 */
final class ServiceRequest extends Model
{
    /** @var RequestAttachment[] */
    private array $attachments = [];

    /** @param array<string, mixed> $extra joined, read-only columns */
    public function __construct(
        private ?int $id,
        private int $customerId,
        private int $categoryId,
        private string $title,
        private string $description,
        private string $urgency,
        private string $status = RequestStatus::PENDING,
        private ?string $preferredTime = null,
        private ?float $budget = null,
        private ?string $district = null,
        private ?string $locationDetails = null,
        private ?int $assignedTechnicianId = null,
        private ?int $acceptedOfferId = null,
        private ?float $finalPrice = null,
        private ?string $cancelReason = null,
        private ?string $createdAt = null,
        private ?string $completedAt = null,
        private array $extra = []
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (int) $row['customer_id'],
            (int) $row['category_id'],
            (string) $row['title'],
            (string) $row['description'],
            (string) $row['urgency'],
            (string) $row['status'],
            self::stringOrNull($row, 'preferred_time'),
            self::floatOrNull($row, 'budget_egp'),
            self::stringOrNull($row, 'district'),
            self::stringOrNull($row, 'location_details'),
            self::intOrNull($row, 'assigned_technician_id'),
            self::intOrNull($row, 'accepted_offer_id'),
            self::floatOrNull($row, 'final_price'),
            self::stringOrNull($row, 'cancel_reason'),
            self::stringOrNull($row, 'created_at'),
            self::stringOrNull($row, 'completed_at'),
            [
                'category_name'        => self::stringOrNull($row, 'category_name'),
                'customer_name'        => self::stringOrNull($row, 'customer_name'),
                'technician_name'      => self::stringOrNull($row, 'technician_name'),
                'technician_phone'     => self::stringOrNull($row, 'technician_phone'),
                'technician_specialty' => self::stringOrNull($row, 'technician_specialty'),
                'pending_offers'       => (int) ($row['pending_offers'] ?? 0),
                'review_id'            => self::intOrNull($row, 'review_id'),
                'attachment_count'     => (int) ($row['attachment_count'] ?? 0),
            ]
        );
    }

    public function toArray(): array
    {
        return [
            'id'                     => $this->id,
            'customer_id'            => $this->customerId,
            'category_id'            => $this->categoryId,
            'title'                  => $this->title,
            'description'            => $this->description,
            'urgency'                => $this->urgency,
            'status'                 => $this->status,
            'preferred_time'         => $this->preferredTime,
            'budget_egp'             => $this->budget,
            'district'               => $this->district,
            'location_details'       => $this->locationDetails,
            'assigned_technician_id' => $this->assignedTechnicianId,
            'accepted_offer_id'      => $this->acceptedOfferId,
            'final_price'            => $this->finalPrice,
            'cancel_reason'          => $this->cancelReason,
            'created_at'             => $this->createdAt,
            'completed_at'           => $this->completedAt,
        ] + $this->extra;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function customerId(): int
    {
        return $this->customerId;
    }

    public function categoryId(): int
    {
        return $this->categoryId;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function urgency(): string
    {
        return $this->urgency;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function preferredTime(): ?string
    {
        return $this->preferredTime;
    }

    public function budget(): ?float
    {
        return $this->budget;
    }

    public function district(): ?string
    {
        return $this->district;
    }

    public function locationDetails(): ?string
    {
        return $this->locationDetails;
    }

    public function assignedTechnicianId(): ?int
    {
        return $this->assignedTechnicianId;
    }

    public function acceptedOfferId(): ?int
    {
        return $this->acceptedOfferId;
    }

    public function finalPrice(): ?float
    {
        return $this->finalPrice;
    }

    public function cancelReason(): ?string
    {
        return $this->cancelReason;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    public function completedAt(): ?string
    {
        return $this->completedAt;
    }

    public function categoryName(): ?string
    {
        return $this->extra['category_name'] ?? null;
    }

    public function customerName(): ?string
    {
        return $this->extra['customer_name'] ?? null;
    }

    public function technicianName(): ?string
    {
        return $this->extra['technician_name'] ?? null;
    }

    public function technicianPhone(): ?string
    {
        return $this->extra['technician_phone'] ?? null;
    }

    public function technicianSpecialty(): ?string
    {
        return $this->extra['technician_specialty'] ?? null;
    }

    public function pendingOffers(): int
    {
        return (int) ($this->extra['pending_offers'] ?? 0);
    }

    public function reviewId(): ?int
    {
        return $this->extra['review_id'] ?? null;
    }

    public function attachmentCount(): int
    {
        return (int) ($this->extra['attachment_count'] ?? 0);
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->customerId === $userId;
    }

    public function isEditable(): bool
    {
        return RequestStatus::isEditable($this->status);
    }

    public function isCancellable(): bool
    {
        return RequestStatus::isCancellable($this->status);
    }

    public function isAssigned(): bool
    {
        return RequestStatus::isAssigned($this->status) && $this->assignedTechnicianId !== null;
    }

    /** @return RequestAttachment[] */
    public function attachments(): array
    {
        return $this->attachments;
    }

    /** @param RequestAttachment[] $attachments */
    public function setAttachments(array $attachments): void
    {
        $this->attachments = $attachments;
    }
}
