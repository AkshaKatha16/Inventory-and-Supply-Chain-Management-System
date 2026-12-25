<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\WriteOff;
use App\Notifications\ApprovalDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Feature 16 (WarehouseManager in the class diagram):
 *   approveRequisition(po : PurchaseOrder)           -> a draft purchase order is authorised (issued) or rejected (cancelled)
 *   approveWriteOff(item : InventoryItem, qty : int) -> stock is written off and a write_off StockTransaction is recorded
 *
 * "Requisition" = a purchase order still in draft that waits for the manager.
 */
class ApprovalService
{
    public const DECISION_APPROVE = 'approve';

    public const DECISION_REJECT = 'reject';

    private const APPROVED_PO_STATUSES = [
        PurchaseOrder::STATUS_ISSUED,
        PurchaseOrder::STATUS_ACKNOWLEDGED,
        PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
        PurchaseOrder::STATUS_RECEIVED,
    ];

    /**
     * @param  array{status?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function getOverview(int $warehouseId, array $filters = []): array
    {
        $status = strtolower(trim((string) ($filters['status'] ?? 'pending')));
        $status = in_array($status, ['pending', 'approved', 'rejected', 'all'], true) ? $status : 'pending';

        $orders = PurchaseOrder::query()
            ->with(['supplier', 'creator', 'items.item'])
            ->where('warehouse_id', $warehouseId)
            ->when($status === 'pending', fn ($q) => $q->where('status', PurchaseOrder::STATUS_DRAFT))
            ->when($status === 'approved', fn ($q) => $q->whereIn('status', self::APPROVED_PO_STATUSES))
            ->when($status === 'rejected', fn ($q) => $q->where('status', PurchaseOrder::STATUS_CANCELLED))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get();

        $writeOffs = WriteOff::query()
            ->with(['item', 'requester', 'approver'])
            ->where('warehouse_id', $warehouseId)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get();

        return [
            'status' => $status,
            'requisitions' => $orders->map(fn (PurchaseOrder $po): array => [
                'id' => $po->id,
                'po_number' => $po->po_number,
                'status' => $this->requisitionStatus($po->status),
                'supplier' => $po->supplier?->company_name ?? '—',
                'requested_by' => $po->creator?->name ?? '—',
                'notes' => (string) $po->notes,
                'total' => round($po->items->sum(fn ($l) => (float) $l->quantity * (float) $l->unit_price), 2),
                'items' => $po->items->map(fn ($l): array => [
                    'sku' => $l->item?->sku ?? '—',
                    'name' => $l->item?->name ?? '—',
                    'quantity' => (float) $l->quantity,
                ])->all(),
            ])->all(),
            'write_offs' => $writeOffs->map(fn (WriteOff $w): array => [
                'id' => $w->id,
                'status' => $w->status,
                'sku' => $w->item?->sku ?? '—',
                'item' => $w->item?->name ?? '—',
                'quantity' => (float) $w->quantity,
                'reason' => $w->reason,
                'requested_by' => $w->requester?->name ?? '—',
                'decided_by' => $w->approver?->name ?? '—',
            ])->all(),
            'summary' => [
                'pending_requisitions' => PurchaseOrder::query()->where('warehouse_id', $warehouseId)->where('status', PurchaseOrder::STATUS_DRAFT)->count(),
                'pending_write_offs' => WriteOff::query()->where('warehouse_id', $warehouseId)->where('status', WriteOff::STATUS_PENDING)->count(),
                'approved_total' => PurchaseOrder::query()->where('warehouse_id', $warehouseId)->whereIn('status', self::APPROVED_PO_STATUSES)->count()
                    + WriteOff::query()->where('warehouse_id', $warehouseId)->where('status', WriteOff::STATUS_APPROVED)->count(),
                'rejected_total' => PurchaseOrder::query()->where('warehouse_id', $warehouseId)->where('status', PurchaseOrder::STATUS_CANCELLED)->count()
                    + WriteOff::query()->where('warehouse_id', $warehouseId)->where('status', WriteOff::STATUS_REJECTED)->count(),
            ],
        ];
    }

    /**
     * WarehouseManager::approveRequisition(po : PurchaseOrder)
     */
    public function approveRequisition(PurchaseOrder $po, int $managerWarehouseId, User $actor, ?string $ipAddress = null): PurchaseOrder
    {
        return $this->decideRequisition($po, $managerWarehouseId, self::DECISION_APPROVE, $actor, $ipAddress);
    }

    public function rejectRequisition(PurchaseOrder $po, int $managerWarehouseId, User $actor, ?string $ipAddress = null): PurchaseOrder
    {
        return $this->decideRequisition($po, $managerWarehouseId, self::DECISION_REJECT, $actor, $ipAddress);
    }

