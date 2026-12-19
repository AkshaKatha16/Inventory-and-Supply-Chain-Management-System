<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['registration_number', 'type', 'status', 'capacity', 'last_service_at', 'driver_name', 'current_location'])]
class Vehicle extends Model
{
    public const STATUS_AVAILABLE = 'available';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_MAINTENANCE = 'maintenance';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'decimal:2',
            'last_service_at' => 'date',
        ];
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function activeShipment(): HasOne
    {
        return $this->hasOne(Shipment::class)->ofMany(
            ['id' => 'max'],
            function ($query): void {
                $query->whereIn('status', [
                    Shipment::STATUS_DISPATCHED,
                    Shipment::STATUS_IN_TRANSIT,
                    Shipment::STATUS_DELAYED,
                ]);
            }
        );
    }
}
