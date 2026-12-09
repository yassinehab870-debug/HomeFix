<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Factories\UserFactory;
use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UserFactoryTest extends TestCase
{
    public function testBuildsEachRoleWithTheRightProfile(): void
    {
        $factory = new UserFactory();
        $base = ['full_name' => ' Sara Ahmed ', 'email' => ' SARA@EXAMPLE.COM ', 'phone' => '01001234567', 'password' => 'Demo@1234'];

        [$customer, $cp] = $factory->make('customer', $base + ['address' => 'Maadi']);
        [$tech, $tp] = $factory->make('technician', $base + ['category_id' => '3', 'experience_years' => '7']);
        [$admin, $ap] = $factory->make('admin', $base);

        self::assertInstanceOf(CustomerProfile::class, $cp);
        self::assertInstanceOf(TechnicianProfile::class, $tp);
        self::assertNull($ap);
        self::assertSame('sara@example.com', $customer->email());
        self::assertSame('Sara Ahmed', $customer->fullName());
        self::assertSame(3, $tp->categoryId());
        self::assertSame(7, $tp->experienceYears());
        self::assertNull($admin->phone(), 'Admins have no phone (D12)');
        self::assertSame(User::ROLE_TECHNICIAN, $tech->roleId());
        self::assertTrue(password_verify('Demo@1234', $customer->passwordHash()));
    }

    public function testUnknownRoleIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new UserFactory())->make('superuser', ['full_name' => 'x', 'email' => 'x', 'password' => 'x']);
    }

    public function testUserModelHelpers(): void
    {
        $user = new User(5, User::ROLE_TECHNICIAN, 'mahmoud elSayed', 'm@example.com', null, 'h', User::STATUS_SUSPENDED);

        self::assertSame('technician', $user->role());
        self::assertSame('/technician/dashboard', $user->homePath());
        self::assertSame('M', $user->initial());
        self::assertSame('mahmoud', $user->firstName());
        self::assertFalse($user->isActive());
        self::assertSame(2, User::roleIdFromName('technician'));
        self::assertSame('technician', $user->toArray()['role']);
    }

    public function testRatingLabelShowsNewWithoutReviews(): void
    {
        self::assertSame('New', (new TechnicianProfile(1, 1))->ratingLabel());
        self::assertSame('4.50', (new TechnicianProfile(1, 1, null, null, 0, null, true, 4.5, 2))->ratingLabel());
    }
}
