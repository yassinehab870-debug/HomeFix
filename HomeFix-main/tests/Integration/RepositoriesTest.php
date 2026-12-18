<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Config;
use App\Core\Database;
use App\Database\Migrator;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CustomerProfile;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\RequestAttachment;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Repositories\AuditLogRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\MenuRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\OfferRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\ServiceRequestRepository;
use App\Repositories\StatsRepository;
use App\Repositories\UserRepository;
use App\Services\MenuService;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * PDO repositories against a throwaway database built from database/*.sql with the demo seed.
 * Never touches homefix_db. Skipped when MySQL is not reachable.
 */
final class RepositoriesTest extends TestCase
{
    private static ?PDO $pdo = null;
    private static string $database = '';

    public static function setUpBeforeClass(): void
    {
        $config = (array) Config::get('app.database', []);
        try {
            self::$pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'] ?? '127.0.0.1', (int) ($config['port'] ?? 3306)),
                (string) ($config['user'] ?? 'root'),
                (string) ($config['password'] ?? ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
            );
        } catch (\PDOException $e) {
            self::$pdo = null;
            return;
        }
        self::$database = 'homefix_phpunit_' . bin2hex(random_bytes(4));
        self::$pdo->exec('CREATE DATABASE `' . self::$database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        self::$pdo->exec('USE `' . self::$database . '`');
        (new Migrator(self::$pdo, BASE_PATH . '/database'))->run(true);
        Database::setConnection(self::$pdo);
    }

    public static function tearDownAfterClass(): void
    {
        Database::setConnection(null);
        if (self::$pdo !== null && str_starts_with(self::$database, 'homefix_phpunit_')) {
            self::$pdo->exec('DROP DATABASE IF EXISTS `' . self::$database . '`');
        }
    }

    protected function setUp(): void
    {
        if (self::$pdo === null) {
            self::markTestSkipped('MySQL is not reachable.');
        }
    }

    private function db(): Database
    {
        return Database::getInstance();
    }

    public function testFindsSeededUsersByEmailAndRole(): void
    {
        $users = new UserRepository($this->db());

        $sara = $users->findByEmail(' SARA.AHMED@example.com ', User::ROLE_CUSTOMER);
        self::assertNotNull($sara);
        self::assertTrue($sara->verifyPassword('Demo@1234'));
        self::assertNull($users->findByEmail('sara.ahmed@example.com', User::ROLE_TECHNICIAN));
        self::assertSame('Maadi, Cairo', $users->customerProfile((int) $sara->id())?->district());

        $mahmoud = $users->findByEmail('mahmoud.elsayed@example.com', User::ROLE_TECHNICIAN);
        $profile = $users->technicianProfile((int) $mahmoud?->id());
        self::assertSame('Electrical', $profile?->categoryName());
        self::assertSame('3.00', $profile?->ratingLabel());
    }

    public function testCreateWritesUserAndProfileAtomically(): void
    {
        $users = new UserRepository($this->db());
        $hash = password_hash('Demo@1234', PASSWORD_BCRYPT, ['cost' => 4]);

        $front = str_repeat('a', 32) . '.jpg';
        $back = str_repeat('b', 32) . '.png';
        $created = $users->create(
            new User(null, User::ROLE_TECHNICIAN, 'New Tech', 'newtech@example.com', '01099990000', $hash),
            new TechnicianProfile(0, 1, null, 'Giza', 4, null, false, null, 0, 0, null, $front, $back)
        );
        self::assertNotNull($created->id());
        $saved = $users->technicianProfile((int) $created->id());
        self::assertFalse($saved?->isVerified());
        self::assertSame($front, $saved?->idFrontPath());
        self::assertSame($back, $saved?->idBackPath());

        // Invalid category: the profile insert fails, so the user row must be rolled back too.
        try {
            $users->create(new User(null, User::ROLE_TECHNICIAN, 'Bad Tech', 'badtech@example.com', '01099990001', $hash), new TechnicianProfile(0, 999999));
            self::fail('Expected a foreign key error');
        } catch (\PDOException $e) {
            self::assertNull($users->findByEmail('badtech@example.com', User::ROLE_TECHNICIAN), 'Transaction rolled back');
        }
    }

    public function testUniquenessChecks(): void
    {
        $users = new UserRepository($this->db());
        $sara = $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER);

        self::assertTrue($users->emailTaken('Sara.Ahmed@example.com'));
        self::assertFalse($users->emailTaken('sara.ahmed@example.com', $sara?->id()));
        self::assertTrue($users->phoneTaken('01001234567', User::ROLE_CUSTOMER));
        self::assertFalse($users->phoneTaken('01001234567', User::ROLE_TECHNICIAN));
        self::assertFalse($users->phoneTaken('01001234567', User::ROLE_CUSTOMER, $sara?->id()));
    }

