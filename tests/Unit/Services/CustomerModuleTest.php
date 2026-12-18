<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\BusinessRuleException;
use App\Core\HttpException;
use App\Core\ValidationException;
use App\Domain\OfferStatus;
use App\Domain\RequestStatus;
use App\Models\User;
use App\Services\OfferService;
use App\Services\RequestService;
use App\Services\ReviewService;
use App\Services\UploadService;
use App\Sorting\OfferSorter;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCategoryRepository;
use Tests\Fakes\InMemoryNotificationRepository;
use Tests\Fakes\InMemoryOfferRepository;
use Tests\Fakes\InMemoryReviewRepository;
use Tests\Fakes\InMemoryServiceRequestRepository;
use Tests\Fakes\TestEvents;

/** FR-2.1–2.5: RequestService, OfferService and ReviewService on in-memory repositories. */
final class CustomerModuleTest extends TestCase
{
    private InMemoryOfferRepository $offerRepo;
    private InMemoryServiceRequestRepository $requestRepo;
    private InMemoryReviewRepository $reviewRepo;
    private InMemoryNotificationRepository $notifications;
    private RequestService $requests;
    private OfferService $offers;
    private ReviewService $reviews;
    private string $uploadDir;
    private User $sara;
    private User $omar;

    protected function setUp(): void
    {
        $this->offerRepo = new InMemoryOfferRepository();
        $this->requestRepo = new InMemoryServiceRequestRepository($this->offerRepo);
        $this->offerRepo->linkRequests($this->requestRepo);
        $this->reviewRepo = new InMemoryReviewRepository();
        $this->notifications = new InMemoryNotificationRepository();

        $this->uploadDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'homefix_uploads_' . bin2hex(random_bytes(4));
        mkdir($this->uploadDir);
        $uploads = new UploadService($this->uploadDir, static fn (string $from, string $to): bool => copy($from, $to));

        $events = TestEvents::dispatcher($this->notifications);
        $this->requests = new RequestService($this->requestRepo, $this->offerRepo, new FakeCategoryRepository(), $events, $uploads);
        $this->offers = new OfferService($this->offerRepo, $this->requests, $events, new OfferSorter());
        $this->reviews = new ReviewService($this->reviewRepo, $this->requests, $events);

        $this->sara = new User(1, User::ROLE_CUSTOMER, 'Sara Ahmed', 'sara@example.com', null, 'x');
        $this->omar = new User(2, User::ROLE_CUSTOMER, 'Omar Youssef', 'omar@example.com', null, 'x');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->uploadDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->uploadDir);
    }

    /** @return array<string, string> */
    private function input(array $overrides = []): array
    {
        return $overrides + [
            'title'            => 'Leaking kitchen sink',
            'category_id'      => '1',
            'urgency'          => 'Today',
            'description'      => 'Water drips under the sink for two days now.',
            'district'         => 'Maadi, Cairo',
            'location_details' => 'Building 7, Floor 2',
            'preferred_time'   => 'Evening',
            'budget_egp'       => '350',
        ];
    }

    /** Raw $_FILES entry with $count real PNG temp files (plus optional extra paths). */
    private function photos(int $count, array $extra = []): array
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $paths = $extra;
        for ($i = 0; $i < $count; $i++) {
            $path = tempnam(sys_get_temp_dir(), 'hfimg');
            file_put_contents($path, $png);
            $paths[] = $path;
        }
        return ['photos' => [
            'name' => array_map(static fn ($p) => basename($p) . '.png', $paths),
            'type' => array_fill(0, count($paths), 'image/png'),
            'tmp_name' => $paths,
            'error' => array_fill(0, count($paths), UPLOAD_ERR_OK),
            'size' => array_map('filesize', $paths),
        ]];
    }

    /** @return array<string, string> */
    private function errorsOf(callable $fn): array
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        self::fail('Expected ValidationException');
    }

    private function ruleError(callable $fn): string
    {
        try {
            $fn();
        } catch (BusinessRuleException $e) {
            return $e->getMessage();
        }
        self::fail('Expected BusinessRuleException');
    }

    // ----- FR-2.1 create / edit -----

    public function testCreatesPendingRequestWithStoredPhotos(): void
    {
        $request = $this->requests->create($this->sara, $this->input(['budget_egp' => '']), $this->photos(2));

        self::assertSame(RequestStatus::PENDING, $request->status());
        self::assertNull($request->budget(), 'Blank optional budget becomes NULL');
        self::assertSame('Maadi, Cairo', $request->district());
        self::assertSame('Building 7, Floor 2', $request->locationDetails());
        self::assertSame('Evening', $request->preferredTime());
        self::assertCount(2, $request->attachments());
        foreach ($request->attachments() as $photo) {
            self::assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $photo->filePath());
            self::assertFileExists($this->uploadDir . DIRECTORY_SEPARATOR . $photo->filePath());
        }
    }

    public function testRejectsEmptyDistrictLocationDetailsAndPreferredTime(): void
    {
        try {
            $this->requests->create($this->sara, $this->input([
                'title'            => 'Kept request title',
                'district'         => '   ',
                'location_details' => '',
                'preferred_time'   => '',
            ]));
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            self::assertSame('Governorate / District is required.', $errors['district']);
            self::assertSame('Exact address is required.', $errors['location_details']);
            self::assertSame('Preferred time is required.', $errors['preferred_time']);
            self::assertSame('Kept request title', $e->oldInput()['title']);
            self::assertSame([], $this->requestRepo->rows);
        }

        $created = $this->requests->create($this->sara, $this->input());
        $errors = $this->errorsOf(fn () => $this->requests->update($this->sara, (int) $created->id(), $this->input([
            'district'         => '',
            'location_details' => '',
            'preferred_time'   => '',
        ])));
        self::assertSame('Governorate / District is required.', $errors['district']);
        self::assertSame('Exact address is required.', $errors['location_details']);
        self::assertSame('Preferred time is required.', $errors['preferred_time']);
    }

    public function testValidationMessages(): void
    {
        $errors = $this->errorsOf(fn () => $this->requests->create($this->sara, $this->input([
            'title' => '', 'category_id' => '9', 'description' => 'short', 'urgency' => 'Whenever', 'budget_egp' => '100001',
        ])));

        self::assertSame('Problem title is required.', $errors['title']);
        self::assertSame('Please select a valid service category.', $errors['category_id']);
        self::assertSame('Description must be at least 20 characters.', $errors['description']);
        self::assertSame('Please select a valid urgency.', $errors['urgency']);
        self::assertSame('Budget must be between 0 and 100000.', $errors['budget_egp']);
        self::assertSame([], $this->requestRepo->rows);
    }

    public function testRejectsMoreThanThreePhotosAndNonImages(): void
    {
        $errors = $this->errorsOf(fn () => $this->requests->create($this->sara, $this->input(), $this->photos(4)));
        self::assertSame(RequestService::TOO_MANY_PHOTOS, $errors['photos']);

        $fake = tempnam(sys_get_temp_dir(), 'hftxt');
        file_put_contents($fake, '<?php echo "not an image";');
        $errors = $this->errorsOf(fn () => $this->requests->create($this->sara, $this->input(), $this->photos(0, [$fake])));
        self::assertSame('Only JPG, PNG or WebP images are allowed.', $errors['photos']);
        self::assertSame([], glob($this->uploadDir . DIRECTORY_SEPARATOR . '*'), 'Nothing stored');
    }

    public function testEditWhilePendingCanRemoveAndAddPhotosWithinTheLimit(): void
    {
        $request = $this->requests->create($this->sara, $this->input(), $this->photos(3));
        $first = $request->attachments()[0];

        $errors = $this->errorsOf(fn () => $this->requests->update($this->sara, (int) $request->id(), $this->input(), $this->photos(1)));
        self::assertSame(RequestService::TOO_MANY_PHOTOS, $errors['photos']);

        $updated = $this->requests->update($this->sara, (int) $request->id(), $this->input([
            'title' => 'Leaking sink (urgent)', 'remove_photos' => [(string) $first->id()],
        ]), $this->photos(1));

        self::assertSame('Leaking sink (urgent)', $updated->title());
        self::assertCount(3, $updated->attachments());
        self::assertFileDoesNotExist($this->uploadDir . DIRECTORY_SEPARATOR . $first->filePath());
    }

    public function testCannotEditOnceAssignedOrSomeoneElsesRequest(): void
    {
        $id = $this->requestRepo->seed(1, RequestStatus::ACCEPTED, 50);
        self::assertSame(RequestService::NOT_EDITABLE, $this->ruleError(fn () => $this->requests->update($this->sara, $id, $this->input())));

        $this->expectException(HttpException::class);
        $this->requests->update($this->omar, $id, $this->input());
    }

    // ----- FR-2.2 history -----

    public function testHistoryShowsOnlyOwnRequestsNewestFirst(): void
    {
        $a = $this->requestRepo->seed(1);
        $this->requestRepo->seed(2);
        $c = $this->requestRepo->seed(1);

        self::assertSame([$c, $a], array_map(static fn ($r) => $r->id(), $this->requests->history($this->sara)));
    }

    // ----- FR-2.3 offers -----

    public function testAcceptAssignsTechnicianRejectsOthersAndNotifies(): void
    {
        $id = $this->requestRepo->seed(1);
        $chosen = $this->offerRepo->add($id, 11, 400);
        $this->offerRepo->add($id, 12, 450);
        $this->offerRepo->add($id, 13, 500);

        $this->offers->accept($this->sara, $id, $chosen);

        $request = $this->requestRepo->findById($id);
        self::assertSame(RequestStatus::ACCEPTED, $request?->status());
        self::assertSame(11, $request?->assignedTechnicianId());
        self::assertSame(400.0, $request?->finalPrice());
        self::assertSame($chosen, $request?->acceptedOfferId());
        self::assertSame(
            [OfferStatus::ACCEPTED, OfferStatus::REJECTED, OfferStatus::REJECTED],
            array_column($this->offerRepo->rows, 'status')
        );
        self::assertSame([11, 12, 13], $this->notifications->recipients());
        self::assertStringContainsString('was accepted for 400 EGP', $this->notifications->sent[0]['message']);
    }

    public function testAcceptGuards(): void
    {
        $id = $this->requestRepo->seed(1);
        $other = $this->requestRepo->seed(1);
        $foreignOffer = $this->offerRepo->add($other, 11, 300);
        $unverified = $this->offerRepo->add($id, 12, 300, '1 hour', ['is_verified' => 0]);
        $suspended = $this->offerRepo->add($id, 13, 300, '1 hour', ['technician_status' => 'suspended']);
        $good = $this->offerRepo->add($id, 14, 300);

        self::assertSame(OfferService::OFFER_UNAVAILABLE, $this->ruleError(fn () => $this->offers->accept($this->sara, $id, $foreignOffer)));
        self::assertSame(OfferService::OFFER_UNAVAILABLE, $this->ruleError(fn () => $this->offers->accept($this->sara, $id, 999)));
        self::assertSame(OfferService::TECHNICIAN_UNAVAILABLE, $this->ruleError(fn () => $this->offers->accept($this->sara, $id, $unverified)));
        self::assertSame(OfferService::TECHNICIAN_UNAVAILABLE, $this->ruleError(fn () => $this->offers->accept($this->sara, $id, $suspended)));

        $this->offers->accept($this->sara, $id, $good);
        self::assertSame(OfferService::REQUEST_CLOSED, $this->ruleError(fn () => $this->offers->accept($this->sara, $id, $good)), 'Second accept refused');

        try {
            $this->offers->accept($this->omar, $other, $foreignOffer);
            self::fail('Expected 404 for another customer');
        } catch (HttpException $e) {
            self::assertSame(404, $e->statusCode());
        }
    }

    public function testOffersAreSortedWithTheChosenStrategy(): void
    {
        $id = $this->requestRepo->seed(1);
        $this->offerRepo->add($id, 11, 500, '1 hour', ['rating_avg' => 4.9]);
        $this->offerRepo->add($id, 12, 300, '2 days', ['rating_avg' => 3.0]);
        $request = $this->requestRepo->findById($id);

        $names = static fn (array $offers): array => array_map(static fn ($o) => $o->technicianId(), $offers);
        self::assertSame([12, 11], $names($this->offers->forRequest($request, 'price')));
        self::assertSame([11, 12], $names($this->offers->forRequest($request, 'rating')));
        self::assertSame([11, 12], $names($this->offers->forRequest($request, 'eta')));
    }

    // ----- FR-2.5 cancel -----

    public function testCancelWhilePendingClosesOffersAndNotifiesTechnicians(): void
    {
        $id = $this->requestRepo->seed(1);
        $this->offerRepo->add($id, 11, 300);
        $this->offerRepo->add($id, 12, 350);

        $this->requests->cancel($this->sara, $id, '  Fixed it myself  ');

        self::assertSame(RequestStatus::CANCELLED, $this->requestRepo->rows[$id]['status']);
        self::assertSame('Fixed it myself', $this->requestRepo->rows[$id]['cancel_reason']);
        self::assertSame([OfferStatus::REJECTED, OfferStatus::REJECTED], array_column($this->offerRepo->rows, 'status'));
        self::assertSame([11, 12], $this->notifications->recipients());
    }

    public function testCancelAfterAcceptNotifiesAssignedTechnicianButNotOnceWorkStarted(): void
    {
        $id = $this->requestRepo->seed(1, RequestStatus::ACCEPTED, 11);
        $this->requests->cancel($this->sara, $id);
        self::assertSame([11], $this->notifications->recipients());
        self::assertStringContainsString('removed from your schedule', $this->notifications->sent[0]['message']);

        $started = $this->requestRepo->seed(1, RequestStatus::IN_PROGRESS, 11);
        self::assertSame(RequestService::NOT_CANCELLABLE, $this->ruleError(fn () => $this->requests->cancel($this->sara, $started)));
    }

    // ----- FR-2.4 reviews -----

    public function testReviewOnlyForCompletedJobsThenEditable(): void
    {
        $open = $this->requestRepo->seed(1);
        self::assertSame(ReviewService::NOT_COMPLETED, $this->ruleError(fn () => $this->reviews->submit($this->sara, $open, ['rating' => '5'])));

        $done = $this->requestRepo->seed(1, RequestStatus::COMPLETED, 11);
        self::assertSame('Please select a rating.', $this->errorsOf(fn () => $this->reviews->submit($this->sara, $done, ['rating' => '0']))['rating']);

        self::assertTrue($this->reviews->submit($this->sara, $done, ['rating' => '4', 'comment' => '  Good job  ']));
        self::assertFalse($this->reviews->submit($this->sara, $done, ['rating' => '5', 'comment' => '']));

        $review = $this->reviewRepo->findByRequest($done);
        self::assertSame(5, $review?->rating());
        self::assertNull($review?->comment());
        self::assertCount(1, $this->reviewRepo->reviews, 'Still one review per request');
        self::assertSame([11], $this->notifications->recipients(), 'Technician notified once, on the new review');
    }

    public function testCannotReviewSomeoneElsesJob(): void
    {
        $done = $this->requestRepo->seed(1, RequestStatus::COMPLETED, 11);
        $this->expectException(HttpException::class);
        $this->reviews->submit($this->omar, $done, ['rating' => '5']);
    }
}
