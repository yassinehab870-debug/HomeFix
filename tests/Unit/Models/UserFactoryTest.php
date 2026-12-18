<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Factories\AdminFactory;
use App\Factories\CustomerFactory;
use App\Factories\TechnicianFactory;
use App\Factories\UserFactory;
use App\Models\CustomerProfile;
use App\Models\TechnicianProfile;
use App\Models\User;
use PHPUnit\Framework\TestCase;

final class UserFactoryTest extends TestCase
{
    public function testEachCreatorBuildsItsOwnProduct(): void
    {
        $base = ['full_name' => ' Sara Ahmed ', 'email' => ' SARA@EXAMPLE.COM ', 'phone' => '01001234567', 'password' => 'Demo@1234'];

        [$customer, $cp] = (new CustomerFactory())->make($base + ['address' => 'Maadi', 'district' => ' ']);
        [$tech, $tp] = (new TechnicianFactory())->make($base + ['category_id' => '3', 'experience_years' => '7', 'bio' => '']);
        [$admin, $ap] = (new AdminFactory())->make($base);

        self::assertInstanceOf(CustomerProfile::class, $cp);
        self::assertInstanceOf(TechnicianProfile::class, $tp);
        self::assertNull($ap, 'Admins have no profile');
        self::assertNull($cp->district(), 'Blank optional field becomes NULL');
        self::assertNull($tp->bio());
        self::assertSame(3, $tp->categoryId());
        self::assertSame(7, $tp->experienceYears());
        self::assertSame(User::ROLE_CUSTOMER, $customer->roleId());
        self::assertSame(User::ROLE_TECHNICIAN, $tech->roleId());
        self::assertSame(User::ROLE_ADMIN, $admin->roleId());
    }

    public function testSharedStepsLiveInTheCreatorAndPhoneIsOverriddenForAdmins(): void
    {
        $base = ['full_name' => ' Sara Ahmed ', 'email' => ' SARA@EXAMPLE.COM ', 'phone' => ' 01001234567 ', 'password' => 'Demo@1234'];

        /** @var UserFactory $factory */
        foreach ([new CustomerFactory(), new TechnicianFactory(), new AdminFactory()] as $factory) {
            [$user] = $factory->make($base);
            self::assertSame('sara@example.com', $user->email());
            self::assertSame('Sara Ahmed', $user->fullName());
            self::assertTrue(password_verify('Demo@1234', $user->passwordHash()));
            self::assertSame($factory instanceof AdminFactory ? null : '01001234567', $user->phone(), 'Admins have no phone (D12)');
        }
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

    public function testTechnicianFactoryPreservesIdPhotoPaths(): void
    {
        $base = [
            'full_name'   => 'Karim Adel',
            'email'       => 'karim@example.com',
            'phone'       => '01001234567',
            'password'    => 'Demo@1234',
            'category_id' => '2',
            'id_front_path' => str_repeat('a', 32) . '.jpg',
            'id_back_path'  => ' ',
        ];

        [, $tp] = (new TechnicianFactory())->make($base);
        self::assertInstanceOf(TechnicianProfile::class, $tp);
        self::assertSame(str_repeat('a', 32) . '.jpg', $tp->idFrontPath());
        self::assertNull($tp->idBackPath());
        self::assertSame([str_repeat('a', 32) . '.jpg'], $tp->idPhotoPaths());
    }
}