    public function testProfileAndPasswordUpdates(): void
    {
        $users = new UserRepository($this->db());
        $omar = $users->findByEmail('omar.youssef@example.com', User::ROLE_CUSTOMER);
        $id = (int) $omar?->id();

        $users->updateAccount($id, 'Omar Y.', '01112345679');
        $users->updateCustomerProfile($id, 'New Address', null);
        $users->updatePassword($id, password_hash('Fresh#5678', PASSWORD_BCRYPT, ['cost' => 4]));

        $fresh = $users->findById($id);
        self::assertSame('Omar Y.', $fresh?->fullName());
        self::assertSame('01112345679', $fresh?->phone());
        self::assertTrue($fresh?->verifyPassword('Fresh#5678'));
        self::assertNull($users->customerProfile($id)?->district());
    }

    public function testLoginAttemptsWindowAndClear(): void
    {
        $attempts = new LoginAttemptRepository($this->db());
        $now = time();
        $attempts->record('x@example.com', '1.1.1.1', $now - 1000);
        $attempts->record('x@example.com', '1.1.1.1', $now - 100);
        $attempts->record('x@example.com', '1.1.1.1', $now - 50);
        $attempts->record('x@example.com', '2.2.2.2', $now - 50);

        self::assertSame(['count' => 2, 'last' => $now - 50], $attempts->failuresSince('x@example.com', '1.1.1.1', $now - 900));
        $attempts->clear('x@example.com', '1.1.1.1');
        self::assertSame(0, $attempts->failuresSince('x@example.com', '1.1.1.1', 0)['count']);
        self::assertSame(1, $attempts->failuresSince('x@example.com', '2.2.2.2', 0)['count']);
    }

    public function testMenuFromDatabaseBuildsTheSeededTree(): void
    {
        $tree = (new MenuService(new MenuRepository($this->db())))->forRole(User::ROLE_TECHNICIAN, '/technician/offers');
        $labels = array_map(static fn ($i) => $i->label(), $tree);

        self::assertSame(['Dashboard', 'Find Work', 'My Work', 'Account'], $labels);
        self::assertTrue($tree[2]->isActive());
        self::assertSame('My Offers', $tree[2]->children()[0]->label());
        self::assertTrue($tree[2]->children()[0]->isActive());
    }

    public function testNotificationsBelongToTheirOwner(): void
    {
        $users = new UserRepository($this->db());
        $notifications = new NotificationRepository($this->db());
        $mona = (int) $users->findByEmail('mona.khalil@example.com', User::ROLE_CUSTOMER)?->id();
        $sara = (int) $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();

        $notifications->create($mona, 'Test message', '/customer/requests');
        $latest = $notifications->latestForUser($mona, 1)[0];
        self::assertSame('Test message', $latest->message());

        self::assertFalse($notifications->markRead((int) $latest->id(), $sara), 'Cannot mark another user\'s notification');
        self::assertTrue($notifications->markRead((int) $latest->id(), $mona));
        $notifications->markAllRead($mona);
        self::assertSame(0, $notifications->unreadCount($mona));
    }

    public function testDashboardCounters(): void
    {
        $users = new UserRepository($this->db());
        $stats = new StatsRepository($this->db());
        $sara = (int) $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();
        $ahmed = (int) $users->findByEmail('ahmed.hassan@example.com', User::ROLE_TECHNICIAN)?->id();

        self::assertSame(['total' => 5, 'pending' => 1, 'assigned' => 2, 'completed' => 2], $stats->forCustomer($sara));
        $tech = $stats->forTechnician($ahmed, 1);
        self::assertSame(1, $tech['active_offers']);
        self::assertSame(2, $tech['assigned']);
        self::assertSame(1, $tech['completed']);
        self::assertSame(19, $stats->forAdmin()['requests']);
    }

