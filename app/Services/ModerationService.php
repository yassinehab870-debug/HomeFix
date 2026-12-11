<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\Validator;
use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\AuditLog;
use App\Models\CustomerProfile;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\NotificationRepositoryInterface;
use App\Repositories\OfferRepositoryInterface;
use App\Repositories\ReviewRepositoryInterface;
use App\Repositories\ServiceRequestRepositoryInterface;
use App\Repositories\UserRepositoryInterface;

/**
 * Admin moderation (FR-4.2, 4.3, 4.5): technician verification, account suspension,
 * request cancellation and review visibility. Every change is audited (FR-4.7) and the
 * people affected are notified.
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
        private NotificationRepositoryInterface $notifications,
        private AuditService $audit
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
        $this->notifications->create(
            $technicianId,
            'Your HomeFix account has been verified. You can now send offers on requests in your specialty.',
            '/technician/requests'
        );
        $this->audit->record($admin, AuditLog::TECHNICIAN_VERIFY, AuditLog::TARGET_USER, $technicianId);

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
        $this->notifications->create(
            $technicianId,
            'An administrator revoked your verification. You cannot send new offers until your account is verified again.'
                . ($reason !== null ? ' Reason: ' . $reason : ''),
            '/technician/dashboard'
        );
        $this->audit->record($admin, AuditLog::TECHNICIAN_REVOKE, AuditLog::TARGET_USER, $technicianId, $reason);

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
        $this->audit->record($admin, AuditLog::USER_SUSPEND, AuditLog::TARGET_USER, $userId, $reason);

        return $user;
    }

    public function reactivateUser(User $admin, int $userId): User
    {
        $user = $this->moderatableUser($userId);
        if ($user->isActive()) {
            throw new BusinessRuleException(self::ALREADY_ACTIVE);
        }

        $this->users->setStatus($userId, User::STATUS_ACTIVE);
        $this->notifications->create($userId, 'Your HomeFix account has been reactivated. Welcome back!', $user->homePath());
        $this->audit->record($admin, AuditLog::USER_REACTIVATE, AuditLog::TARGET_USER, $userId);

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

        $pendingTechnicians = array_unique(array_map(
            static fn ($offer): int => $offer->technicianId(),
            array_filter($this->offers->forRequest($requestId), static fn ($offer): bool => $offer->status() === OfferStatus::PENDING)
        ));

        $allowed = [RequestStatus::PENDING, RequestStatus::ACCEPTED, RequestStatus::IN_PROGRESS];
        if (!$this->requests->cancel($requestId, (int) $admin->id(), $reason, $allowed)) {
            throw new BusinessRuleException(self::NOT_CANCELLABLE);
        }

        $title = $request->title();
        $this->notifications->create(
            $request->customerId(),
            sprintf('An administrator cancelled your request "%s". Reason: %s', $title, $reason),
            '/customer/requests/' . $requestId
        );
        if ($request->assignedTechnicianId() !== null) {
            $this->notifications->create(
                $request->assignedTechnicianId(),
                sprintf('An administrator cancelled the job "%s". Reason: %s', $title, $reason),
                '/technician/jobs'
            );
        }
        foreach ($pendingTechnicians as $technicianId) {
            $this->notifications->create(
                $technicianId,
                sprintf('The request "%s" was closed by an administrator, so your offer was closed.', $title),
                '/technician/offers'
            );
        }
        $this->audit->record($admin, AuditLog::REQUEST_CANCEL, AuditLog::TARGET_REQUEST, $requestId, $reason);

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
        $this->audit->record($admin, AuditLog::REVIEW_HIDE, AuditLog::TARGET_REVIEW, $reviewId, $reason);

        return $review;
    }

    public function restoreReview(User $admin, int $reviewId): Review
    {
        $review = $this->reviews->findById($reviewId) ?? throw new HttpException(404);
        if (!$review->isHidden() || !$this->reviews->setHidden($reviewId, false, null)) {
            throw new BusinessRuleException(self::ALREADY_VISIBLE);
        }
        $this->audit->record($admin, AuditLog::REVIEW_RESTORE, AuditLog::TARGET_REVIEW, $reviewId);

        return $review;
    }

    /** @return array{0: User, 1: TechnicianProfile} */
    private function technician(int $id): array
    {
        $user = $this->users->findById($id);
        $profile = $user !== null && $user->roleId() === User::ROLE_TECHNICIAN ? $this->users->technicianProfile($id) : null;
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
}
