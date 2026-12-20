<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesSupplyChainData;
use Tests\TestCase;

class F17AccountsTest extends TestCase
{
    use CreatesSupplyChainData;
    use RefreshDatabase;

    // ---------- F17 ----------
    public function test_admin_creates_supplier_account_and_deactivates_user(): void
    {
        $admin = $this->user(UserRole::Administrator);

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'name' => 'New Supplier', 'email' => 'ns@inventory.test', 'role' => 'supplier',
            'password' => 'secret123', 'company_name' => 'NS Traders',
        ])->assertRedirect(route('admin.accounts'));

        $user = User::query()->where('email', 'ns@inventory.test')->firstOrFail();
        $this->assertDatabaseHas('suppliers', ['user_id' => $user->id, 'company_name' => 'NS Traders']);

        $this->actingAs($admin)->patch(route('admin.accounts.status', $user), ['status' => 'inactive'])->assertRedirect(route('admin.accounts'));
        $this->assertSame('inactive', $user->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'account.deactivated']);
    }

    public function test_staff_account_requires_warehouse_and_admins_are_protected(): void
    {
        $admin = $this->user(UserRole::Administrator);
        $otherAdmin = $this->user(UserRole::Administrator);

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'name' => 'S', 'email' => 's@inventory.test', 'role' => 'warehouse_staff', 'password' => 'secret123',
        ])->assertSessionHasErrors('warehouse_id');

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'name' => 'A', 'email' => 'a@inventory.test', 'role' => 'administrator', 'password' => 'secret123',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->patch(route('admin.accounts.status', $otherAdmin), ['status' => 'inactive'])->assertForbidden();
    }

    public function test_non_admin_cannot_open_admin_pages(): void
    {
        $manager = $this->user(UserRole::WarehouseManager, $this->warehouse());

        foreach (['admin.accounts', 'admin.activity', 'admin.expenses', 'admin.broadcasts'] as $route) {
            $this->actingAs($manager)->get(route($route))->assertForbidden();
        }
    }
}
