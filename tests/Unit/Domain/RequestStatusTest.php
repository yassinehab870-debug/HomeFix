<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\RequestStatus as S;
use PHPUnit\Framework\TestCase;

final class RequestStatusTest extends TestCase
{
    public function testLifecycleTransitions(): void
    {
        self::assertTrue(S::canTransition(S::PENDING, S::ACCEPTED));
        self::assertTrue(S::canTransition(S::ACCEPTED, S::IN_PROGRESS));
        self::assertTrue(S::canTransition(S::IN_PROGRESS, S::COMPLETED));
        self::assertFalse(S::canTransition(S::PENDING, S::COMPLETED), 'No skipping steps');
        self::assertFalse(S::canTransition(S::COMPLETED, S::CANCELLED), 'Final states are final');
        self::assertFalse(S::canTransition('bogus', S::ACCEPTED));
    }

    public function testCustomerRules(): void
    {
        self::assertTrue(S::isEditable(S::PENDING));
        self::assertFalse(S::isEditable(S::ACCEPTED));
        self::assertTrue(S::isCancellable(S::PENDING));
        self::assertTrue(S::isCancellable(S::ACCEPTED));
        self::assertFalse(S::isCancellable(S::IN_PROGRESS));
        self::assertTrue(S::isAssigned(S::COMPLETED));
        self::assertFalse(S::isAssigned(S::CANCELLED));
    }

    public function testOnlyAnAdminCanStopAJobInProgress(): void
    {
        self::assertTrue(S::isAdminCancellable(S::IN_PROGRESS));
        self::assertFalse(S::isCancellable(S::IN_PROGRESS), 'The customer cannot');
        self::assertFalse(S::isAdminCancellable(S::COMPLETED));
        self::assertFalse(S::isAdminCancellable(S::CANCELLED));
    }
}
