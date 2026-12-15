<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_sees_only_own_purchase_orders_and_can_acknowledge(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager]);
        $supplierUserA = User::factory()->create(['role' => UserRole::Supplier]);
        $supplierUserB = User::factory()->create(['role' => UserRole::Supplier]);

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

        $warehouse = Warehouse::query()->create([
            'name' => 'Central Warehouse',
            'code' => 'WH-01',
            'capacity' => 1000,
        ]);

        $category = Category::query()->create(['name' => 'Hardware']);
        $item = Item::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-1001',
            'name' => 'Industrial Steel Pipe 2"',
            'unit' => 'lengths',
        ]);

        $poA = PurchaseOrder::query()->create([
            'po_number' => 'PO-9921',
            'supplier_id' => $supplierA->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(),
            'expected_at' => now()->addDays(2),
        ]);

        PurchaseOrderItem::query()->create([
            'purchase_order_id' => $poA->id,
            'item_id' => $item->id,
            'quantity' => 150,
            'unit_price' => 42.50,
            'specification' => 'Schedule 40 galvanized carbon steel.',
        ]);

        $poB = PurchaseOrder::query()->create([
            'po_number' => 'PO-9999',
            'supplier_id' => $supplierB->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(),
        ]);

        $this->actingAs($supplierUserA)
            ->get(route('supplier.orders'))
            ->assertOk()
            ->assertSee('PO-9921')
            ->assertSee('Schedule 40 galvanized carbon steel.')
            ->assertDontSee('PO-9999');

        $this->actingAs($supplierUserA)
            ->post(route('supplier.orders.acknowledge', ['id' => $poA->id]))
            ->assertRedirect(route('supplier.orders'));

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $poA->id,
            'status' => PurchaseOrder::STATUS_ACKNOWLEDGED,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $supplierUserA->id,
            'action' => 'purchase_order.acknowledged',
        ]);

        // Cross-supplier access must be forbidden
        $this->actingAs($supplierUserA)
            ->post(route('supplier.orders.acknowledge', ['id' => $poB->id]))
            ->assertForbidden();

        // Non-supplier roles must be forbidden
        $this->actingAs($manager)
            ->get(route('supplier.orders'))
            ->assertForbidden();
    }

    public function test_supplier_does_not_see_draft_or_cancelled_orders(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Supplier Alpha',
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);
        $warehouse = Warehouse::query()->create(['name' => 'Central Warehouse', 'code' => 'WH-01', 'capacity' => 1000]);

        foreach ([
            'PO-DRAFT' => PurchaseOrder::STATUS_DRAFT,
            'PO-CANCELLED' => PurchaseOrder::STATUS_CANCELLED,
            'PO-ISSUED' => PurchaseOrder::STATUS_ISSUED,
            'PO-RECEIVED' => PurchaseOrder::STATUS_RECEIVED,
        ] as $number => $status) {
            PurchaseOrder::query()->create([
                'po_number' => $number,
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'created_by' => $manager->id,
                'status' => $status,
                'ordered_at' => now()->subDay(),
            ]);
        }

        $this->actingAs($supplierUser)
            ->get(route('supplier.orders'))
            ->assertOk()
            ->assertSee('PO-ISSUED')
            ->assertSee('PO-RECEIVED')
            ->assertDontSee('PO-DRAFT')
            ->assertDontSee('PO-CANCELLED');
    }
}
