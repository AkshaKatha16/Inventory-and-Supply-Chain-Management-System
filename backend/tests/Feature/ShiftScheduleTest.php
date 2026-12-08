<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Shift;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Workstation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function warehouse(string $code): Warehouse
    {
        return Warehouse::query()->create(['code' => $code, 'name' => 'WH '.$code, 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]);
    }

    public function test_manager_can_create_update_and_delete_shifts(): void
    {
        $warehouse = $this->warehouse('WH-1');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id, 'name' => 'Rahim Staff']);
        $station = Workstation::query()->create(['warehouse_id' => $warehouse->id, 'name' => 'Receiving Dock', 'code' => 'RCV-01']);
        $date = now()->addDay()->toDateString();

        $this->actingAs($manager)
            ->post(route('manager.schedules.store'), [
                'user_id' => $staff->id,
                'workstation_id' => $station->id,
                'shift_date' => $date,
                'start_time' => '08:00',
                'end_time' => '16:00',
            ])
            ->assertRedirect(route('manager.schedules', ['week' => $date]));

        $shift = Shift::query()->firstOrFail();
        $this->assertSame($warehouse->id, $shift->warehouse_id);

        $this->actingAs($manager)
            ->get(route('manager.schedules', ['week' => $date]))
            ->assertOk()
            ->assertSee('Rahim Staff')
            ->assertSee('RCV-01');

        $this->actingAs($manager)
            ->put(route('manager.schedules.update', $shift), [
                'workstation_id' => null,
                'shift_date' => $date,
                'start_time' => '09:00',
                'end_time' => '17:00',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shifts', ['id' => $shift->id, 'workstation_id' => null]);

        $this->actingAs($manager)->delete(route('manager.schedules.destroy', $shift))->assertRedirect();
        $this->assertDatabaseMissing('shifts', ['id' => $shift->id]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $manager->id, 'action' => 'shift.created']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $manager->id, 'action' => 'shift.deleted']);
    }

    public function test_overlapping_shifts_and_double_booked_workstations_are_rejected(): void
    {
        $warehouse = $this->warehouse('WH-1');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $staffA = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id]);
        $staffB = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id]);
        $station = Workstation::query()->create(['warehouse_id' => $warehouse->id, 'name' => 'Packing Bay', 'code' => 'PKG-01']);
        $date = now()->addDay()->toDateString();

        $payload = fn (User $user) => [
            'user_id' => $user->id,
            'workstation_id' => $station->id,
            'shift_date' => $date,
            'start_time' => '08:00',
            'end_time' => '16:00',
        ];

        $this->actingAs($manager)->post(route('manager.schedules.store'), $payload($staffA))->assertRedirect();

        // Same staff, overlapping time
        $this->actingAs($manager)
            ->post(route('manager.schedules.store'), array_merge($payload($staffA), ['workstation_id' => null, 'start_time' => '12:00', 'end_time' => '20:00']))
            ->assertSessionHasErrors('start_time');

        // Different staff, same workstation, overlapping time
        $this->actingAs($manager)
            ->post(route('manager.schedules.store'), $payload($staffB))
            ->assertSessionHasErrors('workstation_id');

        // Start and end at the same time
        $this->actingAs($manager)
            ->post(route('manager.schedules.store'), array_merge($payload($staffB), ['workstation_id' => null, 'start_time' => '16:00', 'end_time' => '16:00']))
            ->assertSessionHasErrors('end_time');

        $this->assertSame(1, Shift::query()->count());
    }

    public function test_shift_on_the_last_day_of_the_week_is_listed(): void
    {
        $warehouse = $this->warehouse('WH-1');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id, 'name' => 'Friday Worker']);

        // Weeks run Saturday to Friday; 2026-12-04 is the Friday that ends the week of 2026-11-28.
        Shift::query()->create([
            'user_id' => $staff->id,
            'warehouse_id' => $warehouse->id,
            'shift_date' => '2026-12-04',
            'starts_at' => '2026-12-04 08:00:00',
            'ends_at' => '2026-12-04 16:00:00',
        ]);

        $this->actingAs($manager)
            ->get(route('manager.schedules', ['week' => '2026-12-01']))
            ->assertOk()
            ->assertSee('Friday Worker');

        $this->actingAs($manager)
            ->get(route('manager.schedules', ['week' => '2026-12-05']))
            ->assertOk()
            ->assertSee('No shifts scheduled for this week.');
    }

    public function test_manager_cannot_touch_other_warehouses_and_other_roles_are_blocked(): void
    {
        $own = $this->warehouse('WH-1');
        $other = $this->warehouse('WH-2');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $own->id]);
        $foreignStaff = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $other->id]);
        $foreignShift = Shift::query()->create([
            'user_id' => $foreignStaff->id,
            'warehouse_id' => $other->id,
            'shift_date' => now()->toDateString(),
            'starts_at' => now()->setTime(8, 0),
            'ends_at' => now()->setTime(16, 0),
        ]);

        $this->actingAs($manager)
            ->post(route('manager.schedules.store'), [
                'user_id' => $foreignStaff->id,
                'shift_date' => now()->addDay()->toDateString(),
                'start_time' => '08:00',
                'end_time' => '16:00',
            ])
            ->assertForbidden();

        $this->actingAs($manager)->delete(route('manager.schedules.destroy', $foreignShift))->assertForbidden();

        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $own->id]);
        $this->actingAs($staff)->get(route('manager.schedules'))->assertForbidden();
    }

    public function test_overnight_shift_ends_on_the_next_day(): void
    {
        $warehouse = $this->warehouse('WH-1');
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => $warehouse->id]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $warehouse->id]);
        $date = now()->addDay()->toDateString();

        $this->actingAs($manager)
            ->post(route('manager.schedules.store'), [
                'user_id' => $staff->id,
                'shift_date' => $date,
                'start_time' => '22:00',
                'end_time' => '06:00',
            ])
            ->assertSessionHasNoErrors();

        $shift = Shift::query()->firstOrFail();
        $this->assertSame(8.0, (float) $shift->starts_at->diffInHours($shift->ends_at));
        $this->assertTrue($shift->ends_at->isAfter($shift->starts_at));
    }

    public function test_manager_without_a_warehouse_is_refused(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WarehouseManager, 'warehouse_id' => null]);

        $this->actingAs($manager)->get(route('manager.schedules'))->assertForbidden();
        $this->actingAs($manager)->get(route('manager.workflows'))->assertForbidden();
        $this->actingAs($manager)->get(route('manager.reports'))->assertForbidden();
    }
}
