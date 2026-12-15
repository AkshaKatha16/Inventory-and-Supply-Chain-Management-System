<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierOrderService
{
    /**
     * Retrieve active and historical purchase orders scoped strictly to the given supplier.
     *
     * @param  array{search?: string|null, status?: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getPurchaseOrdersForSupplier(Supplier $supplier, array $filters = []): array
    {
        $orders = PurchaseOrder::query()
            ->with(['warehouse', 'items.item'])
            ->where('supplier_id', $supplier->id)
            ->whereIn('status', [
                PurchaseOrder::STATUS_ISSUED,
                PurchaseOrder::STATUS_ACKNOWLEDGED,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                PurchaseOrder::STATUS_RECEIVED,
            ])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));

        return $orders
            ->map(fn (PurchaseOrder $order): array => $this->formatPurchaseOrder($order))
            ->filter(function (array $order) use ($search, $statusFilter): bool {
                if ($statusFilter !== '' && strtolower((string) $order['status']) !== $statusFilter) {
                    return false;
                }

                if ($search !== '') {
                    $itemText = collect($order['items'])
                        ->map(fn (array $item): string => $item['sku'].' '.$item['name'].' '.$item['specification'])
                        ->implode(' ');

                    $haystack = mb_strtolower($order['po_number'].' '.$order['warehouse'].' '.$itemText);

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
     * Acknowledge an issued purchase order owned by the given supplier.
     *
     * @throws ValidationException
     */
    public function acknowledgeOrder(
        Supplier $supplier,
        PurchaseOrder $purchaseOrder,
        User $actor,
        ?string $ipAddress = null
    ): PurchaseOrder {
        if ((int) $purchaseOrder->supplier_id !== (int) $supplier->id) {
            abort(403, 'You are not authorized to access this purchase order.');
        }

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_ISSUED) {
            throw ValidationException::withMessages([
                'purchase_order' => "Purchase order {$purchaseOrder->po_number} cannot be acknowledged from status '{$purchaseOrder->status}'.",
            ]);
        }

        return DB::transaction(function () use ($purchaseOrder, $actor, $ipAddress): PurchaseOrder {
            $purchaseOrder->status = PurchaseOrder::STATUS_ACKNOWLEDGED;
            $purchaseOrder->save();

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'purchase_order.acknowledged',
                'description' => "Supplier acknowledged purchase order {$purchaseOrder->po_number}.",
                'subject_type' => PurchaseOrder::class,
                'subject_id' => $purchaseOrder->id,
                'ip_address' => $ipAddress,
            ]);

            return $purchaseOrder->fresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPurchaseOrder(PurchaseOrder $order): array
    {
        return [
            'id' => $order->id,
            'po_number' => $order->po_number,
            'warehouse' => $order->warehouse?->name ?? 'Assigned Warehouse',
            'status' => strtolower((string) $order->status),
            'ordered_at' => $order->ordered_at?->format('Y-m-d') ?? '—',
            'expected_at' => $order->expected_at?->format('Y-m-d') ?? '—',
            'notes' => $order->notes,
            'items' => $order->items->map(fn (PurchaseOrderItem $line): array => [
                'id' => $line->id,
                'sku' => $line->item?->sku ?? '—',
                'name' => $line->item?->name ?? '—',
                'specification' => $line->specification ?: ($line->item?->description ?: 'Standard specification'),
                'quantity' => (float) $line->quantity,
                'unit' => $line->item?->unit ?? 'units',
                'unit_price' => (float) $line->unit_price,
            ])->all(),
        ];
    }
}