    private function requestIdByTitle(string $title): int
    {
        return (int) self::$pdo->query('SELECT id FROM service_requests WHERE title = ' . self::$pdo->quote($title))->fetchColumn();
    }

    public function testRequestCreateEditAttachmentsAndJoinedFields(): void
    {
        $requests = new ServiceRequestRepository($this->db());
        $sara = (int) (new UserRepository($this->db()))->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();

        $created = $requests->create(new ServiceRequest(null, $sara, 1, 'Integration leak', 'A description that is long enough.', 'Today', 'pending', null, 250.0));
        $id = (int) $created->id();
        self::assertSame('Plumbing', $created->categoryName());
        self::assertSame(0, $created->pendingOffers());

        $requests->addAttachment(new RequestAttachment(null, $id, str_repeat('a', 32) . '.png', 'leak.png', 'image/png', 70));
        $photo = $requests->attachments($id)[0];
        self::assertNull($requests->removeAttachment((int) $photo->id(), $id + 1000), 'Attachment must belong to the request');

        self::assertTrue($requests->updateDetails($id, ['title' => 'Integration leak v2', 'status' => 'completed']));
        self::assertTrue($requests->updateDetails($id, ['title' => 'Integration leak v2']), 'No-op save on a pending request is fine');
        $fresh = $requests->findById($id);
        self::assertSame('Integration leak v2', $fresh?->title());
        self::assertSame('pending', $fresh?->status(), 'Status is not an editable column');
        self::assertCount(1, $fresh?->attachments() ?? []);

        self::assertNotNull($requests->removeAttachment((int) $photo->id(), $id));
        self::assertSame([], $requests->attachments($id));
        self::assertSame($id, $requests->forCustomer($sara)[0]->id(), 'Newest first');
    }

    public function testAcceptOfferIsOneTransaction(): void
    {
        $offers = new OfferRepository($this->db());
        $requests = new ServiceRequestRepository($this->db());
        $id = $this->requestIdByTitle('Leaking kitchen sink pipe under cabinet');
        $list = $offers->forRequest($id);
        self::assertCount(2, $list);
        [$first, $second] = $list;

        $result = $offers->accept($id, (int) $first->id());
        self::assertSame(['technician_id' => $first->technicianId(), 'price' => $first->price(), 'rejected_technicians' => [$second->technicianId()]], $result);

        $request = $requests->findById($id);
        self::assertSame('accepted', $request?->status());
        self::assertSame($first->technicianId(), $request?->assignedTechnicianId());
        self::assertSame((int) $first->id(), $request?->acceptedOfferId());
        self::assertSame($first->price(), $request?->finalPrice());
        self::assertSame('Ahmed Hassan', $request?->technicianName());
        self::assertSame('rejected', $offers->findById((int) $second->id())?->status());

        self::assertNull($offers->accept($id, (int) $second->id()), 'Request is no longer pending');
    }

    public function testAcceptRefusesUnverifiedTechnicianAndChangesNothing(): void
    {
        $offers = new OfferRepository($this->db());
        $mona = (int) (new UserRepository($this->db()))->findByEmail('mona.khalil@example.com', User::ROLE_CUSTOMER)?->id();
        $karim = (int) (new UserRepository($this->db()))->findByEmail('karim.adel@example.com', User::ROLE_TECHNICIAN)?->id();
        self::assertGreaterThan(0, $karim, 'Seed has an unverified technician');

        $requests = new ServiceRequestRepository($this->db());
        $request = $requests->create(new ServiceRequest(null, $mona, 1, 'Unverified accept', 'A description that is long enough.', 'Flexible'));
        self::$pdo->prepare("INSERT INTO offers (request_id, technician_id, price_egp, eta_or_duration) VALUES (?, ?, 200, '1 hour')")
            ->execute([$request->id(), $karim]);
        $offerId = (int) self::$pdo->lastInsertId();

        self::assertNull($offers->accept((int) $request->id(), $offerId));
        self::assertSame('pending', $requests->findById((int) $request->id())?->status());
        self::assertSame('pending', $offers->findById($offerId)?->status());
    }

