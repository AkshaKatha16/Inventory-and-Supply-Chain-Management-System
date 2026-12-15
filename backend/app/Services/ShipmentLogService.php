<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentLog;
use Carbon\CarbonInterface;

class ShipmentLogService
{
    /**
     * Retrieve formatted shipment logs and performance metrics for review.
     *
     * @param  array{search?: string|null, scope?: string|null, status?: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getPerformanceLogs(array $filters = []): array
    {
        $shipments = Shipment::query()
            ->with([
                'purchaseOrder.supplier',
                'purchaseOrder.items.item',
                'logs' => fn ($query) => $query->with('user')->latest('recorded_at')->latest('id'),
            ])
            ->whereIn('status', [
                Shipment::STATUS_DISPATCHED,
                Shipment::STATUS_IN_TRANSIT,
                Shipment::STATUS_DELAYED,
                Shipment::STATUS_DELIVERED,
            ])
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $scopeFilter = strtolower(trim((string) ($filters['scope'] ?? '')));
        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));

        return $shipments
            ->map(fn (Shipment $shipment): array => $this->formatShipmentLog($shipment))
            ->filter(function (array $entry) use ($search, $scopeFilter, $statusFilter): bool {
                if ($scopeFilter !== '' && $entry['category'] !== $scopeFilter) {
                    return false;
                }

                if ($statusFilter !== '' && strtolower((string) $entry['status']) !== $statusFilter) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $entry['log_id'],
                        $entry['tracking_number'],
                        $entry['po_number'],
                        $entry['sku'],
                        $entry['item_name'],
                        $entry['vendor'],
                        $entry['carrier'],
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
     * @return array<string, mixed>
     */
    private function formatShipmentLog(Shipment $shipment): array
    {
        /** @var ShipmentLog|null $latestLog */
        $latestLog = $shipment->logs->first();
        $po = $shipment->purchaseOrder;
        $poItems = $po?->items ?? collect();
        $firstLine = $poItems->first();
        $firstItem = $firstLine?->item;

        $totalQty = $poItems->sum(fn ($line): float => (float) $line->quantity);
        $itemName = $firstItem?->name ?? 'Consignment Items';
        if ($poItems->count() > 1) {
            $itemName .= ' (+'.($poItems->count() - 1).' more)';
        }

        $status = strtolower((string) $shipment->status);
        $category = $status === Shipment::STATUS_DELIVERED ? 'previous' : 'current';

        $recordedBy = 'System';
        if ($latestLog?->user !== null) {
            $roleLabel = $latestLog->user->role->label();
            $recordedBy = "{$latestLog->user->name} ({$roleLabel})";
        }

        return [
            'log_id' => 'LOG-'.str_pad((string) ($latestLog?->id ?? $shipment->id), 4, '0', STR_PAD_LEFT),
            'tracking_number' => $shipment->tracking_number,
            'po_number' => $po?->po_number ?? '—',
            'sku' => $firstItem?->sku ?? '—',
            'item_name' => $itemName,
            'quantity' => (float) $totalQty == (int) $totalQty ? (int) $totalQty : round((float) $totalQty, 2),
            'unit' => $firstItem?->unit ?? 'units',
            'vendor' => $po?->supplier?->company_name ?? '—',
            'carrier' => $shipment->carrier ?? 'Assigned Carrier',
            'category' => $category,
            'status' => $status,
            'dispatched_at' => $shipment->dispatched_at?->format('Y-m-d h:i A') ?? '—',
            'eta' => $shipment->eta?->format('Y-m-d h:i A') ?? '—',
            'delivered_at' => $shipment->delivered_at?->format('Y-m-d h:i A'),
            'transit_time' => $this->formatTransitTime($shipment),
            'performance' => $this->evaluatePerformance($shipment),
            'recorded_by' => $recordedBy,
            'message' => $latestLog?->message ?? $shipment->notes ?? 'No audit note recorded.',
        ];
    }

    private function formatTransitTime(Shipment $shipment): string
    {
        if ($shipment->dispatched_at === null) {
            return 'Pending Dispatch';
        }

        $isDelivered = $shipment->status === Shipment::STATUS_DELIVERED && $shipment->delivered_at !== null;
        $end = $isDelivered ? $shipment->delivered_at : now();

        $duration = $this->formatDuration($shipment->dispatched_at, $end);

        return $isDelivered ? $duration : "{$duration} (Ongoing)";
    }

    private function evaluatePerformance(Shipment $shipment): string
    {
        $status = strtolower((string) $shipment->status);

        if ($status === Shipment::STATUS_DELIVERED) {
            if ($shipment->eta !== null && $shipment->delivered_at !== null && $shipment->delivered_at->greaterThan($shipment->eta)) {
                return 'Delayed (+'.$this->formatShortHours($shipment->eta, $shipment->delivered_at).')';
            }

            return 'On Time';
        }

        if ($status === Shipment::STATUS_DELAYED) {
            if ($shipment->eta !== null && now()->greaterThan($shipment->eta)) {
                return 'Delayed (+'.$this->formatShortHours($shipment->eta, now()).')';
            }

            return 'Delayed';
        }

        if ($shipment->eta !== null && now()->greaterThan($shipment->eta)) {
            return 'Delayed (+'.$this->formatShortHours($shipment->eta, now()).')';
        }

        return 'On Track';
    }

    private function formatDuration(CarbonInterface $start, CarbonInterface $end): string
    {
        $minutes = max(0, (int) $start->diffInMinutes($end, false));
        $totalHours = (int) floor($minutes / 60);
        $days = (int) floor($totalHours / 24);
        $hours = $totalHours % 24;

        if ($days > 0) {
            return "{$days}d {$hours}h";
        }

        return max(1, $totalHours).'h';
    }

    private function formatShortHours(CarbonInterface $expected, CarbonInterface $actual): string
    {
        $minutes = max(1, (int) $expected->diffInMinutes($actual, false));
        $hours = (int) ceil($minutes / 60);

        return "{$hours}h";
    }
}
