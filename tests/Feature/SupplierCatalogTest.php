<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\SupplierCatalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_can_view_and_update_only_own_catalog_items(): void
    {
        $supplierUserA = User::factory()->create(['role' => UserRole::Supplier]);
        $supplierUserB = User::factory()->create(['role' => UserRole::Supplier]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff]);

        $supplierA = Supplier::query()->create([
            'user_id' => $supplierUserA->id,
            'company_name' => 'Supplier Alpha',
            'contact_name' => $supplierUserA->name,
            'email' => $supplierUserA->email,
        ]);

        $supplierB = Supplier::query()->create([
            'user_id' => $supplierUserB->id,
            'company_name' => 'Supplier Beta',
            'contact_name' => $supplierUserB->name,
            'email' => $supplierUserB->email,
        ]);

        $category = Category::query()->create(['name' => 'Hardware']);
        $itemA = Item::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-1001',
            'name' => 'Industrial Steel Pipe 2"',
            'unit' => 'lengths',
        ]);

        $itemB = Item::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-2002',
            'name' => 'Competitor Flange',
            'unit' => 'pcs',
        ]);

        $catalogA = SupplierCatalog::query()->create([
            'supplier_id' => $supplierA->id,
            'item_id' => $itemA->id,
            'unit_price' => 42.50,
            'lead_time_days' => 5,
            'available_quantity' => 600,
            'is_active' => true,
        ]);

        $catalogB = SupplierCatalog::query()->create([
            'supplier_id' => $supplierB->id,
            'item_id' => $itemB->id,
            'unit_price' => 15.00,
            'lead_time_days' => 3,
            'available_quantity' => 200,
            'is_active' => true,
        ]);

        $this->actingAs($supplierUserA)
            ->get(route('supplier.catalog'))
            ->assertOk()
            ->assertSee('SKU-1001')
            ->assertDontSee('SKU-2002');

        $this->actingAs($supplierUserA)
            ->put(route('supplier.catalog.update'), [
                'catalog_id' => $catalogA->id,
                'unit_price' => 46.75,
                'lead_time_days' => 4,
                'available_quantity' => 750,
                'is_active' => '0',
            ])
            ->assertRedirect(route('supplier.catalog'));

        $this->assertDatabaseHas('supplier_catalogs', [
            'id' => $catalogA->id,
            'unit_price' => 46.75,
            'lead_time_days' => 4,
            'available_quantity' => 750,
            'is_active' => 0,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $supplierUserA->id,
            'action' => 'supplier_catalog.updated',
        ]);

        // Cross-supplier catalog modification must be forbidden
        $this->actingAs($supplierUserA)
            ->put(route('supplier.catalog.update'), [
                'catalog_id' => $catalogB->id,
                'unit_price' => 1.00,
                'lead_time_days' => 1,
                'available_quantity' => 0,
                'is_active' => '0',
            ])
            ->assertForbidden();

        // Non-supplier roles must be forbidden
        $this->actingAs($staff)
            ->get(route('supplier.catalog'))
            ->assertForbidden();
    }

    public function test_catalog_update_validates_numeric_bounds(): void
    {
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Supplier Alpha',
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);
        $category = Category::query()->create(['name' => 'PPE']);
        $item = Item::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-1004',
            'name' => 'Safety Gloves (L)',
            'unit' => 'pairs',
        ]);
        $catalog = SupplierCatalog::query()->create([
            'supplier_id' => $supplier->id,
            'item_id' => $item->id,
            'unit_price' => 4.20,
            'lead_time_days' => 3,
            'available_quantity' => 1200,
            'is_active' => true,
        ]);

        $this->actingAs($supplierUser)
            ->put(route('supplier.catalog.update'), [
                'catalog_id' => $catalog->id,
                'unit_price' => -5,
                'lead_time_days' => -1,
                'available_quantity' => -10,
                'is_active' => 'invalid',
            ])
            ->assertSessionHasErrors(['unit_price', 'lead_time_days', 'available_quantity', 'is_active']);
    }
}