    public function testCancelRejectsPendingOffers(): void
    {
        $requests = new ServiceRequestRepository($this->db());
        $offers = new OfferRepository($this->db());
        $id = $this->requestIdByTitle('Unverified accept');
        $mona = (int) $requests->findById($id)?->customerId();

        self::assertTrue($requests->cancel($id, $mona, 'Changed my mind'));
        self::assertSame('cancelled', $requests->findById($id)?->status());
        self::assertSame(['rejected'], array_map(static fn ($o) => $o->status(), $offers->forRequest($id)));
        self::assertFalse($requests->cancel($id, $mona, null), 'Already cancelled');
    }

    public function testReviewsRecalculateTechnicianRating(): void
    {
        $users = new UserRepository($this->db());
        $reviews = new ReviewRepository($this->db());
        $requests = new ServiceRequestRepository($this->db());
        $sara = (int) $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();
        $ahmed = (int) $users->findByEmail('ahmed.hassan@example.com', User::ROLE_TECHNICIAN)?->id();
        $before = $users->technicianProfile($ahmed);

        $request = $requests->create(new ServiceRequest(null, $sara, 1, 'Review target', 'A description that is long enough.', 'Flexible'));
        self::$pdo->prepare("UPDATE service_requests SET status = 'completed', assigned_technician_id = ? WHERE id = ?")->execute([$ahmed, $request->id()]);

        $review = $reviews->create(new Review(null, (int) $request->id(), $sara, $ahmed, 1, 'Late'));
        $after = $users->technicianProfile($ahmed);
        self::assertSame($before->ratingCount() + 1, $after->ratingCount());
        self::assertLessThan((float) $before->ratingAvg(), (float) $after->ratingAvg());

        $reviews->update((int) $review->id(), 5, null);
        self::assertSame(5, $reviews->findByRequest((int) $request->id())?->rating());
        self::assertSame($before->ratingCount() + 1, $users->technicianProfile($ahmed)->ratingCount());
    }

    public function testTechnicianFeedOfferLifecycleAndJobProgress(): void
    {
        $users = new UserRepository($this->db());
        $requests = new ServiceRequestRepository($this->db());
        $offers = new OfferRepository($this->db());
        $mona = (int) $users->findByEmail('mona.khalil@example.com', User::ROLE_CUSTOMER)?->id();
        $youssef = (int) $users->findByEmail('youssef.nabil@example.com', User::ROLE_TECHNICIAN)?->id();
        $plumbing = (int) $users->technicianProfile($youssef)?->categoryId();
        $jobsBefore = (int) $users->technicianProfile($youssef)?->completedJobs();

        $id = (int) $requests->create(new ServiceRequest(null, $mona, $plumbing, 'Feed target', 'A description that is long enough.', 'Emergency', 'pending', null, 300.0, 'Zamalek_100%'))->id();

        // Feed: own category, area filter with LIKE wildcards escaped, emergencies first, no customer contact.
        $feed = $requests->openForTechnician($plumbing, $youssef);
        self::assertSame($id, $feed[0]->id(), 'Emergency first');
        self::assertNull($feed[0]->customerPhone());
        self::assertSame([$id], array_map(static fn ($r) => $r->id(), $requests->openForTechnician($plumbing, $youssef, '_100%')));
        self::assertSame([], $requests->openForTechnician($plumbing, $youssef, 'Zamalek_1000'));
        self::assertNotContains($id, array_map(static fn ($r) => $r->id(), $requests->openOutsideCategory($plumbing)));

        // Offer: submit, edit, withdraw, re-open as the same row.
        $offer = $offers->submit(new Offer(null, $id, $youssef, 280.0, '1 hour', true, 'n'));
        self::assertSame('pending', $requests->openForTechnician($plumbing, $youssef, 'Zamalek')[0]->myOfferStatus());
        self::assertTrue($offers->updateTerms((int) $offer->id(), $youssef, 260.0, '2 hours', false, null));
        self::assertTrue($offers->updateTerms((int) $offer->id(), $youssef, 260.0, '2 hours', false, null), 'Unchanged save still succeeds');
        self::assertFalse($offers->updateTerms((int) $offer->id(), $youssef + 1000, 1.0, 'x', false, null), 'Only the owner');
        self::assertTrue($offers->withdraw((int) $offer->id(), $youssef));
        self::assertFalse($offers->withdraw((int) $offer->id(), $youssef), 'Already withdrawn');
        $again = $offers->submit(new Offer(null, $id, $youssef, 250.0, 'Today', false));
        self::assertSame($offer->id(), $again->id());
        self::assertSame('pending', $again->status());
        self::assertSame(250.0, $again->price());
        self::assertSame('Feed target', $offers->forTechnician($youssef)[0]->requestTitle());

        // Accept, then job progress by the assigned technician only.
        self::assertNotNull($offers->accept($id, (int) $again->id()));
        self::assertFalse($offers->updateTerms((int) $again->id(), $youssef, 1.0, 'x', false, null), 'Locked after acceptance');
        self::assertFalse($requests->completeJob($id, $youssef), 'Must start first');
        self::assertFalse($requests->startJob($id, $youssef + 1000));
        self::assertTrue($requests->startJob($id, $youssef));

        $active = $requests->jobsForTechnician($youssef, ['accepted', 'in_progress']);
        $job = array_values(array_filter($active, static fn ($r) => $r->id() === $id))[0];
        self::assertSame('01223456789', $job->customerPhone(), 'Contact visible once assigned');
        self::assertSame('in_progress', $job->status());

        self::assertTrue($requests->completeJob($id, $youssef));
        self::assertFalse($requests->completeJob($id, $youssef), 'Only once');
        self::assertSame($jobsBefore + 1, $users->technicianProfile($youssef)?->completedJobs());
        $done = $requests->findById($id);
        self::assertSame('completed', $done?->status());
        self::assertNotNull($done?->completedAt());
    }

