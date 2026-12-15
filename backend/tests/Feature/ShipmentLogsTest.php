<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_roles_can_view_and_filter_shipment_performance_logs(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);

        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Apex Packaging Ltd.',
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);

        $warehouse = Warehouse::query()->create([
            'name' => 'Central Warehouse',
            'code' => 'WH-01',
            'capacity' => 1000,
        ]);

        $category = Category::query()->create(['name' => 'Packaging']);
        $item = Item::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-1002',
            'name' => 'Cardboard Box (Large)',
            'unit' => 'units',
        ]);

        $poDelivered = PurchaseOrder::query()->create([
            'po_number' => 'PO-9919',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id,
            'status' => PurchaseOrder::STATUS_RECEIVED,
            'ordered_at' => now()->subDays(5),
        ]);

        PurchaseOrderItem::query()->create([
            'purchase_order_id' => $poDelivered->id,
            'item_id' => $item->id,
            'quantity' => 1200,
            'unit_price' => 1.85,
        ]);

        $deliveredShipment = Shipment::query()->create([
            'purchase_order_id' => $poDelivered->id,
            'coordinator_id' => $coordinator->id,
            'tracking_number' => 'TRK-88208',
            'carrier' => 'MetroFreight',
            'status' => Shipment::STATUS_DELIVERED,
            'dispatched_at' => now()->subDays(3),
            'eta' => now()->subDay(),
            'delivered_at' => now()->subDay()->subHours(2),
        ]);

        ShipmentLog::query()->create([
            'shipment_id' => $deliveredShipment->id,
            'user_id' => $coordinator->id,
            'status' => Shipment::STATUS_DELIVERED,
            'message' => 'Delivered ahead of schedule.',
            'recorded_at' => now()->subDay()->subHours(2),
        ]);

        $poActive = PurchaseOrder::query()->create([
            'po_number' => 'PO-9921',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(),
        ]);

        PurchaseOrderItem::query()->create([
            'purchase_order_id' => $poActive->id,
            'item_id' => $item->id,
            'quantity' => 500,
            'unit_price' => 1.85,
        ]);

        Shipment::query()->create([
            'purchase_order_id' => $poActive->id,
            'coordinator_id' => $coordinator->id,
            'tracking_number' => 'TRK-88210',
            'carrier' => 'HeavyLine Logistics',
            'status' => Shipment::STATUS_DELAYED,
            'dispatched_at' => now()->subHours(10),
            'eta' => now()->subHours(2),
        ]);

        $this->actingAs($coordinator)
            ->get(route('logistics.logs'))
            ->assertOk()
            ->assertSee('TRK-88208')
            ->assertSee('TRK-88210')
            ->assertSee('On Time')
            ->assertSee('Delivered ahead of schedule.');

        $this->actingAs($coordinator)
            ->get(route('logistics.logs', ['scope' => 'previous']))
            ->assertOk()
            ->assertSee('TRK-88208')
            ->assertDontSee('TRK-88210');

        $this->actingAs($manager)
            ->get(route('logistics.logs'))
            ->assertOk();

        $this->actingAs($supplierUser)
            ->get(route('logistics.logs'))
            ->assertForbidden();
    }

    public function test_pending_and_cancelled_shipments_are_not_listed_even_with_logs(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Apex Packaging Ltd.',
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);
        $warehouse = Warehouse::query()->create(['name' => 'Central Warehouse', 'code' => 'WH-01', 'capacity' => 1000]);
        $po = PurchaseOrder::query()->create([
            'po_number' => 'PO-7001',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $coordinator->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(),
        ]);

        foreach ([
            'TRK-PENDING' => Shipment::STATUS_PENDING,
            'TRK-CANCELLED' => Shipment::STATUS_CANCELLED,
            'TRK-LIVE' => Shipment::STATUS_IN_TRANSIT,
        ] as $tracking => $status) {
            $shipment = Shipment::query()->create([
                'purchase_order_id' => $po->id,
                'coordinator_id' => $coordinator->id,
                'tracking_number' => $tracking,
                'status' => $status,
                'dispatched_at' => now()->subHours(2),
            ]);

            ShipmentLog::query()->create([
                'shipment_id' => $shipment->id,
                'user_id' => $coordinator->id,
                'status' => $status,
                'message' => 'Logged entry.',
                'recorded_at' => now(),
            ]);
        }

        $this->actingAs($coordinator)
            ->get(route('logistics.logs'))
            ->assertOk()
            ->assertSee('TRK-LIVE')
            ->assertDontSee('TRK-PENDING')
            ->assertDontSee('TRK-CANCELLED');
    }
}
