<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['warehouse_id', 'item_id', 'user_id', 'type', 'quantity', 'reason', 'reference', 'occurred_at'])]
class StockTransaction extends Model
{
    public const TYPE_ARRIVAL = 'arrival';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_WRITE_OFF = 'write_off';

    /** Outbound issue of stock (stored as a negative quantity). */
    public const TYPE_ISSUE = 'issue';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
