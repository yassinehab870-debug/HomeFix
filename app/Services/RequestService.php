<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\Validator;
use App\Domain\OfferStatus;
use App\Domain\Urgency;
use App\Models\RequestAttachment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Repositories\CategoryRepositoryInterface;
use App\Repositories\NotificationRepositoryInterface;
use App\Repositories\OfferRepositoryInterface;
use App\Repositories\ServiceRequestRepositoryInterface;

/** Customer side of a service request: create, edit while pending, cancel, history (FR-2.1, 2.2, 2.5). */
final class RequestService
{
    public const NOT_EDITABLE = 'This request can no longer be edited because a technician has already been assigned.';
    public const NOT_CANCELLABLE = 'This request can no longer be cancelled.';
    public const TOO_MANY_PHOTOS = 'You can upload up to ' . UploadService::MAX_FILES . ' photos per request.';

    public function __construct(
        private ServiceRequestRepositoryInterface $requests,
        private OfferRepositoryInterface $offers,
        private CategoryRepositoryInterface $categories,
        private NotificationRepositoryInterface $notifications,
        private UploadService $uploads
    ) {
    }

    /** @return ServiceRequest[] */
    public function history(User $customer): array
    {
        return $this->requests->forCustomer((int) $customer->id());
    }

    /** The customer's own request, or 404 (no hint that other customers' ids exist). */
    public function findOwned(User $customer, int $id): ServiceRequest
    {
        $request = $this->requests->findById($id);
        if ($request === null || !$request->isOwnedBy((int) $customer->id())) {
            throw new HttpException(404);
        }
        return $request;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files raw $_FILES
     */
    public function create(User $customer, array $input, array $files = []): ServiceRequest
    {
        $photos = Validator::normalizeFiles($files['photos'] ?? null);
        $this->validate($input, $files, count($photos));

        $stored = $this->uploads->store($photos);
        try {
            $request = $this->requests->create(new ServiceRequest(
                null,
                (int) $customer->id(),
                (int) $input['category_id'],
                trim((string) $input['title']),
                trim((string) $input['description']),
                (string) ($input['urgency'] ?? Urgency::FLEXIBLE),
                'pending',
                self::nullable($input['preferred_time'] ?? null),
                self::money($input['budget_egp'] ?? null),
                self::nullable($input['district'] ?? null),
                self::nullable($input['location_details'] ?? null)
            ));
            $this->attach((int) $request->id(), $stored);
        } catch (\Throwable $e) {
            $this->uploads->delete(array_column($stored, 'file_path'));
            throw $e;
        }
        return $this->requests->findById((int) $request->id()) ?? $request;
    }

    /**
     * Edit while pending (FR-2.1). remove_photos[] lists attachment ids to delete.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files
     */
    public function update(User $customer, int $id, array $input, array $files = []): ServiceRequest
    {
        $request = $this->findOwned($customer, $id);
        if (!$request->isEditable()) {
            throw new BusinessRuleException(self::NOT_EDITABLE);
        }

        $existing = [];
        foreach ($request->attachments() as $attachment) {
            $existing[(int) $attachment->id()] = $attachment;
        }
        $remove = array_values(array_intersect(array_map('intval', (array) ($input['remove_photos'] ?? [])), array_keys($existing)));
        $photos = Validator::normalizeFiles($files['photos'] ?? null);
        $this->validate($input, $files, count($existing) - count($remove) + count($photos));

        $stored = $this->uploads->store($photos);
        $changed = $this->requests->updateDetails($id, [
            'category_id'      => (int) $input['category_id'],
            'title'            => trim((string) $input['title']),
            'description'      => trim((string) $input['description']),
            'urgency'          => (string) ($input['urgency'] ?? Urgency::FLEXIBLE),
            'preferred_time'   => self::nullable($input['preferred_time'] ?? null),
            'budget_egp'       => self::money($input['budget_egp'] ?? null),
            'district'         => self::nullable($input['district'] ?? null),
            'location_details' => self::nullable($input['location_details'] ?? null),
        ]);
        if (!$changed) {
            // An offer was accepted between loading the form and saving it.
            $this->uploads->delete(array_column($stored, 'file_path'));
            throw new BusinessRuleException(self::NOT_EDITABLE);
        }

        $this->attach($id, $stored);
        foreach ($remove as $attachmentId) {
            $removed = $this->requests->removeAttachment($attachmentId, $id);
            if ($removed !== null) {
                $this->uploads->delete([$removed->filePath()]);
            }
        }
        return $this->requests->findById($id) ?? $request;
    }

    /** FR-2.5: cancel while pending or accepted; technicians involved are notified. */
    public function cancel(User $customer, int $id, ?string $reason = null): void
    {
        $request = $this->findOwned($customer, $id);
        if (!$request->isCancellable()) {
            throw new BusinessRuleException(self::NOT_CANCELLABLE);
        }
        $reason = self::nullable($reason);
        if ($reason !== null && mb_strlen($reason) > 500) {
            $reason = mb_substr($reason, 0, 500);
        }

        $pendingTechnicians = array_map(
            static fn ($offer): int => $offer->technicianId(),
            array_filter($this->offers->forRequest($id), static fn ($offer): bool => $offer->status() === OfferStatus::PENDING)
        );

        if (!$this->requests->cancel($id, (int) $customer->id(), $reason)) {
            throw new BusinessRuleException(self::NOT_CANCELLABLE);
        }

        $title = $request->title();
        if ($request->assignedTechnicianId() !== null) {
            $this->notifications->create($request->assignedTechnicianId(), sprintf('The customer cancelled "%s". The job has been removed from your schedule.', $title), '/technician/jobs');
        }
        foreach (array_unique($pendingTechnicians) as $technicianId) {
            $this->notifications->create($technicianId, sprintf('The customer cancelled "%s", so your offer was closed.', $title), '/technician/offers');
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files
     */
    private function validate(array $input, array $files, int $photoTotal): void
    {
        Validator::make($input + ['photos' => null], [
            'title'            => 'required|max_length:150',
            'category_id'      => ['required', 'integer', fn ($value): ?string => $this->categories->findActive((int) $value) === null
                ? 'Please select a valid service category.' : null],
            'description'      => 'required|min_length:20|max_length:5000',
            'district'         => 'nullable|max_length:100',
            'location_details' => 'nullable|max_length:255',
            'urgency'          => 'required|in:' . implode(',', Urgency::ALL),
            'preferred_time'   => 'nullable|max_length:100',
            'budget_egp'       => 'nullable|numeric|between:0,100000',
            'photos'           => ['image', 'max_file_size:' . UploadService::MAX_KB],
        ], [
            'title'            => 'Problem title',
            'category_id'      => 'Service category',
            'description'      => 'Description',
            'location_details' => 'Exact address',
            'budget_egp'       => 'Budget',
        ], [], $files)->after(static fn (): array => $photoTotal > UploadService::MAX_FILES ? ['photos' => self::TOO_MANY_PHOTOS] : [])
          ->throwIfFailed();
    }

    /** @param array<int, array{file_path: string, original_name: string, mime: string, size_bytes: int}> $stored */
    private function attach(int $requestId, array $stored): void
    {
        foreach ($stored as $file) {
            $this->requests->addAttachment(new RequestAttachment(null, $requestId, $file['file_path'], $file['original_name'], $file['mime'], $file['size_bytes']));
        }
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private static function money(mixed $value): ?float
    {
        $value = trim((string) $value);
        return $value === '' ? null : round((float) $value, 2);
    }
}
