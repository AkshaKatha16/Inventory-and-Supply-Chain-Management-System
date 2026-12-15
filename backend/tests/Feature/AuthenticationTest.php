<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Sign in to the desk');
    }

    public function test_active_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@inventory.test',
            'role' => UserRole::WarehouseStaff,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard.staff'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@inventory.test',
            'status' => User::STATUS_INACTIVE,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[DataProvider('dashboards')]
    public function test_each_role_sees_only_its_dashboard(UserRole $role, string $route, string $heading): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route($route))
            ->assertOk()
            ->assertSee($heading);

        $this->actingAs($user)
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: UserRole, 1: string, 2: string}>
     */
    public static function dashboards(): array
    {
        return [
            'staff' => [UserRole::WarehouseStaff, 'dashboard.staff', 'Floor desk'],
            'logistics' => [UserRole::LogisticsCoordinator, 'dashboard.logistics', 'Dispatch desk'],
            'supplier' => [UserRole::Supplier, 'dashboard.supplier', 'Supplier desk'],
            'manager' => [UserRole::WarehouseManager, 'dashboard.manager', 'Supervisor desk'],
        ];
    }

    public function test_administrator_can_open_the_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrator]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('Administration desk');

        $this->actingAs($admin)
            ->get(route('dashboard.staff'))
            ->assertForbidden();
    }
}
