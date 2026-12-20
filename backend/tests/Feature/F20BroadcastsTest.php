<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Notifications\SystemBroadcastNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Concerns\CreatesSupplyChainData;
use Tests\TestCase;

class F20BroadcastsTest extends TestCase
{
    use CreatesSupplyChainData;
    use RefreshDatabase;

    // ---------- F20 ----------
    public function test_broadcast_reaches_audience_and_can_be_read(): void
    {
        Notification::fake();
        $admin = $this->user(UserRole::Administrator);
        $wh = $this->warehouse();
        $staff = $this->user(UserRole::WarehouseStaff, $wh);
        $manager = $this->user(UserRole::WarehouseManager, $wh);

        $this->actingAs($admin)->post(route('admin.broadcasts.store'), ['title' => 'Fire drill', 'body' => 'Evacuate dock 3', 'severity' => 'emergency', 'audience' => 'warehouse_staff'])
            ->assertRedirect(route('admin.broadcasts'));

        Notification::assertSentTo($staff, SystemBroadcastNotification::class, fn ($n, $channels) => in_array('mail', $channels, true));
        Notification::assertNotSentTo($manager, SystemBroadcastNotification::class);
        $this->assertDatabaseHas('broadcasts', ['title' => 'Fire drill', 'audience' => 'warehouse_staff']);
    }

    public function test_user_sees_and_marks_notice_as_read(): void
    {
        $admin = $this->user(UserRole::Administrator);
        $staff = $this->user(UserRole::WarehouseStaff, $this->warehouse());

        $this->actingAs($admin)->post(route('admin.broadcasts.store'), ['title' => 'Holiday', 'body' => 'Closed Friday', 'severity' => 'info', 'audience' => 'all']);

        $this->actingAs($staff)->get(route('notices.index'))->assertOk()->assertSee('Holiday');
        $id = $staff->notifications()->firstOrFail()->id;
        $this->actingAs($staff)->post(route('notices.read', $id))->assertRedirect(route('notices.index'));
        $this->assertSame(0, $staff->unreadNotifications()->count());
    }

    public function test_invalid_broadcast_is_rejected(): void
    {
        $admin = $this->user(UserRole::Administrator);

        $this->actingAs($admin)->post(route('admin.broadcasts.store'), ['title' => '', 'body' => 'x', 'severity' => 'loud', 'audience' => 'nobody'])
            ->assertSessionHasErrors(['title', 'severity', 'audience']);
    }
}