    public function testCompletedJobsCarryTheReviewIncludingHiddenFlag(): void
    {
        $requests = new ServiceRequestRepository($this->db());
        $hossam = (int) (new UserRepository($this->db()))->findByEmail('hossam.ibrahim@example.com', User::ROLE_TECHNICIAN)?->id();
        $completed = $requests->jobsForTechnician($hossam, ['completed']);

        self::assertNotEmpty($completed);
        $reviewed = array_values(array_filter($completed, static fn ($r) => $r->extra('review_rating') !== null));
        self::assertNotEmpty($reviewed);
        self::assertIsBool($reviewed[0]->extra('review_hidden'));
        self::assertSame([], $requests->jobsForTechnician($hossam, ['bogus']));
    }

    // ----- Checkpoint 6: admin module (these run last; they only add rows or change their own) -----

    public function testTechnicianDirectoryListsPendingFirstAndVerificationIsRecorded(): void
    {
        $users = new UserRepository($this->db());
        $admin = (int) $users->findByEmail('admin@homefix.com', User::ROLE_ADMIN)?->id();
        $directory = $users->technicianDirectory();

        self::assertNotEmpty($directory);
        self::assertFalse($directory[0]['profile']->isVerified(), 'Technicians waiting for verification come first');
        self::assertTrue($directory[0]['user']->isActive());
        $karim = $directory[0]['user'];

        $users->setVerified((int) $karim->id(), true, $admin);
        $row = self::$pdo->query('SELECT verified_by, verified_at FROM technician_profiles WHERE user_id = ' . (int) $karim->id())->fetch();
        self::assertSame($admin, (int) $row['verified_by']);
        self::assertNotNull($row['verified_at']);
        self::assertNotNull($users->technicianProfile((int) $karim->id())?->verifiedAt());

        $users->setVerified((int) $karim->id(), false, $admin);
        $row = self::$pdo->query('SELECT is_verified, verified_by, verified_at FROM technician_profiles WHERE user_id = ' . (int) $karim->id())->fetch();
        self::assertSame([0, null, null], [(int) $row['is_verified'], $row['verified_by'], $row['verified_at']], 'Revoke clears who and when');

        $customers = $users->customerDirectory();
        $sara = array_values(array_filter($customers, static fn (array $c): bool => $c['user']->email() === 'sara.ahmed@example.com'))[0];
        self::assertGreaterThan(0, $sara['requests']);
        self::assertSame('Maadi, Cairo', $sara['profile']?->district());

        $users->setStatus((int) $sara['user']->id(), User::STATUS_SUSPENDED);
        self::assertFalse($users->findById((int) $sara['user']->id())?->isActive());
        $users->setStatus((int) $sara['user']->id(), User::STATUS_ACTIVE);
        self::assertCount(1, $users->admins());
    }

