<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesSupplyChainData;
use Tests\TestCase;

class F18ActivityTest extends TestCase
{
    use CreatesSupplyChainData;
    use RefreshDatabase;

    // ---------- F18 ----------
    public function test_admin_records_attendance_and_sees_rates(): void
    {
        $admin = $this->user(UserRole::Administrator);
        $staff = $this->user(UserRole::WarehouseStaff, $this->warehouse(), ['name' => 'Rahim Staff']);

        $this->actingAs($admin)->post(route('admin.attendance.store'), ['user_id' => $staff->id, 'work_date' => now()->toDateString(), 'status' => 'present', 'check_in' => '09:00', 'check_out' => '17:00'])
            ->assertRedirect(route('admin.activity'));
        $this->actingAs($admin)->post(route('admin.attendance.store'), ['user_id' => $staff->id, 'work_date' => now()->subDay()->toDateString(), 'status' => 'absent']);

        $this->assertSame(2, Attendance::query()->count());
        $this->actingAs($admin)->get(route('admin.activity'))->assertOk()->assertSee('Rahim Staff')->assertSee('50%');

        $this->actingAs($admin)->post(route('admin.attendance.store'), ['user_id' => $staff->id, 'work_date' => now()->toDateString(), 'status' => 'present', 'check_in' => '17:00', 'check_out' => '09:00'])
            ->assertSessionHasErrors('check_out');
    }
}
