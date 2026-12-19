<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierCatalog;
use App\Models\SupplierDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SupplierProfileService
{
    /**
     * Supplier profile with a summary of the records only this supplier can access.
     *
     * @return array<string, mixed>
     */
    public function getProfile(Supplier $supplier): array
    {
        return [
            'company_name' => $supplier->company_name,
            'contact_name' => $supplier->contact_name,
            'email' => $supplier->email,
            'phone' => $supplier->phone,
            'address' => $supplier->address,
            'tax_id' => $supplier->tax_id,
            'login_email' => $supplier->user?->email,
            'records' => [
                'purchase_orders' => PurchaseOrder::query()->where('supplier_id', $supplier->id)->count(),
                'catalog_items' => SupplierCatalog::query()->where('supplier_id', $supplier->id)->count(),
                'documents' => SupplierDocument::query()->where('supplier_id', $supplier->id)->count(),
            ],
        ];
    }

    /**
     * Recent access and change history for this supplier's own account.
     *
     * @return array<int, array<string, string>>
     */
    public function getAccessHistory(User $user, int $limit = 10): array
    {
        return ActivityLog::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'action' => $log->action,
                'description' => (string) $log->description,
                'ip_address' => $log->ip_address ?? '—',
                'recorded_at' => $log->created_at?->format('Y-m-d h:i A') ?? '—',
            ])
            ->all();
    }

    /**
     * Update the supplier's own profile. Ownership is guaranteed by the caller resolving
     * the supplier from the authenticated user.
     *
     * @param  array{company_name: string, contact_name: string, email: string, phone?: string|null, address?: string|null, tax_id?: string|null}  $data
     */
    public function updateProfile(Supplier $supplier, array $data, User $actor, ?string $ipAddress = null): Supplier
    {
        return DB::transaction(function () use ($supplier, $data, $actor, $ipAddress): Supplier {
            $supplier->fill([
                'company_name' => $data['company_name'],
                'contact_name' => $data['contact_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'tax_id' => $data['tax_id'] ?? null,
            ])->save();

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'supplier_profile.updated',
                'description' => "Updated supplier profile for {$supplier->company_name}.",
                'subject_type' => Supplier::class,
                'subject_id' => $supplier->id,
                'ip_address' => $ipAddress,
            ]);

            return $supplier->fresh();
        });
    }
}
