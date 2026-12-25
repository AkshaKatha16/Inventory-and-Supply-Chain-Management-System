<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\WriteOff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesSupplyChainData;
use Tests\TestCase;

class F16ApprovalsTest extends TestCase
{
    use CreatesSupplyChainData;
    use RefreshDatabase;

    // ---------- F16 ----------
    public function test_manager_approves_write_off_and_stock_is_reduced(): void
    {
        $wh = $this->warehouse();
        $manager = $this->user(UserRole::WarehouseManager, $wh);
        $staff = $this->user(UserRole::WarehouseStaff, $wh);
        $item = $this->item();
        Inventory::query()->create(['warehouse_id' => $wh->id, 'item_id' => $item->id, 'quantity_on_hand' => 10]);
        $writeOff = WriteOff::query()->create(['warehouse_id' => $wh->id, 'item_id' => $item->id, 'quantity' => 4, 'reason' => 'Damaged', 'requested_by' => $staff->id]);

        $this->actingAs($manager)->patch(route('manager.approvals.writeoffs.decide', $writeOff), ['decision' => 'approve'])
            ->assertRedirect(route('manager.approvals'));

        $this->assertDatabaseHas('write_offs', ['id' => $writeOff->id, 'status' => 'approved', 'approved_by' => $manager->id]);
        $this->assertEquals(6, (float) Inventory::query()->first()->quantity_on_hand);
        $this->assertEquals(-4, (float) StockTransaction::query()->where('type', 'write_off')->first()->quantity);

        // cannot be decided twice
        $this->actingAs($manager)->patch(route('manager.approvals.writeoffs.decide', $writeOff), ['decision' => 'reject'])
            ->assertSessionHasErrors('status');
    }

    public function test_write_off_above_stock_is_blocked_and_other_warehouse_is_forbidden(): void
    {
        $wh = $this->warehouse('A');
        $other = $this->warehouse('B');
        $manager = $this->user(UserRole::WarehouseManager, $wh);
        $staff = $this->user(UserRole::WarehouseStaff, $wh);
        $item = $this->item();
        Inventory::query()->create(['warehouse_id' => $wh->id, 'item_id' => $item->id, 'quantity_on_hand' => 1]);
        $big = WriteOff::query()->create(['warehouse_id' => $wh->id, 'item_id' => $item->id, 'quantity' => 5, 'reason' => 'x', 'requested_by' => $staff->id]);
        $foreign = WriteOff::query()->create(['warehouse_id' => $other->id, 'item_id' => $item->id, 'quantity' => 1, 'reason' => 'x', 'requested_by' => $staff->id]);

        $this->actingAs($manager)->patch(route('manager.approvals.writeoffs.decide', $big), ['decision' => 'approve'])->assertSessionHasErrors('status');
        $this->actingAs($manager)->patch(route('manager.approvals.writeoffs.decide', $foreign), ['decision' => 'approve'])->assertForbidden();
    }

    public function test_manager_authorizes_requisition_but_not_own_request(): void
    {
        $wh = $this->warehouse();
        $manager = $this->user(UserRole::WarehouseManager, $wh);
        $staff = $this->user(UserRole::WarehouseStaff, $wh);
        $supplierUser = $this->user(UserRole::Supplier);
        $supplier = Supplier::query()->create(['user_id' => $supplierUser->id, 'company_name' => 'Acme']);
        $theirs = PurchaseOrder::query()->create(['po_number' => 'PO-1', 'supplier_id' => $supplier->id, 'warehouse_id' => $wh->id, 'created_by' => $staff->id, 'status' => 'draft', 'notes' => 'Low stock']);
        $own = PurchaseOrder::query()->create(['po_number' => 'PO-2', 'supplier_id' => $supplier->id, 'warehouse_id' => $wh->id, 'created_by' => $manager->id, 'status' => 'draft']);

        $this->actingAs($manager)->patch(route('manager.approvals.requisitions.decide', $theirs), ['decision' => 'approve']);
        $this->assertDatabaseHas('purchase_orders', ['id' => $theirs->id, 'status' => 'issued']);

        $this->actingAs($manager)->patch(route('manager.approvals.requisitions.decide', $own), ['decision' => 'approve'])->assertSessionHasErrors('status');
        $this->actingAs($manager)->get(route('manager.approvals', ['status' => 'all']))->assertOk()->assertSee('PO-1');

        $other = $this->user(UserRole::WarehouseManager, $this->warehouse('Z'));
        $this->actingAs($other)->patch(route('manager.approvals.requisitions.decide', $own), ['decision' => 'reject'])->assertForbidden();
    }
}
