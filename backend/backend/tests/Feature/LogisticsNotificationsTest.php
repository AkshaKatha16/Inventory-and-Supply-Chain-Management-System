<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\ShipmentStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LogisticsNotificationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: PurchaseOrder, 1: Shipment, 2: Warehouse}
     */
    private function makeShipment(User $coordinator, string $po = 'PO-9921', string $tracking = 'TRK-88210', array $shipmentOverrides = [], ?Warehouse $warehouse = null): array
    {
        $supplierUser = User::factory()->create(['role' => UserRole::Supplier]);

        $supplier = Supplier::query()->create([
            'user_id' => $supplierUser->id,
            'company_name' => 'Global Steel Suppliers '.$po,
            'contact_name' => $supplierUser->name,
            'email' => $supplierUser->email,
        ]);

        $warehouse ??= Warehouse::query()->create([
            'name' => 'Central Warehouse '.$po,
            'code' => 'WH-'.$po,
            'capacity' => 1000,
        ]);

        $purchaseOrder = PurchaseOrder::query()->create([
            'po_number' => $po,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $coordinator->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(),
            'expected_at' => now()->addDay(),
        ]);

        $shipment = Shipment::query()->create(array_merge([
            'purchase_order_id' => $purchaseOrder->id,
            'coordinator_id' => $coordinator->id,
            'tracking_number' => $tracking,
            'carrier' => 'HeavyLine Logistics',
            'status' => Shipment::STATUS_DISPATCHED,
            'dispatched_at' => now()->subHours(5),
            'eta' => now()->addHours(4),
        ], $shipmentOverrides));

        return [$purchaseOrder, $shipment, $warehouse];
    }

    /**
     * @return array<string, string>
     */
    private function noticePayload(string $tracking, string $po, string $type = 'dispatched', ?string $eta = null): array
    {
        return [
            'tracking_number' => $tracking,
            'po_number' => $po,
            'type' => $type,
            'audience' => 'Logistics Coordinator & Warehouse Staff',
            'eta' => $eta ?? now()->addHours(10)->format('Y-m-d\\TH:i'),
            'message' => 'Status update.',
        ];
    }

    public function test_logistics_coordinator_can_view_and_broadcast_dispatch_and_delay_notices(): void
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
            'po_number' => 'PO-9921',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $coordinator->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now()->subDay(),
            'expected_at' => now()->addDay(),
        ]);

        $shipment = Shipment::query()->create([
            'purchase_order_id' => $po->id,
            'coordinator_id' => $coordinator->id,
            'tracking_number' => 'TRK-88210',
            'carrier' => 'HeavyLine Logistics',
            'status' => Shipment::STATUS_DISPATCHED,
            'dispatched_at' => now()->subHours(5),
            'eta' => now()->addHours(4),
        ]);

        $newEta = now()->addHours(10)->format('Y-m-d\TH:i');

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), [
                'tracking_number' => 'TRK-88210',
                'po_number' => 'PO-9921',
                'type' => 'delayed',
                'audience' => 'Logistics Coordinator & Warehouse Staff',
                'eta' => $newEta,
                'message' => 'Highway congestion near port checkpoint.',
            ])
            ->assertRedirect(route('logistics.notifications'));

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => Shipment::STATUS_DELAYED,
        ]);

        $this->assertDatabaseHas('shipment_logs', [
            'shipment_id' => $shipment->id,
            'status' => Shipment::STATUS_DELAYED,
            'message' => 'Highway congestion near port checkpoint.',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $coordinator->id,
            'action' => 'shipment.notification.sent',
        ]);

        $this->assertSame(1, $coordinator->notifications()->where('type', ShipmentStatusNotification::class)->count());
        $this->assertSame(1, $staff->notifications()->where('type', ShipmentStatusNotification::class)->count());

        $this->actingAs($coordinator)
            ->get(route('logistics.notifications'))
            ->assertOk()
            ->assertSee('TRK-88210')
            ->assertSee('Highway congestion near port checkpoint.');
    }

    public function test_users_can_acknowledge_notifications_and_unauthorized_roles_are_blocked(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff]);
        $supplier = User::factory()->create(['role' => UserRole::Supplier]);

        $this->makeShipment($coordinator, 'PO-9925', 'TRK-88211');

        $this->actingAs($supplier)
            ->get(route('logistics.notifications'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('logistics.notifications.store'), [
                'tracking_number' => 'TRK-88211',
                'po_number' => 'PO-9925',
                'type' => 'dispatched',
                'audience' => 'Warehouse Staff',
                'eta' => now()->addHours(8)->format('Y-m-d\TH:i'),
                'message' => 'Carrier departed.',
            ])
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), [
                'tracking_number' => 'TRK-88211',
                'po_number' => 'PO-9925',
                'type' => 'dispatched',
                'audience' => 'Warehouse Staff',
                'eta' => now()->addHours(8)->format('Y-m-d\TH:i'),
                'message' => 'Carrier departed.',
            ])
            ->assertRedirect(route('logistics.notifications'));

        /** @var DatabaseNotification $staffNotice */
        $staffNotice = $staff->notifications()->firstOrFail();

        $this->actingAs($staff)
            ->post(route('logistics.notifications.read', ['id' => $staffNotice->id]))
            ->assertRedirect(route('logistics.notifications'));

        $this->assertNotNull($staffNotice->fresh()->read_at);
    }

    public function test_validation_rejects_invalid_notification_payload(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), [
                'tracking_number' => '',
                'po_number' => 'PO-9921',
                'type' => 'unknown_type',
                'audience' => 'Public',
                'eta' => 'not-a-date',
                'message' => '',
            ])
            ->assertSessionHasErrors(['tracking_number', 'type', 'audience', 'eta', 'message']);
    }

    public function test_notice_is_rejected_for_unknown_tracking_number_and_po_mismatch(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $this->makeShipment($coordinator, 'PO-9921', 'TRK-88210');

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload('TRK-DOES-NOT-EXIST', 'PO-9921'))
            ->assertSessionHasErrors('tracking_number');

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload('TRK-88210', 'PO-0000'))
            ->assertSessionHasErrors('po_number');

        $this->assertDatabaseCount('shipment_logs', 0);
        $this->assertSame(0, DatabaseNotification::query()->count());
    }

    public function test_delay_notice_requires_eta_later_than_current_eta(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        [, $shipment] = $this->makeShipment($coordinator);

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload(
                'TRK-88210',
                'PO-9921',
                'delayed',
                now()->addHour()->format('Y-m-d\\TH:i')
            ))
            ->assertSessionHasErrors('eta');

        $this->assertSame(Shipment::STATUS_DISPATCHED, $shipment->fresh()->status);
    }

    public function test_delivered_or_cancelled_shipments_cannot_be_redispatched_or_delayed(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $this->makeShipment($coordinator, 'PO-1', 'TRK-DELIVERED', [
            'status' => Shipment::STATUS_DELIVERED,
            'delivered_at' => now()->subHour(),
        ]);
        $this->makeShipment($coordinator, 'PO-2', 'TRK-CANCELLED', ['status' => Shipment::STATUS_CANCELLED]);

        foreach ([['TRK-DELIVERED', 'PO-1'], ['TRK-CANCELLED', 'PO-2']] as [$tracking, $po]) {
            foreach (['dispatched', 'delayed'] as $type) {
                $this->actingAs($coordinator)
                    ->post(route('logistics.notifications.store'), $this->noticePayload($tracking, $po, $type))
                    ->assertSessionHasErrors('tracking_number');
            }
        }

        $this->assertDatabaseMissing('shipments', ['tracking_number' => 'TRK-DELIVERED', 'status' => Shipment::STATUS_DISPATCHED]);
        $this->assertDatabaseMissing('shipments', ['tracking_number' => 'TRK-CANCELLED', 'status' => Shipment::STATUS_DELAYED]);
    }

    public function test_notice_is_sent_through_database_and_mail_channels(): void
    {
        Notification::fake();

        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff]);
        $this->makeShipment($coordinator);

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload('TRK-88210', 'PO-9921'))
            ->assertRedirect(route('logistics.notifications'));

        Notification::assertSentTo(
            $staff,
            ShipmentStatusNotification::class,
            fn ($notification, array $channels): bool => $channels === ['database', 'mail']
        );
    }

    public function test_mail_failure_does_not_roll_back_shipment_update(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
        ]);

        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        [, $shipment] = $this->makeShipment($coordinator);

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload(
                'TRK-88210',
                'PO-9921',
                'delayed',
                now()->addHours(12)->format('Y-m-d\\TH:i')
            ))
            ->assertRedirect(route('logistics.notifications'));

        $this->assertSame(Shipment::STATUS_DELAYED, $shipment->fresh()->status);
        $this->assertDatabaseHas('shipment_logs', ['shipment_id' => $shipment->id, 'status' => Shipment::STATUS_DELAYED]);
    }

    public function test_mark_read_and_mark_all_only_affect_the_current_users_notifications(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff]);
        $this->makeShipment($coordinator);

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload('TRK-88210', 'PO-9921'))
            ->assertRedirect(route('logistics.notifications'));

        $staffNotice = $staff->notifications()->firstOrFail();

        // Coordinator cannot mark another user's notice as read.
        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.read', ['id' => $staffNotice->id]))
            ->assertNotFound();
        $this->assertNull($staffNotice->fresh()->read_at);

        // "Mark all" for the coordinator leaves staff unread notices alone.
        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.readAll'))
            ->assertRedirect(route('logistics.notifications'));

        $this->assertSame(0, $coordinator->unreadNotifications()->count());
        $this->assertNull($staffNotice->fresh()->read_at);
    }

    public function test_warehouse_staff_only_receive_notices_for_their_po_warehouse(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::LogisticsCoordinator]);
        $whA = Warehouse::query()->create(['name' => 'Warehouse A', 'code' => 'WH-A', 'capacity' => 1000]);
        $whB = Warehouse::query()->create(['name' => 'Warehouse B', 'code' => 'WH-B', 'capacity' => 1000]);

        $staffA = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $whA->id]);
        $staffB = User::factory()->create(['role' => UserRole::WarehouseStaff, 'warehouse_id' => $whB->id]);

        $this->makeShipment($coordinator, 'PO-9921', 'TRK-88210', [], $whA);

        $this->actingAs($coordinator)
            ->post(route('logistics.notifications.store'), $this->noticePayload('TRK-88210', 'PO-9921'))
            ->assertRedirect(route('logistics.notifications'));

        $this->assertSame(1, $staffA->notifications()->count());
        $this->assertSame(0, $staffB->notifications()->count());
    }
}
