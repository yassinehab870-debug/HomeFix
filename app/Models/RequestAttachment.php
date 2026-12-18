<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class RequestAttachment extends Model
{
    public function __construct(
        private ?int $id,
        private int $requestId,
        private string $filePath,
        private string $originalName,
        private string $mime,
        private int $sizeBytes
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            self::intOrNull($row, 'id'),
            (int) $row['request_id'],
            (string) $row['file_path'],
            (string) $row['original_name'],
            (string) $row['mime'],
            (int) $row['size_bytes']
        );
    }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'request_id'    => $this->requestId,
            'file_path'     => $this->filePath,
            'original_name' => $this->originalName,
            'mime'          => $this->mime,
            'size_bytes'    => $this->sizeBytes,
        ];
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function requestId(): int
    {
        return $this->requestId;
    }

    /** Stored file name inside uploads/requests (random 32-hex + extension, D4). */
    public function filePath(): string
    {
        return $this->filePath;
    }

    public function originalName(): string
    {
        return $this->originalName;
    }

    public function mime(): string
    {
        return $this->mime;
    }

    public function sizeBytes(): int
    {
        return $this->sizeBytes;
    }
}
