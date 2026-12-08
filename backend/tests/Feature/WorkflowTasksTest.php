<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\FulfillmentTask;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTasksTest extends TestCase
{
    use RefreshDatabase;

    private function warehouse(string $code): Warehouse
    {
        return Warehouse::query()->create(['code' => $code, 'name' => 'WH '.$code, 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
    }

    public function test_manager_can_create_workflow_and_manage_tasks(): void
    {
        $warehouse = $this->warehouse('WH-1');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id, 'name' => 'Karim Staff']);

        $this->actingAs($manager)
            ->post(route('manager.workflows.store'), ['name' => 'Morning Check', 'cadence' => 'daily', 'description' => 'Daily walk'])
            ->assertRedirect(route('manager.workflows'));

        $workflow = Workflow::query()->firstOrFail();
        $this->assertSame($warehouse->id, $workflow->warehouse_id);

        $this->actingAs($manager)
            ->post(route('manager.tasks.store'), [
                'title' => 'Check pallets',
                'workflow_id' => $workflow->id,
                'assigned_to' => $staff->id,
                'due_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertRedirect(route('manager.workflows'));

        $task = FulfillmentTask::query()->firstOrFail();
        $this->assertSame(FulfillmentTask::STATUS_PENDING, $task->status);

        $this->actingAs($manager)
            ->get(route('manager.workflows'))
            ->assertOk()
            ->assertSee('Morning Check')
            ->assertSee('Check pallets')
            ->assertSee('Karim Staff');

        $this->actingAs($manager)
            ->patch(route('manager.tasks.update', $task), ['status' => 'completed', 'assigned_to' => $staff->id])
            ->assertRedirect(route('manager.workflows'));

        $this->assertDatabaseHas('fulfillment_tasks', ['id' => $task->id, 'status' => 'completed']);

        // Completed work cannot be reopened
        $this->actingAs($manager)
            ->patch(route('manager.tasks.update', $task), ['status' => 'pending'])
            ->assertSessionHasErrors('status');

        // Default view hides completed tasks, status=completed shows them
        $this->actingAs($manager)->get(route('manager.workflows'))->assertDontSee('Check pallets');
        $this->actingAs($manager)->get(route('manager.workflows', ['status' => 'completed']))->assertSee('Check pallets');
    }

    public function test_validation_and_access_control(): void
    {
        $own = $this->warehouse('WH-1');
        $other = $this->warehouse('WH-2');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $own->id]);
        $foreignTask = FulfillmentTask::query()->create(['warehouse_id' => $other->id, 'title' => 'Foreign task', 'status' => 'pending']);

        $this->actingAs($manager)
            ->post(route('manager.workflows.store'), ['name' => '', 'cadence' => 'monthly'])
            ->assertSessionHasErrors(['name', 'cadence']);

        $this->actingAs($manager)
            ->patch(route('manager.tasks.update', $foreignTask), ['status' => 'in_progress'])
            ->assertForbidden();

        $this->actingAs($manager)->get(route('manager.workflows'))->assertDontSee('Foreign task');

        $logistics = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $this->actingAs($logistics)->get(route('manager.workflows'))->assertForbidden();
    }

    public function test_task_cannot_link_a_purchase_order_from_another_warehouse(): void
    {
        $own = $this->warehouse('WH-1');
        $other = $this->warehouse('WH-2');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $own->id]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create(['user_id' => $supplierUser->id, 'company_name' => 'Acme', 'contact_name' => 'A', 'email' => 'a@a.test']);
        $foreignOrder = PurchaseOrder::query()->create([
            'po_number' => 'PO-X', 'supplier_id' => $supplier->id, 'warehouse_id' => $other->id,
            'created_by' => $manager->id, 'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(), 'expected_at' => now()->addDays(3),
        ]);

        $this->actingAs($manager)
            ->post(route('manager.tasks.store'), ['title' => 'Receive foreign PO', 'purchase_order_id' => $foreignOrder->id])
            ->assertSessionHasErrors('purchase_order_id');

        $this->assertSame(0, FulfillmentTask::query()->count());
    }

    public function test_completed_task_cannot_be_reassigned(): void
    {
        $warehouse = $this->warehouse('WH-1');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $first = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id]);
        $second = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id]);
        $task = FulfillmentTask::query()->create([
            'warehouse_id' => $warehouse->id, 'title' => 'Done task', 'status' => FulfillmentTask::STATUS_COMPLETED, 'assigned_to' => $first->id,
        ]);

        $this->actingAs($manager)
            ->patch(route('manager.tasks.update', $task), ['status' => 'completed', 'assigned_to' => $second->id])
            ->assertSessionHasErrors('assigned_to');

        $this->assertDatabaseHas('fulfillment_tasks', ['id' => $task->id, 'assigned_to' => $first->id]);
    }
}
