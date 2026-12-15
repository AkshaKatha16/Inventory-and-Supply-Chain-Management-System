<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededFeaturesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_users_can_load_all_feature_6_to_10_pages(): void
    {
        $this->seed();

        $logistics = User::query()->where('email', 'logistics@inventory.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@inventory.test')->firstOrFail();
        $supplier = User::query()->where('email', 'supplier@inventory.test')->firstOrFail();

        $this->actingAs($logistics)
            ->get(route('logistics.notifications'))
            ->assertOk()
            ->assertSee('TRK-88210')
            ->assertSee('TRK-88211');

        $this->actingAs($staff)
            ->get(route('logistics.notifications'))
            ->assertOk()
            ->assertSee('TRK-88210');

        $this->actingAs($logistics)
            ->get(route('logistics.logs'))
            ->assertOk()
            ->assertSee('TRK-88205')
            ->assertSee('TRK-88210')
            ->assertSee('TRK-88211');

        $this->actingAs($logistics)
            ->get(route('logistics.vehicles'))
            ->assertOk()
            ->assertSee('TRK-1042')
            ->assertSee('VAN-2088')
            ->assertSee('FLT-3011');

        $this->actingAs($supplier)
            ->get(route('supplier.orders'))
            ->assertOk()
            ->assertSee('PO-9921')
            ->assertSee('PO-9925')
            ->assertDontSee('PO-9930');

        $this->actingAs($supplier)
            ->get(route('supplier.catalog'))
            ->assertOk()
            ->assertSee('SKU-1001')
            ->assertSee('SKU-1002')
            ->assertDontSee('SKU-1012');
    }
}
