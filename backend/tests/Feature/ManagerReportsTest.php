<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ManagerReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_turnover_ratio_is_calculated_from_issues_and_average_stock(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'WH-1', 'name' => 'Central', 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
        $category = Category::query()->create(['name' => 'Hardware']);
        $item = Item::query()->create(['category_id' => $category->id, 'sku' => 'SKU-1', 'name' => 'Pipe', 'unit' => 'pcs']);
        Inventory::query()->create(['warehouse_id' => $warehouse->id, 'item_id' => $item->id, 'quantity_on_hand' => 100, 'reserved_quantity' => 0, 'reorder_threshold' => 10]);

        foreach ([[StockTransaction::TYPE_ARRIVAL, 40, 10], [StockTransaction::TYPE_ISSUE, -60, 5]] as [$type, $qty, $daysAgo]) {
            StockTransaction::query()->create([
                'warehouse_id' => $warehouse->id, 'item_id' => $item->id, 'type' => $type,
                'quantity' => $qty, 'occurred_at' => now()->subDays($daysAgo),
            ]);
        }

        // opening = 100 - (40 - 60) = 120, average = 110, ratio = 60 / 110 = 0.55
        $rows = app(ManagerReportService::class)->getInventoryTurnover(null, 30);

        $this->assertCount(1, $rows);
        $this->assertSame(120.0, $rows[0]['opening']);
        $this->assertSame(60.0, $rows[0]['issued']);
        $this->assertSame(0.55, $rows[0]['turnover_ratio']);
        $this->assertSame('normal', $rows[0]['status']);
    }

    public function test_supplier_performance_counts_on_time_and_delayed_shipments(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager]);
        $warehouse = Warehouse::query()->create(['code' => 'WH-1', 'name' => 'Central', 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create(['user_id' => $supplierUser->id, 'company_name' => 'Reliable Ltd', 'contact_name' => 'R', 'email' => 'r@r.test']);

        $makeOrder = fn (string $number) => PurchaseOrder::query()->create([
            'po_number' => $number, 'supplier_id' => $supplier->id, 'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id, 'status' => PurchaseOrder::STATUS_RECEIVED,
            'ordered_at' => now()->subDays(10), 'expected_at' => now()->subDays(4),
        ]);

        Shipment::query()->create([
            'purchase_order_id' => $makeOrder('PO-1')->id, 'tracking_number' => 'TRK-1', 'status' => Shipment::STATUS_DELIVERED,
            'dispatched_at' => now()->subDays(8), 'eta' => now()->subDays(5), 'delivered_at' => now()->subDays(6),
        ]);
        Shipment::query()->create([
            'purchase_order_id' => $makeOrder('PO-2')->id, 'tracking_number' => 'TRK-2', 'status' => Shipment::STATUS_DELAYED,
            'dispatched_at' => now()->subDays(3), 'eta' => now()->subDay(),
        ]);

        $rows = app(ManagerReportService::class)->getSupplierPerformance(null, 30);

        $this->assertCount(1, $rows);
        $this->assertSame('Reliable Ltd', $rows[0]['company']);
        $this->assertSame(2, $rows[0]['orders']);
        $this->assertSame(1, $rows[0]['delivered']);
        $this->assertSame(1, $rows[0]['delayed_now']);
        $this->assertSame(50.0, $rows[0]['on_time_rate']);
        $this->assertSame('needs_attention', $rows[0]['rating']);
    }

    public function test_manager_can_view_and_export_reports_and_others_are_blocked(): void
    {
        $this->seed();

        $manager = User::query()->where('email', 'manager@inventory.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@inventory.test')->firstOrFail();

        $this->actingAs($manager)
            ->get(route('manager.reports'))
            ->assertOk()
            ->assertSee('SKU-1001')
            ->assertSee('Dhaka Textile Supply');

        $this->actingAs($manager)
            ->get(route('manager.reports', ['days' => 90]))
            ->assertOk();

        $response = $this->actingAs($manager)->get(route('manager.reports.export', ['days' => 30]));
        $response->assertOk();
        $this->assertStringContainsString('SKU-1001', $response->streamedContent());

        $this->actingAs($staff)->get(route('manager.reports'))->assertForbidden();
    }

    public function test_turnover_class_is_the_same_for_every_report_window(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'WH-1', 'name' => 'Central', 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
        $category = Category::query()->create(['name' => 'Hardware']);
        $item = Item::query()->create(['category_id' => $category->id, 'sku' => 'SKU-1', 'name' => 'Pipe', 'unit' => 'pcs']);
        Inventory::query()->create(['warehouse_id' => $warehouse->id, 'item_id' => $item->id, 'quantity_on_hand' => 100, 'reserved_quantity' => 0, 'reorder_threshold' => 10]);

        foreach ([[StockTransaction::TYPE_ARRIVAL, 40, 10], [StockTransaction::TYPE_ISSUE, -60, 5]] as [$type, $qty, $daysAgo]) {
            StockTransaction::query()->create([
                'warehouse_id' => $warehouse->id, 'item_id' => $item->id, 'type' => $type,
                'quantity' => $qty, 'occurred_at' => now()->subDays($daysAgo),
            ]);
        }

        // 30 days: ratio 0.55 (normal). 90 days: same movements, ratio still 0.55, but 0.18 per 30 days (slow).
        $thirty = app(ManagerReportService::class)->getInventoryTurnover(null, 30);
        $ninety = app(ManagerReportService::class)->getInventoryTurnover(null, 90);

        $this->assertSame('normal', $thirty[0]['status']);
        $this->assertSame(0.18, $ninety[0]['turnover_per_30_days']);
        $this->assertSame('slow', $ninety[0]['status']);
    }

    public function test_delivery_without_an_eta_is_not_counted_as_on_time(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager]);
        $warehouse = Warehouse::query()->create(['code' => 'WH-1', 'name' => 'Central', 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create(['user_id' => $supplierUser->id, 'company_name' => 'Unknown Ltd', 'contact_name' => 'U', 'email' => 'u@u.test']);
        $order = PurchaseOrder::query()->create([
            'po_number' => 'PO-9', 'supplier_id' => $supplier->id, 'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id, 'status' => PurchaseOrder::STATUS_RECEIVED,
            'ordered_at' => now()->subDays(10), 'expected_at' => now()->subDays(4),
        ]);
        Shipment::query()->create([
            'purchase_order_id' => $order->id, 'tracking_number' => 'TRK-9', 'status' => Shipment::STATUS_DELIVERED,
            'dispatched_at' => now()->subDays(8), 'delivered_at' => now()->subDays(6),
        ]);

        $rows = app(ManagerReportService::class)->getSupplierPerformance(null, 30);

        $this->assertSame(1, $rows[0]['delivered']);
        $this->assertSame(0, $rows[0]['on_time']);
        $this->assertNull($rows[0]['on_time_rate']);
        $this->assertSame('no_data', $rows[0]['rating']);
    }

    public function test_csv_export_neutralises_spreadsheet_formulas_in_supplier_names(): void
    {
        $warehouse = Warehouse::query()->create(['code' => 'WH-1', 'name' => 'Central', 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => '=HYPERLINK("http://evil.test","click")',
            'contact_name' => 'X',
            'email' => 'x@x.test',
        ]);
        PurchaseOrder::query()->create([
            'po_number' => 'PO-CSV', 'supplier_id' => $supplier->id, 'warehouse_id' => $warehouse->id,
            'created_by' => $manager->id, 'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now(), 'expected_at' => now()->addDays(3),
        ]);

        $csv = $this->actingAs($manager)->get(route('manager.reports.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
    }
}
