<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\Validator;
use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Events\AdminActionPerformed;
use App\Events\EventDispatcher;
use App\Events\RequestCancelledByAdmin;
use App\Events\TechnicianRevoked;
use App\Events\TechnicianVerified;
use App\Events\UserReactivated;
use App\Events\UserSuspended;
use App\Models\AuditLog;
use App\Models\CustomerProfile;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\OfferRepositoryInterface;
use App\Repositories\ReviewRepositoryInterface;
use App\Repositories\ServiceRequestRepositoryInterface;
use App\Repositories\UserRepositoryInterface;

/**
 * Admin moderation (FR-4.2, 4.3, 4.5): technician verification, account suspension,
 * request cancellation and review visibility. Each change dispatches an event; listeners
 * write the audit row (FR-4.7) and notify the people affected (FR-5.1).
 */
final class ModerationService
{
    public const ALREADY_VERIFIED = 'This technician is already verified.';
    public const NOT_VERIFIED = 'This technician is not verified, so there is nothing to revoke.';
    public const ADMIN_PROTECTED = 'Administrator accounts cannot be suspended from this page.';
    public const ALREADY_SUSPENDED = 'This account is already suspended.';
    public const ALREADY_ACTIVE = 'This account is already active.';
    public const NOT_CANCELLABLE = 'Only open, assigned or in-progress requests can be cancelled.';
    public const ALREADY_HIDDEN = 'This review is already hidden.';
    public const ALREADY_VISIBLE = 'This review is already visible.';

    public function __construct(
        private UserRepositoryInterface $users,
        private ServiceRequestRepositoryInterface $requests,
        private OfferRepositoryInterface $offers,
        private ReviewRepositoryInterface $reviews,
        private EventDispatcher $events
    ) {
    }

    /** @return array<int, array{user: User, profile: TechnicianProfile, offers: int}> */
    public function technicians(): array
    {
        return $this->users->technicianDirectory();
    }

    /** @return array<int, array{user: User, profile: ?CustomerProfile, requests: int}> */
    public function customers(): array
    {
        return $this->users->customerDirectory();
    }

    /** @return ServiceRequest[] */
    public function requests(?string $status = null): array
    {
        return $this->requests->allForAdmin(in_array($status, RequestStatus::ALL, true) ? $status : null);
    }

    /** @return Review[] */
    public function reviews(): array
    {
        return $this->reviews->allForAdmin();
    }

    // ----- FR-4.2 technician verification -----

    public function verifyTechnician(User $admin, int $technicianId): User
    {
        [$technician, $profile] = $this->technician($technicianId);
        if ($profile->isVerified()) {
            throw new BusinessRuleException(self::ALREADY_VERIFIED);
        }

        $this->users->setVerified($technicianId, true, $admin->id());
        $this->events->dispatch(new TechnicianVerified($admin, $technicianId));

        return $technician;
    }

    /** @param array<string, mixed> $input optional reason */
    public function revokeTechnician(User $admin, int $technicianId, array $input = []): User
    {
        [$technician, $profile] = $this->technician($technicianId);
        if (!$profile->isVerified()) {
            throw new BusinessRuleException(self::NOT_VERIFIED);
        }
        $reason = $this->optionalReason($input);

        $this->users->setVerified($technicianId, false, null);
        $this->events->dispatch(new TechnicianRevoked($admin, $technicianId, $reason));

        return $technician;
    }

    // ----- FR-4.3 account moderation -----

    /**
     * A suspended user is signed out on their next request (AuthMiddleware) and cannot sign in.
     *
     * @param array<string, mixed> $input optional reason
     */
    public function suspendUser(User $admin, int $userId, array $input = []): User
    {
        $user = $this->moderatableUser($userId);
        if (!$user->isActive()) {
            throw new BusinessRuleException(self::ALREADY_SUSPENDED);
        }
        $reason = $this->optionalReason($input);

        $this->users->setStatus($userId, User::STATUS_SUSPENDED);
        $this->events->dispatch(new UserSuspended($admin, $user, $reason));

        return $user;
    }

    public function reactivateUser(User $admin, int $userId): User
    {
        $user = $this->moderatableUser($userId);
        if ($user->isActive()) {
            throw new BusinessRuleException(self::ALREADY_ACTIVE);
        }

        $this->users->setStatus($userId, User::STATUS_ACTIVE);
        $this->events->dispatch(new UserReactivated($admin, $user));

        return $user;
    }