    public function testCategoryCrudRefusesToDeleteACategoryInUse(): void
    {
        $categories = new CategoryRepository($this->db());
        $plumbing = array_values(array_filter($categories->allWithCounts(), static fn (Category $c): bool => $c->name() === 'Plumbing'))[0];
        self::assertGreaterThan(0, $plumbing->technicianCount());
        self::assertGreaterThan(0, $plumbing->requestCount());
        self::assertTrue($plumbing->isInUse());
        self::assertFalse($categories->delete((int) $plumbing->id()), 'Used category is kept');
        self::assertNotNull($categories->findById((int) $plumbing->id()));

        $new = $categories->create(new Category(null, 'Pest Control', 'Insects and rodents', 'maintenance'));
        $id = (int) $new->id();
        self::assertTrue($categories->nameTaken('PEST CONTROL'));
        self::assertFalse($categories->nameTaken('Pest Control', $id), 'Own name is not a clash');

        $categories->update($id, 'Pest Control & Fumigation', null, 'hvac');
        self::assertSame('Pest Control & Fumigation', $categories->findById($id)?->name());
        $categories->setActive($id, false);
        self::assertNull($categories->findActive($id));
        self::assertFalse($new->isInUse());
        self::assertTrue($categories->delete($id));
        self::assertNull($categories->findById($id));
    }

    public function testMenuCrudKeepsAnItemThatStillHasChildren(): void
    {
        $menus = new MenuRepository($this->db());
        $heading = $menus->create(new MenuItem(null, null, User::ROLE_ADMIN, 'Reports', null, 'log', 50));
        $child = $menus->create(new MenuItem(null, $heading->id(), User::ROLE_ADMIN, 'Monthly', '/admin/reports', 'list', 10));

        self::assertSame($heading->id(), $child->parentId());
        self::assertFalse($menus->delete((int) $heading->id()), 'Parent with children is kept');

        $menus->update(new MenuItem($child->id(), $heading->id(), User::ROLE_ADMIN, 'Monthly report', '/admin/reports/monthly', 'list', 5, false));
        $saved = $menus->findById((int) $child->id());
        self::assertSame('Monthly report', $saved?->label());
        self::assertFalse($saved?->isEnabled());
        $menus->setActive((int) $child->id(), true);
        $menus->setSortOrder((int) $child->id(), 30);
        self::assertSame(30, $menus->findById((int) $child->id())?->sortOrder());
        self::assertCount(count($menus->all()), array_unique(array_map(static fn (MenuItem $m): ?int => $m->id(), $menus->all())));

        self::assertTrue($menus->delete((int) $child->id()));
        self::assertTrue($menus->delete((int) $heading->id()));
        self::assertNull($menus->findById((int) $heading->id()));
    }

    public function testAdminCancelStopsAJobInProgressAndTheAuditLogNamesIt(): void
    {
        $requests = new ServiceRequestRepository($this->db());
        $audit = new AuditLogRepository($this->db());
        $admin = (int) (new UserRepository($this->db()))->findByEmail('admin@homefix.com', User::ROLE_ADMIN)?->id();
        $id = $this->requestIdByTitle('Repaint living room walls');
        self::assertSame('in_progress', $requests->findById($id)?->status());

        self::assertFalse($requests->cancel($id, $admin, 'Customer path'), 'Default statuses exclude in_progress');
        self::assertTrue($requests->cancel($id, $admin, 'Unsafe work reported', ['pending', 'accepted', 'in_progress']));
        $cancelled = $requests->findById($id);
        self::assertSame('cancelled', $cancelled?->status());
        self::assertSame('Unsafe work reported', $cancelled?->cancelReason());

        $listed = $requests->allForAdmin('cancelled');
        self::assertContains($id, array_map(static fn ($r) => $r->id(), $listed));
        self::assertNotNull($listed[0]->customerName());

        $audit->record(new AuditLog(null, $admin, AuditLog::REQUEST_CANCEL, AuditLog::TARGET_REQUEST, $id, 'Unsafe work reported'));
        $latest = $audit->latest(5, AuditLog::REQUEST_CANCEL)[0];
        self::assertSame($id, $latest->targetId());
        self::assertSame('HomeFix Admin', $latest->adminName());
        self::assertStringContainsString('Repaint living room walls', $latest->targetLabel());
        self::assertSame([], $audit->latest(5, 'no.such.action'));
    }

