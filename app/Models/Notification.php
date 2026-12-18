<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Notification extends Model
{
    public function __construct(
        private ?int $id,
        private int $userId,
        private string $message,
        private ?string $link = null,
        private bool $read = false,
        private ?string $createdAt = null
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (int) $row['user_id'],
            (string) $row['message'],
            self::stringOrNull($row, 'link'),
            (bool) ($row['is_read'] ?? false),
            self::stringOrNull($row, 'created_at')
        );
    }

    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'message'    => $this->message,
            'link'       => $this->link,
            'is_read'    => $this->read,
            'created_at' => $this->createdAt,
        ];
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function link(): ?string
    {
        return $this->link;
    }

    public function isRead(): bool
    {
        return $this->read;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }
}