    // ----- FR-4.5 request cancellation -----

    /**
     * Cancel any open, assigned or in-progress request with a required reason (D19).
     * Pending offers are closed in the same transaction; customer and technicians are told why.
     *
     * @param array<string, mixed> $input cancel_reason
     */
    public function cancelRequest(User $admin, int $requestId, array $input): ServiceRequest
    {
        Validator::make($input, [
            'cancel_reason' => 'required|min_length:5|max_length:500',
        ], ['cancel_reason' => 'Cancellation reason'])->throwIfFailed();
        $reason = trim((string) $input['cancel_reason']);

        $request = $this->requests->findById($requestId) ?? throw new HttpException(404);
        if (!RequestStatus::isAdminCancellable($request->status())) {
            throw new BusinessRuleException(self::NOT_CANCELLABLE);
        }

        $pendingTechnicians = $this->pendingTechnicians($requestId);
        $allowed = [RequestStatus::PENDING, RequestStatus::ACCEPTED, RequestStatus::IN_PROGRESS];
        if (!$this->requests->cancel($requestId, (int) $admin->id(), $reason, $allowed)) {
            throw new BusinessRuleException(self::NOT_CANCELLABLE);
        }

        $this->events->dispatch(new RequestCancelledByAdmin(
            $admin,
            $request,
            $reason,
            $pendingTechnicians
        ));

        return $request;
    }

    // ----- FR-4.5 review moderation -----

    /**
     * Hidden reviews leave the public lists but still count in the technician's rating (D5).
     *
     * @param array<string, mixed> $input optional reason
     */
    public function hideReview(User $admin, int $reviewId, array $input = []): Review
    {
        $review = $this->reviews->findById($reviewId) ?? throw new HttpException(404);
        $reason = $this->optionalReason($input);
        if ($review->isHidden() || !$this->reviews->setHidden($reviewId, true, $admin->id())) {
            throw new BusinessRuleException(self::ALREADY_HIDDEN);
        }
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            AuditLog::REVIEW_HIDE,
            AuditLog::TARGET_REVIEW,
            $reviewId,
            $reason
        ));

        return $review;
    }

    public function restoreReview(User $admin, int $reviewId): Review
    {
        $review = $this->reviews->findById($reviewId) ?? throw new HttpException(404);
        if (!$review->isHidden() || !$this->reviews->setHidden($reviewId, false, null)) {
            throw new BusinessRuleException(self::ALREADY_VISIBLE);
        }
        $this->events->dispatch(new AdminActionPerformed(
            $admin,
            AuditLog::REVIEW_RESTORE,
            AuditLog::TARGET_REVIEW,
            $reviewId
        ));

        return $review;
    }

    /** @return array{0: User, 1: TechnicianProfile} */
    private function technician(int $id): array
    {
        $user = $this->users->findById($id);
        $profile = $user !== null && $user->roleId() === User::ROLE_TECHNICIAN
            ? $this->users->technicianProfile($id)
            : null;
        if ($user === null || $profile === null) {
            throw new HttpException(404);
        }
        return [$user, $profile];
    }

    private function moderatableUser(int $id): User
    {
        $user = $this->users->findById($id) ?? throw new HttpException(404);
        if ($user->roleId() === User::ROLE_ADMIN) {
            throw new BusinessRuleException(self::ADMIN_PROTECTED);
        }
        return $user;
    }

    /** @param array<string, mixed> $input */
    private function optionalReason(array $input): ?string
    {
        Validator::make($input, ['reason' => 'nullable|max_length:500'], ['reason' => 'Reason'])->throwIfFailed();
        $reason = trim((string) ($input['reason'] ?? ''));

        return $reason === '' ? null : $reason;
    }

    /**
     * Technicians whose offer on the request is still pending (they are told it was cancelled).
     *
     * @return int[]
     */
    private function pendingTechnicians(int $requestId): array
    {
        $pending = array_filter(
            $this->offers->forRequest($requestId),
            static fn ($offer): bool => $offer->status() === OfferStatus::PENDING
        );
        return array_values(array_unique(array_map(static fn ($offer): int => $offer->technicianId(), $pending)));
    }
}
