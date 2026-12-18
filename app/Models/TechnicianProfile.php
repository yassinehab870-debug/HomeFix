<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class TechnicianProfile extends Model implements UserProfile
{
    public function __construct(
        private int $userId,
        private int $categoryId,
        private ?string $categoryName = null,
        private ?string $serviceArea = null,
        private int $experienceYears = 0,
        private ?string $bio = null,
        private bool $verified = false,
        private ?float $ratingAvg = null,
        private int $ratingCount = 0,
        private int $completedJobs = 0,
        private ?string $verifiedAt = null,
        private ?string $idFrontPath = null,
        private ?string $idBackPath = null
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new static(
            (int) $row['user_id'],
            (int) $row['category_id'],
            self::stringOrNull($row, 'category_name'),
            self::stringOrNull($row, 'service_area'),
            (int) ($row['experience_years'] ?? 0),
            self::stringOrNull($row, 'bio'),
            (bool) ($row['is_verified'] ?? false),
            self::floatOrNull($row, 'rating_avg'),
            (int) ($row['rating_count'] ?? 0),
            (int) ($row['completed_jobs'] ?? 0),
            self::stringOrNull($row, 'verified_at'),
            self::stringOrNull($row, 'id_front_path'),
            self::stringOrNull($row, 'id_back_path')
        );
    }

    public function toArray(): array
    {
        return [
            'user_id'          => $this->userId,
            'category_id'      => $this->categoryId,
            'category_name'    => $this->categoryName,
            'service_area'     => $this->serviceArea,
            'experience_years' => $this->experienceYears,
            'bio'              => $this->bio,
            'is_verified'      => $this->verified,
            'rating_avg'       => $this->ratingAvg,
            'rating_count'     => $this->ratingCount,
            'completed_jobs'   => $this->completedJobs,
            'verified_at'      => $this->verifiedAt,
            'id_front_path'    => $this->idFrontPath,
            'id_back_path'     => $this->idBackPath,
        ];
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function categoryId(): int
    {
        return $this->categoryId;
    }

    public function categoryName(): ?string
    {
        return $this->categoryName;
    }

    public function serviceArea(): ?string
    {
        return $this->serviceArea;
    }

    public function experienceYears(): int
    {
        return $this->experienceYears;
    }

    public function bio(): ?string
    {
        return $this->bio;
    }

    public function isVerified(): bool
    {
        return $this->verified;
    }

    public function ratingAvg(): ?float
    {
        return $this->ratingAvg;
    }

    /** "4.50" or "New" when there are no reviews yet (D5). */
    public function ratingLabel(): string
    {
        return $this->ratingAvg === null ? 'New' : number_format($this->ratingAvg, 2);
    }

    public function ratingCount(): int
    {
        return $this->ratingCount;
    }

    public function completedJobs(): int
    {
        return $this->completedJobs;
    }

    public function verifiedAt(): ?string
    {
        return $this->verifiedAt;
    }

    public function idFrontPath(): ?string
    {
        return $this->idFrontPath;
    }

    public function idBackPath(): ?string
    {
        return $this->idBackPath;
    }

    /** @return string[] stored non-empty ID photo filenames (front, back) */
    public function idPhotoPaths(): array
    {
        return array_values(array_filter(
            [$this->idFrontPath, $this->idBackPath],
            static fn (?string $path): bool => $path !== null && $path !== ''
        ));
    }
}
