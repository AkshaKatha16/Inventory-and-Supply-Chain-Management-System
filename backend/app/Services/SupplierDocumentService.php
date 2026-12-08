<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SupplierDocumentService
{
    public const DISK = 'local';

    /**
     * Retrieve documents belonging strictly to the given supplier.
     *
     * @param  array{search?: string|null, document_type?: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getDocumentsForSupplier(Supplier $supplier, array $filters = []): array
    {
        $documents = SupplierDocument::query()
            ->with(['purchaseOrder', 'uploader'])
            ->where('supplier_id', $supplier->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $typeFilter = strtolower(trim((string) ($filters['document_type'] ?? '')));

        return $documents
            ->map(fn (SupplierDocument $document): array => $this->formatDocument($document))
            ->filter(function (array $document) use ($search, $typeFilter): bool {
                if ($typeFilter !== '' && $document['document_type'] !== $typeFilter) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower($document['original_name'].' '.$document['po_number'].' '.$document['type_label']);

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
     * Purchase orders the supplier may attach documents to (own orders only).
     *
     * @return array<int, array{id: int, po_number: string}>
     */
    public function getAttachableOrders(Supplier $supplier): array
    {
        return PurchaseOrder::query()
            ->where('supplier_id', $supplier->id)
            ->whereNotIn('status', [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_CANCELLED])
            ->orderByDesc('ordered_at')
            ->get(['id', 'po_number'])
            ->map(fn (PurchaseOrder $order): array => ['id' => $order->id, 'po_number' => $order->po_number])
            ->all();
    }

    /**
     * Store an uploaded invoice or compliance file on the private disk.
     *
     * @param  array{document_type: string, purchase_order_id?: int|string|null}  $data
     */
    public function storeDocument(
        Supplier $supplier,
        array $data,
        UploadedFile $file,
        User $actor,
        ?string $ipAddress = null
    ): SupplierDocument {
        $purchaseOrderId = ! empty($data['purchase_order_id']) ? (int) $data['purchase_order_id'] : null;

        if ($purchaseOrderId !== null) {
            $order = PurchaseOrder::query()->findOrFail($purchaseOrderId);

            if ((int) $order->supplier_id !== (int) $supplier->id) {
                abort(403, 'You are not authorized to attach documents to this purchase order.');
            }
        }

        $path = $file->store('supplier-documents/'.$supplier->id, self::DISK);

        try {
            return DB::transaction(function () use ($supplier, $data, $file, $actor, $ipAddress, $path, $purchaseOrderId): SupplierDocument {
                $document = SupplierDocument::query()->create([
                    'supplier_id' => $supplier->id,
                    'purchase_order_id' => $purchaseOrderId,
                    'uploaded_by' => $actor->id,
                    'document_type' => $data['document_type'],
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                ]);

                ActivityLog::query()->create([
                    'user_id' => $actor->id,
                    'action' => 'supplier_document.uploaded',
                    'description' => sprintf(
                        'Uploaded %s document "%s"%s.',
                        $document->document_type,
                        $document->original_name,
                        $purchaseOrderId ? ' for purchase order #'.$purchaseOrderId : ''
                    ),
                    'subject_type' => SupplierDocument::class,
                    'subject_id' => $document->id,
                    'ip_address' => $ipAddress,
                ]);

                return $document;
            });
        } catch (\Throwable $e) {
            // Do not leave an orphaned file behind when the database write fails.
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }
    }

    /**
     * Return the stored file for download after checking ownership (F12 restricted access).
     */
    public function resolveDownload(Supplier $supplier, SupplierDocument $document, User $actor, ?string $ipAddress = null): string
    {
        if ((int) $document->supplier_id !== (int) $supplier->id) {
            abort(403, 'You are not authorized to access this document.');
        }

        abort_unless(Storage::disk(self::DISK)->exists($document->file_path), 404, 'The stored file could not be found.');

        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'supplier_document.downloaded',
            'description' => "Downloaded document \"{$document->original_name}\".",
            'subject_type' => SupplierDocument::class,
            'subject_id' => $document->id,
            'ip_address' => $ipAddress,
        ]);

        return Storage::disk(self::DISK)->path($document->file_path);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDocument(SupplierDocument $document): array
    {
        return [
            'id' => $document->id,
            'document_type' => $document->document_type,
            'type_label' => match ($document->document_type) {
                SupplierDocument::TYPE_INVOICE => 'Shipping Invoice',
                SupplierDocument::TYPE_COMPLIANCE => 'Compliance Document',
                default => 'Other',
            },
            'original_name' => $document->original_name,
            'po_number' => $document->purchaseOrder?->po_number ?? '—',
            'uploaded_by' => $document->uploader?->name ?? '—',
            'uploaded_at' => $document->created_at?->format('Y-m-d h:i A') ?? '—',
        ];
    }
}
