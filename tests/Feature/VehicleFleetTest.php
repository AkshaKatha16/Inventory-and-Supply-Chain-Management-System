<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleFleetTest extends TestCase
{
    use RefreshDatabase;

    public function test_logistics_coordinator_can_view_and_update_vehicle_status(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff]);
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);

        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Global Steel Suppliers',
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);

        $warehouse = Warehouse::query()->create([
            'name' => 'Central Warehouse',
            'code' => 'WH-01',
            'capacity' => 1000,
        ]);

        $po = PurchaseOrder::query()->create([
            'po_number' => 'PO-9925',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $coordinator->id,
            'status' => PurchaseOrder::STATUS_ACKNOWLEDGED,
            'ordered_at' => now()->subDay(),
        ]);

        $inTransitVehicle = Vehicle::query()->create([
            'registration_number' => 'TRK-1042',
            'type' => 'Heavy Box Truck (10T)',
            'status' => Vehicle::STATUS_IN_TRANSIT,
            'capacity' => 10000,
            'driver_name' => 'F. Hossain',
            'current_location' => 'Hub East -> Dock 1',
        ]);

        Shipment::query()->create([
            'purchase_order_id' => $po->id,
            'vehicle_id' => $inTransitVehicle->id,
            'coordinator_id' => $coordinator->id,
            'tracking_number' => 'TRK-88211',
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        $maintenanceVehicle = Vehicle::query()->create([
            'registration_number' => 'FLT-3011',
            'type' => 'Flatbed Hauler (15T)',
            'status' => Vehicle::STATUS_MAINTENANCE,
            'capacity' => 15000,
            'last_service_at' => now()->subDays(5)->toDateString(),
        ]);

        $this->actingAs($coordinator)
            ->get(route('logistics.vehicles'))
            ->assertOk()
            ->assertSee('TRK-1042')
            ->assertSee('TRK-88211 (PO-9925)')
            ->assertSee('FLT-3011');

        $this->actingAs($coordinator)
            ->patch(route('logistics.vehicles.status', $maintenanceVehicle), [
                'status' => Vehicle::STATUS_AVAILABLE,
                'current_location' => 'Central Warehouse Bay 2',
                'driver_name' => 'Standby Pool',
            ])
            ->assertRedirect(route('logistics.vehicles'));

        $this->assertDatabaseHas('vehicles', [
            'id' => $maintenanceVehicle->id,
            'status' => Vehicle::STATUS_AVAILABLE,
            'current_location' => 'Central Warehouse Bay 2',
            'driver_name' => 'Standby Pool',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $coordinator->id,
            'action' => 'vehicle.status.updated',
        ]);

        $this->actingAs($staff)
            ->get(route('logistics.vehicles'))
            ->assertForbidden();
    }

    public function test_vehicle_page_renders_status_update_form(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $vehicle = Vehicle::query()->create([
            'registration_number' => 'VAN-2088',
            'type' => 'Cargo Van (2.5T)',
            'status' => Vehicle::STATUS_AVAILABLE,
            'capacity' => 2500,
        ]);

        $this->actingAs($coordinator)
            ->get(route('logistics.vehicles'))
            ->assertOk()
            ->assertSee(route('logistics.vehicles.status', $vehicle), false)
            ->assertSee('name="driver_name"', false)
            ->assertSee('name="current_location"', false)
            ->assertSee('Not assigned');
    }

    public function test_vehicle_with_active_shipment_cannot_be_set_available_or_maintenance(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $vehicle = $this->vehicleWithActiveShipment($coordinator);

        foreach ([Vehicle::STATUS_AVAILABLE, Vehicle::STATUS_MAINTENANCE] as $status) {
            $this->actingAs($coordinator)
                ->patch(route('logistics.vehicles.status', $vehicle), ['status' => $status])
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(Vehicle::STATUS_IN_TRANSIT, $vehicle->fresh()->status);
    }

    public function test_vehicle_without_active_shipment_cannot_be_set_in_transit_manually(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $vehicle = Vehicle::query()->create([
            'registration_number' => 'VAN-2088',
            'type' => 'Cargo Van (2.5T)',
            'status' => Vehicle::STATUS_AVAILABLE,
        ]);

        $this->actingAs($coordinator)
            ->patch(route('logistics.vehicles.status', $vehicle), ['status' => Vehicle::STATUS_IN_TRANSIT])
            ->assertSessionHasErrors('status');

        $this->assertSame(Vehicle::STATUS_AVAILABLE, $vehicle->fresh()->status);
    }

    public function test_driver_shows_not_assigned_instead_of_coordinator_name(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator, 'name' => 'Coordinator Cora']);
        $this->vehicleWithActiveShipment($coordinator, driver: null);

        $this->actingAs($coordinator)
            ->get(route('logistics.vehicles'))
            ->assertOk()
            ->assertSee('Operator: Not assigned', false)
            ->assertDontSee('Operator: Coordinator Cora', false);
    }

    private function vehicleWithActiveShipment(User $coordinator, ?string $driver = 'F. Hossain'): Vehicle
    {
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Global Steel Suppliers',
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);
        $warehouse = Warehouse::query()->create(['name' => 'Central Warehouse', 'code' => 'WH-01', 'capacity' => 1000]);
        $po = PurchaseOrder::query()->create([
            'po_number' => 'PO-9925',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $coordinator->id,
            'status' => PurchaseOrder::STATUS_ACKNOWLEDGED,
            'ordered_at' => now()->subDay(),
        ]);
        $vehicle = Vehicle::query()->create([
            'registration_number' => 'TRK-1042',
            'type' => 'Heavy Box Truck (10T)',
            'status' => Vehicle::STATUS_IN_TRANSIT,
            'capacity' => 10000,
            'driver_name' => $driver,
        ]);
        Shipment::query()->create([
            'purchase_order_id' => $po->id,
            'vehicle_id' => $vehicle->id,
            'coordinator_id' => $coordinator->id,
            'tracking_number' => 'TRK-88211',
            'status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        return $vehicle;
    }
}