    public function decideRequisition(PurchaseOrder $po, int $managerWarehouseId, string $decision, User $actor, ?string $ipAddress = null): PurchaseOrder
    {
        abort_if((int) $po->warehouse_id !== $managerWarehouseId, 403, 'You can only decide requisitions of your own warehouse.');

        return DB::transaction(function () use ($po, $decision, $actor, $ipAddress): PurchaseOrder {
            $locked = PurchaseOrder::query()->lockForUpdate()->findOrFail($po->id);

            $this->assertDecidable($locked->status === PurchaseOrder::STATUS_DRAFT, (int) $locked->created_by, $actor, "Requisition {$locked->po_number}");

            $locked->status = $decision === self::DECISION_APPROVE ? PurchaseOrder::STATUS_ISSUED : PurchaseOrder::STATUS_CANCELLED;
            if ($decision === self::DECISION_APPROVE && $locked->ordered_at === null) {
                $locked->ordered_at = now();
            }
            $locked->save();

            $label = $decision === self::DECISION_APPROVE ? 'approved' : 'rejected';
            $this->log($actor, "requisition.{$label}", "Requisition {$locked->po_number} {$label}.", PurchaseOrder::class, $locked->id, $ipAddress);
            $locked->creator?->notify(new ApprovalDecisionNotification("Requisition {$locked->po_number}", $label, $actor->name));

            return $locked->fresh(['supplier', 'creator', 'items.item']);
        });
    }

    /**
     * Decides a pending write-off request. Approving delegates to approveWriteOff().
     */
    public function decideWriteOff(WriteOff $writeOff, int $managerWarehouseId, string $decision, User $actor, ?string $ipAddress = null): WriteOff
    {
        abort_if((int) $writeOff->warehouse_id !== $managerWarehouseId, 403, 'You can only decide write-offs of your own warehouse.');

        return DB::transaction(function () use ($writeOff, $decision, $actor, $ipAddress): WriteOff {
            $locked = WriteOff::query()->lockForUpdate()->findOrFail($writeOff->id);

            $this->assertDecidable($locked->status === WriteOff::STATUS_PENDING, (int) $locked->requested_by, $actor, "Write-off #{$locked->id}");

            if ($decision === self::DECISION_APPROVE) {
                $inventory = Inventory::query()
                    ->where('warehouse_id', $locked->warehouse_id)
                    ->where('item_id', $locked->item_id)
                    ->first();

                if ($inventory === null) {
                    throw ValidationException::withMessages(['status' => "Write-off #{$locked->id} refers to an item that is not in stock."]);
                }

                $this->approveWriteOff($inventory, (float) $locked->quantity, $actor, $ipAddress, $locked);
            } else {
                $locked->forceFill(['status' => WriteOff::STATUS_REJECTED, 'approved_by' => $actor->id, 'decided_at' => now()])->save();
                $this->log($actor, 'write_off.rejected', "Write-off #{$locked->id} rejected.", WriteOff::class, $locked->id, $ipAddress);
                $locked->requester?->notify(new ApprovalDecisionNotification("Write-off #{$locked->id}", 'rejected', $actor->name));
            }

            return $locked->fresh(['item', 'requester', 'approver']);
        });
    }

    /**
     * WarehouseManager::approveWriteOff(item : InventoryItem, qty : int)
     *
     * Removes $qty from the stock line ($item) and records a negative write_off StockTransaction.
     * When it comes from a request, that request is marked approved.
     */
    public function approveWriteOff(Inventory $item, float $qty, User $actor, ?string $ipAddress = null, ?WriteOff $request = null): StockTransaction
    {
        return DB::transaction(function () use ($item, $qty, $actor, $ipAddress, $request): StockTransaction {
            $stock = Inventory::query()->lockForUpdate()->findOrFail($item->id);

            if ($qty <= 0 || (float) $stock->quantity_on_hand < $qty) {
                throw ValidationException::withMessages(['status' => 'The write-off quantity exceeds the stock on hand, so it cannot be approved.']);
            }

            $stock->quantity_on_hand = (float) $stock->quantity_on_hand - $qty;
            $stock->save();

            $transaction = StockTransaction::query()->create([
                'warehouse_id' => $stock->warehouse_id,
                'item_id' => $stock->item_id,
                'user_id' => $actor->id,
                'type' => StockTransaction::TYPE_WRITE_OFF,
                'quantity' => -1 * $qty,
                'reason' => $request?->reason,
                'reference' => $request ? "WO-{$request->id}" : null,
                'occurred_at' => now(),
            ]);

            if ($request !== null) {
                $request->forceFill(['status' => WriteOff::STATUS_APPROVED, 'approved_by' => $actor->id, 'decided_at' => now()])->save();
                $request->requester?->notify(new ApprovalDecisionNotification("Write-off #{$request->id}", 'approved', $actor->name));
            }

            $this->log($actor, 'write_off.approved', "Wrote off {$qty} unit(s) of item #{$stock->item_id}.", WriteOff::class, $request?->id ?? $stock->id, $ipAddress);

            return $transaction;
        });
    }

    private function assertDecidable(bool $isPending, int $requestedBy, User $actor, string $label): void
    {
        if (! $isPending) {
            throw ValidationException::withMessages(['status' => "{$label} has already been decided."]);
        }

        if ($requestedBy === (int) $actor->id) {
            throw ValidationException::withMessages(['status' => "You cannot decide a request that you raised yourself ({$label})."]);
        }
    }

    private function requisitionStatus(string $poStatus): string
    {
        return match (true) {
            $poStatus === PurchaseOrder::STATUS_DRAFT => 'pending',
            $poStatus === PurchaseOrder::STATUS_CANCELLED => 'rejected',
            default => 'approved',
        };
    }

    private function log(User $actor, string $action, string $description, string $subjectType, int $subjectId, ?string $ipAddress): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'ip_address' => $ipAddress,
        ]);
    }
}
