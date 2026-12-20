<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Feature 17: administrator manages staff, supplier and management accounts.
 * Mirrors Administrator::manageAccount(user, action) in the class diagram.
 * Create / update / activate / deactivate are one feature (same actor, same entity).
 */
class AccountManagementService
{
    public const ACTION_CREATE = 'create';

    public const ACTION_UPDATE = 'update';

    public const ACTION_ACTIVATE = 'activate';

    public const ACTION_DEACTIVATE = 'deactivate';

    /** Roles that need a home warehouse to work. */
    public const WAREHOUSE_ROLES = [
        UserRole::WarehouseStaff,
        UserRole::LogisticsCoordinator,
        UserRole::WarehouseManager,
    ];

    /**
     * Roles an administrator may create or edit. Administrator accounts are not managed here.
     *
     * @return array<int, string>
     */
    public static function manageableRoleValues(): array
    {
        return [
            UserRole::WarehouseStaff->value,
            UserRole::LogisticsCoordinator->value,
            UserRole::WarehouseManager->value,
            UserRole::Supplier->value,
        ];
    }

    /**
     * @param  array{search?: string|null, role?: string|null, status?: string|null}  $filters
     * @return array{accounts: \Illuminate\Support\Collection<int, User>, summary: array<string, int>}
     */
    public function getOverview(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $role = (string) ($filters['role'] ?? '');
        $status = (string) ($filters['status'] ?? '');

        $accounts = User::query()
            ->with(['warehouse', 'supplier'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(UserRole::tryFrom($role) !== null, fn ($q) => $q->where('role', $role))
            ->when(in_array($status, [User::STATUS_ACTIVE, User::STATUS_INACTIVE], true), fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->limit(200)
            ->get();

        return [
            'accounts' => $accounts,
            'summary' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('status', User::STATUS_ACTIVE)->count(),
                'inactive' => User::query()->where('status', User::STATUS_INACTIVE)->count(),
                'suppliers' => User::query()->where('role', UserRole::Supplier->value)->count(),
            ],
        ];
    }

    /**
     * Administrator::manageAccount(user, action). `$user` is null only for the create action.
     *
     * @param  array<string, mixed>  $data
     */
    public function manageAccount(?User $user, string $action, User $actor, array $data = [], ?string $ipAddress = null): User
    {
        return match ($action) {
            self::ACTION_CREATE => $this->createAccount($data, $actor, $ipAddress),
            self::ACTION_UPDATE => $this->updateAccount($this->requireUser($user), $data, $actor, $ipAddress),
            self::ACTION_ACTIVATE => $this->setStatus($this->requireUser($user), User::STATUS_ACTIVE, $actor, $ipAddress),
            self::ACTION_DEACTIVATE => $this->setStatus($this->requireUser($user), User::STATUS_INACTIVE, $actor, $ipAddress),
            default => throw ValidationException::withMessages(['action' => "Unknown account action: {$action}"]),
        };
    }

    private function requireUser(?User $user): User
    {
        return $user ?? throw ValidationException::withMessages(['user' => 'An account is required for this action.']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createAccount(array $data, User $actor, ?string $ipAddress = null): User
    {
        $role = UserRole::from($data['role']);

        return DB::transaction(function () use ($data, $role, $actor, $ipAddress): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => $role,
                'status' => User::STATUS_ACTIVE,
                'warehouse_id' => $this->needsWarehouse($role) ? ($data['warehouse_id'] ?? null) : null,
                'password' => $data['password'],
            ]);

            if ($role === UserRole::Supplier) {
                Supplier::query()->create([
                    'user_id' => $user->id,
                    'company_name' => $data['company_name'],
                    'contact_name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $data['address'] ?? null,
                    'tax_id' => $data['tax_id'] ?? null,
                ]);
            }

            $this->log($actor, 'account.created', "Created {$role->label()} account for {$user->email}.", $user, $ipAddress);

            return $user->load(['warehouse', 'supplier']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateAccount(User $target, array $data, User $actor, ?string $ipAddress = null): User
    {
        $this->assertManageable($target, $actor);

        $newRole = UserRole::from($data['role']);

        if (($target->role === UserRole::Supplier) !== ($newRole === UserRole::Supplier)) {
            throw ValidationException::withMessages(['role' => 'Supplier accounts cannot be converted to internal roles, or the other way around.']);
        }

        return DB::transaction(function () use ($target, $data, $newRole, $actor, $ipAddress): User {
            $target->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'role' => $newRole,
                'warehouse_id' => $this->needsWarehouse($newRole) ? ($data['warehouse_id'] ?? null) : null,
            ]);

            if (! empty($data['password'])) {
                $target->password = $data['password'];
            }

            $target->save();

            if ($newRole === UserRole::Supplier && $target->supplier !== null) {
                $target->supplier->fill(array_filter([
                    'company_name' => $data['company_name'] ?? null,
                    'contact_name' => $target->name,
                    'email' => $target->email,
                    'phone' => $target->phone,
                    'address' => $data['address'] ?? null,
                    'tax_id' => $data['tax_id'] ?? null,
                ], fn ($v) => $v !== null))->save();
            }

            $this->log($actor, 'account.updated', "Updated account {$target->email}.", $target, $ipAddress);

            return $target->fresh(['warehouse', 'supplier']);
        });
    }

    /**
     * Activate or deactivate an account. Deactivated users are blocked at login and
     * by EnsureUserHasRole, and any open session is removed.
     */
    private function setStatus(User $target, string $status, User $actor, ?string $ipAddress = null): User
    {
        $this->assertManageable($target, $actor);

        return DB::transaction(function () use ($target, $status, $actor, $ipAddress): User {
            $target->status = $status;
            $target->save();

            if ($status === User::STATUS_INACTIVE && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }

            $verb = $status === User::STATUS_ACTIVE ? 'activated' : 'deactivated';
            $this->log($actor, "account.{$verb}", "Account {$target->email} {$verb}.", $target, $ipAddress);

            return $target;
        });
    }

    private function needsWarehouse(UserRole $role): bool
    {
        return in_array($role, self::WAREHOUSE_ROLES, true);
    }

    private function assertManageable(User $target, User $actor): void
    {
        abort_if($target->role === UserRole::Administrator || $target->is($actor), 403, 'Administrator accounts cannot be changed here.');
    }

    private function log(User $actor, string $action, string $description, User $subject, ?string $ipAddress): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => User::class,
            'subject_id' => $subject->id,
            'ip_address' => $ipAddress,
        ]);
    }
}