    public function testHidingAReviewKeepsTheRatingAggregate(): void
    {
        $reviews = new ReviewRepository($this->db());
        $admin = (int) (new UserRepository($this->db()))->findByEmail('admin@homefix.com', User::ROLE_ADMIN)?->id();
        $visible = array_values(array_filter($reviews->allForAdmin(), static fn (Review $r): bool => !$r->isHidden()))[0];
        $technician = $visible->technicianId();
        $before = self::$pdo->query('SELECT rating_avg, rating_count FROM technician_profiles WHERE user_id = ' . $technician)->fetch();

        self::assertNotNull($visible->requestTitle());
        self::assertTrue($reviews->setHidden((int) $visible->id(), true, $admin));
        self::assertFalse($reviews->setHidden((int) $visible->id(), true, $admin), 'Already hidden');
        self::assertTrue($reviews->findById((int) $visible->id())?->isHidden());
        $after = self::$pdo->query('SELECT rating_avg, rating_count FROM technician_profiles WHERE user_id = ' . $technician)->fetch();
        self::assertSame($before, $after, 'D5: hidden reviews still count');

        self::assertTrue($reviews->setHidden((int) $visible->id(), false, null));
        self::assertNull(self::$pdo->query('SELECT hidden_by FROM reviews WHERE id = ' . (int) $visible->id())->fetchColumn() ?: null);
    }

    public function testNotificationHistoryPagesAndFindIsOwnerOnly(): void
    {
        $notifications = new NotificationRepository($this->db());
        $users = new UserRepository($this->db());
        $omar = (int) $users->findByEmail('omar.youssef@example.com', User::ROLE_CUSTOMER)?->id();
        $sara = (int) $users->findByEmail('sara.ahmed@example.com', User::ROLE_CUSTOMER)?->id();

        $before = $notifications->countForUser($omar);
        for ($i = 1; $i <= 3; $i++) {
            $notifications->create($omar, 'History item ' . $i, '/customer/requests');
        }
        self::assertSame($before + 3, $notifications->countForUser($omar));

        $page = $notifications->pageForUser($omar, 2, 0);
        self::assertCount(2, $page);
        self::assertSame('History item 3', $page[0]->message());
        self::assertSame('History item 1', $notifications->pageForUser($omar, 2, 2)[0]->message());

        $id = (int) $page[0]->id();
        self::assertNotNull($notifications->findForUser($id, $omar));
        self::assertNull($notifications->findForUser($id, $sara), 'another user cannot load it');
    }

    public function testPublicLandingFiguresMatchTheData(): void
    {
        $public = (new StatsRepository($this->db()))->forPublic();
        $expected = self::$pdo->query(
            "SELECT (SELECT COUNT(*) FROM technician_profiles tp JOIN users u ON u.id = tp.user_id WHERE tp.is_verified = 1 AND u.status = 'active') AS v,
                    (SELECT COUNT(*) FROM reviews) AS r, (SELECT ROUND(AVG(rating), 1) FROM reviews) AS a"
        )->fetch();

        self::assertSame((int) $expected['v'], $public['verified_technicians']);
        self::assertSame((int) $expected['r'], $public['reviews']);
        self::assertGreaterThan(0, $public['reviews'], 'the demo seed has reviews');
        self::assertEqualsWithDelta((float) $expected['a'], (float) $public['average_rating'], 0.001);
    }
}
