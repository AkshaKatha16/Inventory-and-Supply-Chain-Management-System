<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Supplier;
use App\Models\SupplierCatalog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SupplierCatalogService
{
    /**
     * Retrieve product catalog entries belonging strictly to the given supplier.
     *
     * @param  array{search?: string|null, is_active?: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogForSupplier(Supplier $supplier, array $filters = []): array
    {
        $entries = SupplierCatalog::query()
            ->with(['item.category'])
            ->where('supplier_id', $supplier->id)
            ->orderBy('id')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $activeFilter = (string) ($filters['is_active'] ?? '');

        return $entries
            ->map(fn (SupplierCatalog $entry): array => $this->formatCatalogEntry($entry))
            ->filter(function (array $entry) use ($search, $activeFilter): bool {
                if ($activeFilter !== '' && ($entry['is_active'] ? '1' : '0') !== $activeFilter) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $entry['sku'],
                        $entry['name'],
                        $entry['category'],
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
     * Update pricing, lead time, available quantity, and active status for a supplier's catalog item.
     *
     * @param  array{catalog_id: int|string, unit_price: float|int|string, lead_time_days: int|string, available_quantity: float|int|string, is_active: bool|int|string}  $data
     */
    public function updateCatalogItem(
        Supplier $supplier,
        array $data,
        User $actor,
        ?string $ipAddress = null
    ): SupplierCatalog {
        $catalogItem = SupplierCatalog::query()
            ->with('item')
            ->findOrFail((int) $data['catalog_id']);

        if ((int) $catalogItem->supplier_id !== (int) $supplier->id) {
            abort(403, 'You are not authorized to modify another supplier\'s catalog item.');
        }

        return DB::transaction(function () use ($catalogItem, $data, $actor, $ipAddress): SupplierCatalog {
            $catalogItem->unit_price = round((float) $data['unit_price'], 2);
            $catalogItem->lead_time_days = (int) $data['lead_time_days'];
            $catalogItem->available_quantity = round((float) $data['available_quantity'], 2);
            $catalogItem->is_active = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            $catalogItem->save();

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'supplier_catalog.updated',
                'description' => sprintf(
                    'Updated catalog item %s (%s): price %.2f, lead %d days, qty %.2f, active=%s.',
                    $catalogItem->item?->sku ?? '#'.$catalogItem->item_id,
                    $catalogItem->item?->name ?? 'Item',
                    (float) $catalogItem->unit_price,
                    $catalogItem->lead_time_days,
                    (float) $catalogItem->available_quantity,
                    $catalogItem->is_active ? 'true' : 'false'
                ),
                'subject_type' => SupplierCatalog::class,
                'subject_id' => $catalogItem->id,
                'ip_address' => $ipAddress,
            ]);

            return $catalogItem->fresh(['item.category']);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCatalogEntry(SupplierCatalog $entry): array
    {
        return [
            'id' => $entry->id,
            'sku' => $entry->item?->sku ?? '—',
            'name' => $entry->item?->name ?? '—',
            'category' => $entry->item?->category?->name ?? 'General',
            'unit' => $entry->item?->unit ?? 'units',
            'unit_price' => (float) $entry->unit_price,
            'lead_time_days' => (int) $entry->lead_time_days,
            'available_quantity' => (float) $entry->available_quantity,
            'is_active' => (bool) $entry->is_active,
            'updated_at' => $entry->updated_at?->format('Y-m-d') ?? '—',
        ];
    }
}
