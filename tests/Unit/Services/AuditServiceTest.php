<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryAuditLogRepository;

/** FR-4.7 audit trail. */
final class AuditServiceTest extends TestCase
{
    public function testRecordTrimsBlankAndLongReasons(): void
    {
        $repo = new InMemoryAuditLogRepository();
        $service = new AuditService($repo);
        $admin = new User(4, User::ROLE_ADMIN, 'Ops Admin', 'ops@homefix.com', null, 'x');

        $service->record($admin, AuditLog::USER_SUSPEND, AuditLog::TARGET_USER, 12, '   ');
        $service->record($admin, AuditLog::REQUEST_CANCEL, AuditLog::TARGET_REQUEST, 3, str_repeat('é', 600));

        self::assertNull($repo->entries[0]->reason());
        self::assertSame(4, $repo->entries[0]->adminId());
        self::assertSame(500, mb_strlen((string) $repo->entries[1]->reason()), 'Cut to the column size by characters, not bytes');
    }

    public function testLatestIgnoresUnknownActionFilters(): void
    {
        $repo = new InMemoryAuditLogRepository();
        $service = new AuditService($repo);
        $admin = new User(1, User::ROLE_ADMIN, 'Admin', 'a@homefix.com', null, 'x');
        $service->record($admin, AuditLog::REVIEW_HIDE, AuditLog::TARGET_REVIEW, 1);
        $service->record($admin, AuditLog::REVIEW_RESTORE, AuditLog::TARGET_REVIEW, 1);

        self::assertCount(2, $service->latest('drop.tables'));
        self::assertSame([AuditLog::REVIEW_RESTORE, AuditLog::REVIEW_HIDE], array_map(static fn (AuditLog $l) => $l->action(), $service->latest()), 'Newest first');
        self::assertCount(1, $service->latest(AuditLog::REVIEW_HIDE));
        self::assertCount(1, $service->latest(null, 1));
    }

    public function testEntryLabelsAndTone(): void
    {
        $entry = AuditLog::fromRow([
            'id' => 1, 'admin_id' => 1, 'action' => 'request.cancel', 'target_type' => 'service_request', 'target_id' => 18,
            'reason' => 'Spam', 'admin_name' => 'HomeFix Admin', 'target_name' => 'Broken AC',
        ]);

        self::assertSame('Request cancelled', $entry->actionLabel());
        self::assertSame('Request #18 · Broken AC', $entry->targetLabel());
        self::assertSame('negative', $entry->tone());
        self::assertSame('positive', (new AuditLog(null, 1, AuditLog::TECHNICIAN_VERIFY, 'user', 3))->tone());
        self::assertSame('neutral', (new AuditLog(null, 1, AuditLog::MENU_MOVE, 'menu_item', 3))->tone());
        self::assertSame('Deleted administrator', (new AuditLog(null, null, AuditLog::MENU_MOVE, 'menu_item'))->adminName());
        self::assertSame('Menu item', (new AuditLog(null, null, AuditLog::MENU_MOVE, 'menu_item'))->targetLabel());
        self::assertSame(count(AuditLog::ACTIONS), count(array_unique(array_keys(AuditLog::ACTIONS))));
    }
}
