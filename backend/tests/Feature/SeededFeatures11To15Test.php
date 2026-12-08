<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeededFeatures11To15Test extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_users_can_load_all_feature_11_to_15_pages(): void
    {
        Storage::fake('local');
        $this->seed();

        $supplier = User::query()->where('email', 'supplier@inventory.test')->firstOrFail();
        $manager = User::query()->where('email', 'manager@inventory.test')->firstOrFail();

        $this->actingAs($supplier)
            ->get(route('supplier.documents'))
            ->assertOk()
            ->assertSee('INV-2026-0042.txt')
            ->assertSee('Mill-Test-Certificate.txt');

        $this->actingAs($supplier)
            ->get(route('supplier.profile'))
            ->assertOk()
            ->assertSee('Dhaka Textile Supply')
            ->assertDontSee('Global Steel Suppliers');

        $this->actingAs($manager)
            ->get(route('manager.schedules'))
            ->assertOk()
            ->assertSee('Warehouse Staff')
            ->assertSee('RCV-01');

        $this->actingAs($manager)
            ->get(route('manager.workflows'))
            ->assertOk()
            ->assertSee('Morning Receiving Check')
            ->assertSee('Reconcile Aisle 1 cycle count')
            ->assertSee('Overdue');

        $this->actingAs($manager)
            ->get(route('manager.reports'))
            ->assertOk()
            ->assertSee('Inventory Turnover');
    }
}
