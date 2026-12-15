<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'sku', 'name', 'description', 'unit', 'barcode'])]
class Item extends Model
{
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function catalogs(): HasMany
    {
        return $this->hasMany(SupplierCatalog::class);
    }

    public function barcodeLabels(): HasMany
    {
        return $this->hasMany(BarcodeLabel::class);
    }
}
