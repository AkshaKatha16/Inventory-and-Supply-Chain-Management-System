<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_can_view_and_update_only_own_profile(): void
    {
        $userA = User::factory()->create(['role' => UserRole::Supplier]);
        $userB = User::factory()->create(['role' => UserRole::Supplier]);

        $supplierA = Supplier::query()->create(['user_id' => $userA->id, 'company_name' => 'Alpha Co', 'contact_name' => 'A', 'email' => 'a@alpha.test']);
        $supplierB = Supplier::query()->create(['user_id' => $userB->id, 'company_name' => 'Beta Co', 'contact_name' => 'B', 'email' => 'b@beta.test']);

        $this->actingAs($userA)
            ->get(route('supplier.profile'))
            ->assertOk()
            ->assertSee('Alpha Co')
            ->assertDontSee('Beta Co');

        $this->actingAs($userA)
            ->put(route('supplier.profile.update'), [
                'company_name' => 'Alpha Industries',
                'contact_name' => 'Alice',
                'email' => 'alice@alpha.test',
                'phone' => '01700000000',
                'address' => 'Dhaka',
                'tax_id' => 'TIN-1',
            ])
            ->assertRedirect(route('supplier.profile'));

        $this->assertDatabaseHas('suppliers', ['id' => $supplierA->id, 'company_name' => 'Alpha Industries', 'tax_id' => 'TIN-1']);
        $this->assertDatabaseHas('suppliers', ['id' => $supplierB->id, 'company_name' => 'Beta Co']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $userA->id, 'action' => 'supplier_profile.updated']);
    }

    public function test_profile_validates_input_and_blocks_other_roles(): void
    {
        $user = User::factory()->create(['role' => UserRole::Supplier]);
        Supplier::query()->create(['user_id' => $user->id, 'company_name' => 'Alpha Co', 'contact_name' => 'A', 'email' => 'a@alpha.test']);

        $this->actingAs($user)
            ->put(route('supplier.profile.update'), ['company_name' => '', 'contact_name' => '', 'email' => 'not-an-email'])
            ->assertSessionHasErrors(['company_name', 'contact_name', 'email']);

        $manager = User::factory()->create(['role' => UserRole::WarehouseManager]);
        $this->actingAs($manager)->get(route('supplier.profile'))->assertForbidden();
    }
}
