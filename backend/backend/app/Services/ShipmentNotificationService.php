<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use App\Models\User;
use App\Notifications\ShipmentStatusNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ShipmentNotificationService
{
    /**
     * Retrieve formatted dispatch and delay notifications visible to the given user.
     *
     * @param  array{search?: string|null, type?: string|null, state?: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getNotificationsForUser(User $user, array $filters = []): array
    {
        $records = $this->resolveVisibleRecords($user);

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $typeFilter = strtolower(trim((string) ($filters['type'] ?? '')));
        $stateFilter = strtolower(trim((string) ($filters['state'] ?? '')));

        return $records
            ->map(fn (DatabaseNotification $notification): array => $this->formatNotification($notification))
            ->filter(function (array $item) use ($search, $typeFilter, $stateFilter): bool {
                if ($typeFilter !== '' && strtolower((string) $item['type']) !== $typeFilter) {
                    return false;
                }

                if ($stateFilter === 'read' && ! $item['is_read']) {
                    return false;
                }

                if ($stateFilter === 'unread' && $item['is_read']) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $item['tracking_number'],
                        $item['po_number'],
                        $item['vendor'],
                        $item['title'],
                        $item['message'],
                    ]));

                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                return true;
            })
            ->values()
            ->all();
    }

    /**
     * Broadcast a dispatch or delay notification to the targeted roles and sync shipment status.
     *
     * @param  array{tracking_number: string, po_number: string, type: string, audience: string, eta: string, message: string}  $payload
     * @return array{batch_id: string, recipients_count: int, tracking_number: string, type: string}
     */
    public function sendNotification(User $sender, array $payload, ?string $ipAddress = null): array
    {
        $result = DB::transaction(function () use ($sender, $payload, $ipAddress): array {
            $trackingNumber = trim($payload['tracking_number']);
            $poNumber = trim($payload['po_number']);
            $type = strtolower(trim($payload['type']));
            $audience = trim($payload['audience']);
            $etaAt = CarbonImmutable::parse($payload['eta']);
            $message = trim($payload['message']);

            $shipment = Shipment::query()
                ->with(['purchaseOrder.supplier', 'purchaseOrder.warehouse'])
                ->where('tracking_number', $trackingNumber)
                ->first();

            if ($shipment === null) {
                throw ValidationException::withMessages([
                    'tracking_number' => "No shipment found with tracking number {$trackingNumber}.",
                ]);
            }

            $purchaseOrder = $shipment->purchaseOrder;

            if ($purchaseOrder === null || strcasecmp($purchaseOrder->po_number, $poNumber) !== 0) {
                throw ValidationException::withMessages([
                    'po_number' => "PO number {$poNumber} does not match the purchase order linked to shipment {$trackingNumber}.",
                ]);
            }

            if (in_array($shipment->status, [Shipment::STATUS_DELIVERED, Shipment::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'tracking_number' => "Shipment {$trackingNumber} is already {$shipment->status} and cannot receive a {$type} notice.",
                ]);
            }

            $previousEta = $shipment->eta?->toImmutable();

            if ($type === Shipment::STATUS_DELAYED && $previousEta !== null && $etaAt->lessThanOrEqualTo($previousEta)) {
                throw ValidationException::withMessages([
                    'eta' => 'A delay notice must set a revised ETA later than the current ETA ('.$previousEta->format('Y-m-d h:i A').').',
                ]);
            }

            $delayDuration = $this->resolveDelayDuration($type, $previousEta, $etaAt);

            $shipment->status = $type === Shipment::STATUS_DELAYED
                ? Shipment::STATUS_DELAYED
                : Shipment::STATUS_DISPATCHED;
            $shipment->eta = $etaAt;

            if ($type === Shipment::STATUS_DISPATCHED && $shipment->dispatched_at === null) {
                $shipment->dispatched_at = now();
            }

            $shipment->save();

            ShipmentLog::query()->create([
                'shipment_id' => $shipment->id,
                'user_id' => $sender->id,
                'status' => $shipment->status,
                'message' => $message,
                'recorded_at' => now(),
            ]);

            $recipients = $this->resolveRecipients($audience, $purchaseOrder->warehouse_id);
            $batchId = (string) Str::uuid();
            $title = $type === Shipment::STATUS_DELAYED
                ? 'Shipment Delayed in Transit'
                : 'Vendor Dispatch Confirmed';

            $notificationPayload = [
                'batch_id' => $batchId,
                'sender_id' => $sender->id,
                'tracking_number' => $trackingNumber,
                'po_number' => $purchaseOrder->po_number,
                'vendor' => $purchaseOrder->supplier?->company_name ?? 'Assigned Supplier',
                'warehouse' => $purchaseOrder->warehouse?->name ?? 'Assigned Warehouse',
                'type' => $type,
                'audience' => $audience,
                'title' => $title,
                'message' => $message,
                'eta' => $etaAt->format('Y-m-d h:i A'),
                'delay_duration' => $delayDuration,
            ];

            ActivityLog::query()->create([
                'user_id' => $sender->id,
                'action' => 'shipment.notification.sent',
                'description' => sprintf('Sent %s notice for %s (%s) to %s.', $type, $trackingNumber, $poNumber, $audience),
                'subject_type' => Shipment::class,
                'subject_id' => $shipment->id,
                'ip_address' => $ipAddress,
            ]);

            return [
                'batch_id' => $batchId,
                'recipients' => $recipients,
                'payload' => $notificationPayload,
                'tracking_number' => $trackingNumber,
                'type' => $type,
            ];
        });

        // Sent after commit so a mail/SMTP failure can never roll back the shipment update.
        foreach ($result['recipients'] as $recipient) {
            try {
                $recipient->notify(new ShipmentStatusNotification($result['payload']));
            } catch (Throwable $e) {
                Log::warning('Shipment notice delivery failed.', [
                    'batch_id' => $result['batch_id'],
                    'user_id' => $recipient->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'batch_id' => $result['batch_id'],
            'recipients_count' => $result['recipients']->count(),
            'tracking_number' => $result['tracking_number'],
            'type' => $result['type'],
        ];
    }

    /**
     * Mark one of the user's own notifications as read.
     */
    public function markAsRead(User $user, string $notificationId): DatabaseNotification
    {
        /** @var DatabaseNotification $notification */
        $notification = $user->notifications()
            ->where('type', ShipmentStatusNotification::class)
            ->findOrFail($notificationId);

        $notification->markAsRead();

        return $notification;
    }

    /**
     * Mark all shipment notifications visible to the user as read.
     */
    public function markAllAsRead(User $user): int
    {
        $visible = $this->resolveVisibleRecords($user)->filter(fn (DatabaseNotification $n): bool => $n->read_at === null);

        $count = 0;
        foreach ($visible as $notification) {
            $notification->markAsRead();
            $count++;
        }

        return $count;
    }

    /**
     * @return \Illuminate\Support\Collection<int, DatabaseNotification>
     */
    private function resolveVisibleRecords(User $user): \Illuminate\Support\Collection
    {
        return $user->notifications()
            ->where('type', ShipmentStatusNotification::class)
            ->latest()
            ->get();
    }

    /**
     * @return EloquentCollection<int, User>
     */
    private function resolveRecipients(string $audience, ?int $warehouseId = null): EloquentCollection
    {
        $includeCoordinators = $audience !== 'Warehouse Staff';
        $includeStaff = $audience !== 'Logistics Coordinator';

        return User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->where(function ($query) use ($includeCoordinators, $includeStaff, $warehouseId): void {
                if ($includeCoordinators) {
                    $query->orWhere('role', UserRole::LogisticsCoordinator->value);
                }

                if ($includeStaff) {
                    // Staff are limited to the PO's warehouse; unassigned staff still receive notices.
                    $query->orWhere(function ($staff) use ($warehouseId): void {
                        $staff->where('role', UserRole::WarehouseStaff->value);

                        if ($warehouseId !== null) {
                            $staff->where(function ($w) use ($warehouseId): void {
                                $w->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
                            });
                        }
                    });
                }
            })
            ->get();
    }

    private function resolveDelayDuration(string $type, ?CarbonImmutable $previousEta, CarbonImmutable $newEta): string
    {
        if ($type !== Shipment::STATUS_DELAYED) {
            return 'On Schedule';
        }

        if ($previousEta !== null && $newEta->greaterThan($previousEta)) {
            $totalHours = (int) ceil($previousEta->diffInMinutes($newEta) / 60);
            if ($totalHours >= 24) {
                $days = (int) floor($totalHours / 24);
                $remHours = $totalHours % 24;

                return $remHours > 0 ? "+{$days}d {$remHours}h" : "+{$days} day".($days > 1 ? 's' : '');
            }

            return '+'.max(1, $totalHours).' hrs';
        }

        return 'Revised ETA';
    }

    /**
     * @return array<string, mixed>
     */
    private function formatNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'tracking_number' => $data['tracking_number'] ?? '—',
            'po_number' => $data['po_number'] ?? '—',
            'vendor' => $data['vendor'] ?? '—',
            'warehouse' => $data['warehouse'] ?? '—',
            'type' => $data['type'] ?? 'dispatched',
            'audience' => $data['audience'] ?? 'Logistics Coordinator & Warehouse Staff',
            'title' => $data['title'] ?? 'Shipment Update',
            'message' => $data['message'] ?? '',
            'timestamp' => $notification->created_at?->format('Y-m-d h:i A') ?? '',
            'eta' => $data['eta'] ?? '—',
            'delay_duration' => $data['delay_duration'] ?? 'On Schedule',
            'is_read' => $notification->read_at !== null,
        ];
    }
}
