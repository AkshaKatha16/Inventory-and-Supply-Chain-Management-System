<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Support\Collection;

class ManagerReportService
{
    public const ALLOWED_PERIODS = [30, 60, 90];

    public function normalizePeriod(mixed $days): int
    {
        $days = (int) $days;

        return in_array($days, self::ALLOWED_PERIODS, true) ? $days : 30;
    }

    /**
     * Full report payload: turnover per item and performance per supplier.
     *
     * @return array<string, mixed>
     */
    public function buildReport(?int $warehouseId, int $days): array
    {
        $turnover = $this->getInventoryTurnover($warehouseId, $days);
        $suppliers = $this->getSupplierPerformance($warehouseId, $days);

        $ratios = collect($turnover)->pluck('turnover_ratio')->filter(fn ($v) => $v !== null);
        $rates = collect($suppliers)->pluck('on_time_rate')->filter(fn ($v) => $v !== null);

        return [
            'days' => $days,
            'turnover' => $turnover,
            'suppliers' => $suppliers,
            'summary' => [
                'items_tracked' => count($turnover),
                'avg_turnover' => $ratios->isNotEmpty() ? round((float) $ratios->avg(), 2) : null,
                'slow_moving' => collect($turnover)->where('status', 'slow')->count(),
                'avg_on_time' => $rates->isNotEmpty() ? round((float) $rates->avg(), 1) : null,
            ],
        ];
    }

    /**
     * Inventory turnover = units issued in the period / average stock on hand.
     * The Fast/Normal/Slow class uses the ratio scaled to a 30-day window so 30, 60 and 90 day
     * reports classify the same item the same way.
     * Opening stock is derived from current stock minus net movement in the period.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInventoryTurnover(?int $warehouseId, int $days): array
    {
        $since = now()->subDays($days);

        $inventories = Inventory::query()
            ->with(['item.category', 'warehouse'])
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->get();

        $transactions = StockTransaction::query()
            ->where('occurred_at', '>=', $since)
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->get()
            ->groupBy(fn (StockTransaction $t): string => $t->warehouse_id.'-'.$t->item_id);

        return $inventories
            ->map(function (Inventory $inventory) use ($transactions, $days): array {
                /** @var Collection<int, StockTransaction> $movements */
                $movements = $transactions->get($inventory->warehouse_id.'-'.$inventory->item_id, collect());

                $issued = abs((float) $movements->where('type', StockTransaction::TYPE_ISSUE)->sum('quantity'));
                $received = (float) $movements->where('type', StockTransaction::TYPE_ARRIVAL)->sum('quantity');
                $writtenOff = abs((float) $movements->where('type', StockTransaction::TYPE_WRITE_OFF)->sum('quantity'));
                $net = (float) $movements->sum('quantity');

                $closing = (float) $inventory->quantity_on_hand;
                $opening = max(0.0, $closing - $net);
                $average = ($opening + $closing) / 2;

                $ratio = $average > 0 ? round($issued / $average, 2) : null;
                $daysOfSupply = $issued > 0 ? (int) round($closing / ($issued / $days)) : null;

