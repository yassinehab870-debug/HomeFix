<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Events\AdminActionPerformed;
use App\Events\EventDispatcher;
use App\Events\TechnicianRegistered;
use App\Factories\AdminFactory;
use App\Factories\CustomerFactory;
use App\Factories\TechnicianFactory;
use App\Factories\UserFactory;
use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\CategoryRepositoryInterface;
use App\Repositories\UserRepositoryInterface;
use App\Support\Text;

/**
 * Account registration and self-service profile management (FR-1.1–1.4, 1.7, 1.12).
 * All input is validated here and a ValidationException carries per-field messages.
 */
final class UserService
{
    public const EMAIL_TAKEN = 'This email is already registered on the platform.';
    public const PHONE_TAKEN = 'This phone number is already registered.';

    private UploadService $idUploads;

    public function __construct(
        private UserRepositoryInterface $users,
        private CategoryRepositoryInterface $categories,
        private CustomerFactory $customerFactory,
        private TechnicianFactory $technicianFactory,
        private AdminFactory $adminFactory,
        private EventDispatcher $events,
        ?UploadService $idUploads = null
    ) {
        $this->idUploads = $idUploads ?? new UploadService(BASE_PATH . '/uploads/technician-ids');
    }

    /** @param array<string, mixed> $input */
    public function registerCustomer(array $input): User
    {
        $this->validate($input, $this->accountRules(User::ROLE_CUSTOMER) + [
            'address' => 'required|max_length:255',
        ]);

        return $this->create($this->customerFactory, $input);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files raw $_FILES
     */
    public function registerTechnician(array $input, array $files = []): User
    {
        $categoryRule = fn ($value): ?string => $this->categories->findActive((int) $value) === null
            ? 'Please select a valid specialty from the list.' : null;
        $idPhotoRules = [
            'nullable',
            'max_files:' . UploadService::MAX_ID_FILES,
            'image',
            'max_file_size:' . UploadService::MAX_KB,
        ];
        $this->validate($input, $this->accountRules(User::ROLE_TECHNICIAN) + $this->technicianDetailRules() + [
            'category_id' => ['required', 'integer', $categoryRule],
            'id_photos'   => $idPhotoRules,
        ], [], $files);

        $idPhotos = Validator::normalizeFiles($files['id_photos'] ?? null);
        $stored = $idPhotos === [] ? [] : $this->idUploads->store($idPhotos);

        try {
            $input['id_front_path'] = $stored[0]['file_path'] ?? null;
            $input['id_back_path'] = $stored[1]['file_path'] ?? null;
            $technician = $this->create($this->technicianFactory, $input);
        } catch (\Throwable $e) {
            $this->idUploads->delete(array_column($stored, 'file_path'));
            throw $e;
        }

        $this->events->dispatch(new TechnicianRegistered(
            $technician,
            $this->categories->findActive((int) $input['category_id'])?->name() ?? 'no specialty',
            $this->users->admins()
        ));

        return $technician;
    }

    /**
     * FR-1.12: only an existing admin can call this (route is behind role:admin). Audited.
     *
     * @param array<string, mixed> $input
     */
    public function createAdmin(User $createdBy, array $input): User
    {
        $this->validate($input, $this->accountRules(User::ROLE_ADMIN));

        $admin = $this->create($this->adminFactory, $input);
        $this->events->dispatch(new AdminActionPerformed(
            $createdBy,
            AuditLog::ADMIN_CREATE,
            AuditLog::TARGET_USER,
            $admin->id()
        ));

        return $admin;
    }

    /** @return User[] FR-4.3: administrator accounts for the Administrators page */
    public function admins(): array
    {
        return $this->users->admins();
    }

    /** @param array<string, mixed> $input */
    public function updateProfile(User $user, array $input): void
    {
        $this->validate($input, $this->profileRules($user));

        $id = (int) $user->id();
        $this->users->updateAccount(
            $id,
            trim((string) $input['full_name']),
            $user->roleId() === User::ROLE_ADMIN ? null : trim((string) $input['phone'])
        );
        $this->updateRoleProfile($user, $input);
    }

    /**
     * Profile rules: every role has a name, customers and technicians a phone, and each of
     * those two roles its own profile fields.
     *
     * @return array<string, mixed>
     */
    private function profileRules(User $user): array
    {
        $rules = ['full_name' => 'required|person_name'];
        if ($user->roleId() !== User::ROLE_ADMIN) {
            $rules['phone'] = $this->phoneRules($user->roleId(), $user->id());
        }
        if ($user->roleId() === User::ROLE_CUSTOMER) {
            $rules['address'] = 'required|max_length:255';
            $rules['district'] = 'nullable|max_length:100';
        }
        if ($user->roleId() === User::ROLE_TECHNICIAN) {
            $rules += $this->technicianDetailRules();
        }
        return $rules;
    }

    /** @param array<string, mixed> $input validated */
    private function updateRoleProfile(User $user, array $input): void
    {
        $id = (int) $user->id();
        if ($user->roleId() === User::ROLE_CUSTOMER) {
            $this->users->updateCustomerProfile($id, trim((string) $input['address']), Text::nullable($input['district'] ?? null));
        }
        if ($user->roleId() === User::ROLE_TECHNICIAN) {
            $this->users->updateTechnicianProfile(
                $id,
                Text::nullable($input['service_area'] ?? null),
                (int) ($input['experience_years'] ?? 0),
                Text::nullable($input['bio'] ?? null)
            );
        }
    }

    /** @param array<string, mixed> $input */
    public function changePassword(User $user, array $input): void
    {
        $this->validate($input, [
            'current_password' => ['required', static fn ($value): ?string => $user->verifyPassword((string) $value)
                ? null : 'Current password is incorrect.'],
            'password' => ['required', 'password', static fn ($value): ?string => $user->verifyPassword((string) $value)
                ? 'New password must be different from the current one.' : null],
            'confirm_password' => 'required|same:password',
        ], ['password' => 'New password']);

        $this->users->updatePassword((int) $user->id(), password_hash((string) $input['password'], PASSWORD_DEFAULT));
    }

    /** @param array<string, mixed> $input */
    private function create(UserFactory $factory, array $input): User
    {
        [$user, $profile] = $factory->make($input);
        return $this->users->create($user, $profile);
    }

    /** @return array<string, mixed> */
    private function accountRules(int $roleId): array
    {
        $rules = [
            'full_name' => 'required|person_name',
            // Unique across all roles for new accounts, as in Phase 1 (D16 keeps old duplicates valid).
            'email' => ['required', 'email', 'max_length:191', fn ($value): ?string => $this->users->emailTaken((string) $value)
                ? self::EMAIL_TAKEN : null],
        ];
        if ($roleId !== User::ROLE_ADMIN) {
            $rules['phone'] = $this->phoneRules($roleId);
        }
        $rules['password'] = 'required|password';
        $rules['confirm_password'] = 'required|same:password';

        return $rules;
    }

    /** @return array<int, mixed> */
    private function phoneRules(int $roleId, ?int $exceptUserId = null): array
    {
        return ['required', 'egyptian_phone', fn ($value): ?string => $this->users->phoneTaken((string) $value, $roleId, $exceptUserId)
            ? self::PHONE_TAKEN : null];
    }

    /** @return array<string, string> */
    private function technicianDetailRules(): array
    {
        return [
            'service_area'     => 'nullable|max_length:150',
            'experience_years' => 'nullable|integer|between:0,60',
            'bio'              => 'nullable|max_length:1000',
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $rules
     * @param array<string, string> $labels
     * @param array<string, mixed> $files
     */
    private function validate(array $input, array $rules, array $labels = [], array $files = []): void
    {
        Validator::make($input, $rules, $labels + [
            'experience_years' => 'Years of experience',
            'category_id'      => 'Specialty',
            'service_area'     => 'Service area',
            'id_photos'        => 'National ID photo',
        ], [
            'confirm_password.same' => 'Passwords do not match.',
        ], $files)->throwIfFailed();
    }

}
