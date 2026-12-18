<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Review extends Model
{
    /** @param array<string, mixed> $extra joined, read-only columns */
    public function __construct(
        private ?int $id,
        private int $requestId,
        private int $customerId,
        private int $technicianId,
        private int $rating,
        private ?string $comment = null,
        private bool $hidden = false,
        private ?string $createdAt = null,
        private array $extra = []
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (int) $row['request_id'],
            (int) $row['customer_id'],
            (int) $row['technician_id'],
            (int) $row['rating'],
            self::stringOrNull($row, 'comment'),
            (bool) ($row['is_hidden'] ?? false),
            self::stringOrNull($row, 'created_at'),
            [
                'customer_name'   => self::stringOrNull($row, 'customer_name'),
                'technician_name' => self::stringOrNull($row, 'technician_name'),
                'request_title'   => self::stringOrNull($row, 'request_title'),
            ]
        );
    }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'request_id'    => $this->requestId,
            'customer_id'   => $this->customerId,
            'technician_id' => $this->technicianId,
            'rating'        => $this->rating,
            'comment'       => $this->comment,
            'is_hidden'     => $this->hidden,
            'created_at'    => $this->createdAt,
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

    public function customerId(): int
    {
        return $this->customerId;
    }

    public function technicianId(): int
    {
        return $this->technicianId;
    }

    public function rating(): int
    {
        return $this->rating;
    }

    public function comment(): ?string
    {
        return $this->comment;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }

    public function customerName(): ?string
    {
        return $this->extra['customer_name'] ?? null;
    }

    public function technicianName(): ?string
    {
        return $this->extra['technician_name'] ?? null;
    }

    public function requestTitle(): ?string
    {
        return $this->extra['request_title'] ?? null;
    }
}