                return [
                    'sku' => $inventory->item?->sku ?? '—',
                    'name' => $inventory->item?->name ?? '—',
                    'category' => $inventory->item?->category?->name ?? 'General',
                    'warehouse' => $inventory->warehouse?->name ?? '—',
                    'opening' => $opening,
                    'received' => $received,
                    'issued' => $issued,
                    'written_off' => $writtenOff,
                    'closing' => $closing,
                    'turnover_ratio' => $ratio,
                    'days_of_supply' => $daysOfSupply,
                    'turnover_per_30_days' => $ratio !== null ? round($ratio * 30 / $days, 2) : null,
                    'status' => $this->turnoverStatus($issued, $ratio !== null ? $ratio * 30 / $days : null),
                ];
            })
            ->sortBy('sku')
            ->values()
            ->all();
    }

    /**
     * On-time delivery, delay and lead-time metrics per supplier for orders placed in the period.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSupplierPerformance(?int $warehouseId, int $days): array
    {
        $since = now()->subDays($days);

        return Supplier::query()
            ->with([
                'purchaseOrders' => fn ($q) => $q
                    ->where('ordered_at', '>=', $since)
                    ->when($warehouseId !== null, fn ($inner) => $inner->where('warehouse_id', $warehouseId))
                    ->with(['items', 'shipments']),
            ])
            ->orderBy('company_name')
            ->get()
            ->map(fn (Supplier $supplier): array => $this->formatSupplier($supplier))
            ->filter(fn (array $row): bool => $row['orders'] > 0)
            ->values()
            ->all();
    }

    /**
     * Flat rows for CSV export.
     *
     * @param  array<string, mixed>  $report
     * @return array<int, array<int, string|int|float|null>>
     */
    public function toCsvRows(array $report): array
    {
        $rows = [['INVENTORY TURNOVER (last '.$report['days'].' days)']];
        $rows[] = ['SKU', 'Item', 'Category', 'Warehouse', 'Opening', 'Received', 'Issued', 'Written off', 'Closing', 'Turnover ratio', 'Days of supply', 'Status'];

        foreach ($report['turnover'] as $row) {
            $rows[] = [
                $row['sku'], $row['name'], $row['category'], $row['warehouse'],
                $row['opening'], $row['received'], $row['issued'], $row['written_off'], $row['closing'],
                $row['turnover_ratio'], $row['days_of_supply'], $row['status'],
            ];
        }

        $rows[] = [];
        $rows[] = ['SUPPLIER PERFORMANCE (orders placed in last '.$report['days'].' days)'];
        $rows[] = ['Supplier', 'Orders', 'Open', 'Received', 'Order value', 'Shipments', 'Delivered', 'On time', 'Delayed now', 'On-time rate %', 'Avg lead time (days)', 'Rating'];

        foreach ($report['suppliers'] as $row) {
            $rows[] = [
                $row['company'], $row['orders'], $row['open_orders'], $row['received_orders'], $row['order_value'],
                $row['shipments'], $row['delivered'], $row['on_time'], $row['delayed_now'],
                $row['on_time_rate'], $row['avg_lead_days'], $row['rating'],
            ];
        }

        return array_map(
            fn (array $row): array => array_map(fn ($cell) => $this->safeCsvCell($cell), $row),
            $rows
        );
    }

    /**
     * Neutralise spreadsheet formulas (CSV injection): supplier names are user-editable, so a value
     * starting with = + - @ would otherwise run as a formula when the CSV is opened in Excel.
     */
    private function safeCsvCell(mixed $cell): mixed
    {
        if (is_string($cell) && $cell !== '' && preg_match('/^[=+\-@\t\r]/', $cell) === 1) {
            return "'".$cell;
        }

        return $cell;
    }

    private function turnoverStatus(float $issued, ?float $ratio): string
    {
        if ($issued <= 0 || $ratio === null) {
            return 'no_movement';
        }

        return match (true) {
            $ratio >= 1.0 => 'fast',
            $ratio >= 0.3 => 'normal',
            default => 'slow',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSupplier(Supplier $supplier): array
    {
        $orders = $supplier->purchaseOrders;
        $shipments = $orders->flatMap(function (PurchaseOrder $order) {
            $order->shipments->each(fn (Shipment $shipment) => $shipment->setRelation('purchaseOrder', $order));

            return $order->shipments;
        });

        $delivered = $shipments->where('status', Shipment::STATUS_DELIVERED);
        // Only deliveries with both an ETA and a delivery time can be judged; others are left out of the rate.
        $judged = $delivered->filter(fn (Shipment $s): bool => $s->eta !== null && $s->delivered_at !== null);
        $onTime = $judged->filter(fn (Shipment $s): bool => $s->delivered_at->lessThanOrEqualTo($s->eta));
        $delayedNow = $shipments->where('status', Shipment::STATUS_DELAYED);

        $considered = $judged->count() + $delayedNow->count();
        $onTimeRate = $considered > 0 ? round($onTime->count() / $considered * 100, 1) : null;

        $leadTimes = $delivered
            ->filter(fn (Shipment $s): bool => $s->delivered_at !== null && $s->purchaseOrder?->ordered_at !== null)
            ->map(fn (Shipment $s): float => $s->purchaseOrder->ordered_at->diffInHours($s->delivered_at) / 24);

        $orderValue = $orders->sum(
            fn (PurchaseOrder $order): float => $order->items->sum(fn ($line): float => (float) $line->quantity * (float) $line->unit_price)
        );

        return [
            'company' => $supplier->company_name,
            'orders' => $orders->count(),
            'open_orders' => $orders->whereIn('status', [
                PurchaseOrder::STATUS_ISSUED,
                PurchaseOrder::STATUS_ACKNOWLEDGED,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ])->count(),
            'received_orders' => $orders->where('status', PurchaseOrder::STATUS_RECEIVED)->count(),
            'order_value' => round((float) $orderValue, 2),
            'shipments' => $shipments->count(),
            'delivered' => $delivered->count(),
            'on_time' => $onTime->count(),
            'delayed_now' => $delayedNow->count(),
            'on_time_rate' => $onTimeRate,
            'avg_lead_days' => $leadTimes->isNotEmpty() ? round((float) $leadTimes->avg(), 1) : null,
            'rating' => match (true) {
                $onTimeRate === null => 'no_data',
                $onTimeRate >= 90 => 'excellent',
                $onTimeRate >= 75 => 'good',
                default => 'needs_attention',
            },
        ];
    }
}
