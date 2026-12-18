<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Domain\OfferStatus;
use App\Domain\RequestStatus;

/** A technician's quotation on a request, with the technician's public stats joined in. */
final class Offer extends Model
{
    /** @param array<string, mixed> $extra joined, read-only columns */
    public function __construct(
        private ?int $id,
        private int $requestId,
        private int $technicianId,
        private float $price,
        private string $eta,
        private bool $includesMaterials = false,
        private ?string $note = null,
        private string $status = OfferStatus::PENDING,
        private ?string $createdAt = null,
        private array $extra = []
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (int) $row['request_id'],
            (int) $row['technician_id'],
            (float) $row['price_egp'],
            (string) $row['eta_or_duration'],
            (bool) ($row['includes_materials'] ?? false),
            self::stringOrNull($row, 'note'),
            (string) ($row['status'] ?? OfferStatus::PENDING),
            self::stringOrNull($row, 'created_at'),
            [
                'technician_name'     => self::stringOrNull($row, 'technician_name'),
                'technician_status'   => self::stringOrNull($row, 'technician_status'),
                'is_verified'         => (bool) ($row['is_verified'] ?? false),
                'rating_avg'          => self::floatOrNull($row, 'rating_avg'),
                'rating_count'        => (int) ($row['rating_count'] ?? 0),
                'completed_jobs'      => (int) ($row['completed_jobs'] ?? 0),
                'request_title'       => self::stringOrNull($row, 'request_title'),
                'request_status'      => self::stringOrNull($row, 'request_status'),
                'request_budget'      => self::floatOrNull($row, 'request_budget'),
                'category_name'       => self::stringOrNull($row, 'category_name'),
            ]
        );
    }

    public function toArray(): array
    {
        return [
            'id'                 => $this->id,
            'request_id'         => $this->requestId,
            'technician_id'      => $this->technicianId,
            'price_egp'          => $this->price,
            'eta_or_duration'    => $this->eta,
            'includes_materials' => $this->includesMaterials,
            'note'               => $this->note,
            'status'             => $this->status,
            'created_at'         => $this->createdAt,
        ] + $this->extra;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function requestId(): int
    {
        return $this->requestId;
    }

    public function technicianId(): int
    {
        return $this->technicianId;
    }

    public function price(): float
    {
        return $this->price;
    }

    public function eta(): string
    {
        return $this->eta;
    }

    public function includesMaterials(): bool
    {
        return $this->includesMaterials;
    }

    public function note(): ?string
    {
        return $this->note;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === OfferStatus::PENDING;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    public function requestTitle(): ?string
    {
        return $this->extra['request_title'] ?? null;
    }

    public function requestStatus(): ?string
    {
        return $this->extra['request_status'] ?? null;
    }

    public function requestBudget(): ?float
    {
        return $this->extra['request_budget'] ?? null;
    }

    public function categoryName(): ?string
    {
        return $this->extra['category_name'] ?? null;
    }

    /** FR-3.2: editable / withdrawable only while both offer and request are open. */
    public function isEditable(): bool
    {
        return $this->isPending() && ($this->requestStatus() ?? RequestStatus::PENDING) === RequestStatus::PENDING;
    }

    public function technicianName(): string
    {
        return (string) ($this->extra['technician_name'] ?? 'Technician');
    }

    public function technicianIsActive(): bool
    {
        return ($this->extra['technician_status'] ?? 'active') === User::STATUS_ACTIVE;
    }

    public function technicianVerified(): bool
    {
        return (bool) ($this->extra['is_verified'] ?? false);
    }

    public function ratingAvg(): ?float
    {
        return $this->extra['rating_avg'] ?? null;
    }

    public function ratingLabel(): string
    {
        $avg = $this->ratingAvg();
        return $avg === null ? 'New' : number_format($avg, 1);
    }

    public function completedJobs(): int
    {
        return (int) ($this->extra['completed_jobs'] ?? 0);
    }
}
