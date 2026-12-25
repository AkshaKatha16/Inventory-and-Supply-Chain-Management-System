<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['supplier_id', 'purchase_order_id', 'uploaded_by', 'document_type', 'original_name', 'file_path'])]
class SupplierDocument extends Model
{
    public const TYPE_INVOICE = 'invoice';

    public const TYPE_COMPLIANCE = 'compliance';

    public const TYPE_OTHER = 'other';

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
