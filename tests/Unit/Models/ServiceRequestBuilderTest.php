<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Domain\RequestStatus;
use App\Domain\Urgency;
use App\Models\ServiceRequestBuilder;
use LogicException;
use PHPUnit\Framework\TestCase;

final class ServiceRequestBuilderTest extends TestCase
{
    public function testBuildsAPendingRequestFromOnlyTheStepsCalled(): void
    {
        $request = (new ServiceRequestBuilder())
            ->describedAs('Leaking tap', 'Water drips under the sink for two days now.')
            ->inCategory(1)
            ->forCustomer(7)
            ->at('Maadi, Cairo', 'Building 7, Floor 2')
            ->build();

        self::assertNull($request->id());
        self::assertSame(7, $request->customerId());
        self::assertSame(1, $request->categoryId());
        self::assertSame('Leaking tap', $request->title());
        self::assertSame(RequestStatus::PENDING, $request->status());
        self::assertSame(Urgency::FLEXIBLE, $request->urgency(), 'Default urgency when the step is skipped');
        self::assertNull($request->budget());
        self::assertSame('Maadi, Cairo', $request->district());
        self::assertSame('Building 7, Floor 2', $request->locationDetails());
    }

    public function testRefusesToBuildWithoutTheRequiredParts(): void
    {
        $this->expectException(LogicException::class);
        (new ServiceRequestBuilder())->forCustomer(7)->withBudget(300.0)->build();
    }
}
