<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VehicleFleetService
{
    /**
     * Retrieve fleet vehicles with current shipment assignments and availability status.
     *
     * @param  array{search?: string|null, status?: string|null}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getFleetStatus(array $filters = []): array
    {
        $vehicles = Vehicle::query()
            ->with(['activeShipment.purchaseOrder.warehouse'])
            ->orderBy('registration_number')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));

        return $vehicles
            ->map(fn (Vehicle $vehicle): array => $this->formatVehicle($vehicle))
            ->filter(function (array $entry) use ($search, $statusFilter): bool {
                if ($statusFilter !== '' && strtolower((string) $entry['status']) !== $statusFilter) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $entry['registration_number'],
                        $entry['type'],
                        (string) ($entry['assigned_shipment'] ?? ''),
                        $entry['route'],
                        $entry['driver'],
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
     * Update a vehicle's operational availability status, route/location, and assigned driver.
     */
    public function updateVehicleStatus(
        Vehicle $vehicle,
        User $actor,
        string $status,
        ?string $location = null,
        ?string $driver = null,
        ?string $ipAddress = null
    ): Vehicle {
        return DB::transaction(function () use ($vehicle, $actor, $status, $location, $driver, $ipAddress): Vehicle {
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($vehicle->id);

            $hasActiveShipment = Shipment::query()
                ->where('vehicle_id', $vehicle->id)
                ->whereIn('status', [
                    Shipment::STATUS_DISPATCHED,
                    Shipment::STATUS_IN_TRANSIT,
                    Shipment::STATUS_DELAYED,
                ])
                ->exists();

            if ($hasActiveShipment && $status !== Vehicle::STATUS_IN_TRANSIT) {
                throw ValidationException::withMessages([
                    'status' => "Vehicle {$vehicle->registration_number} is assigned to an active shipment and must stay In Transit until it is delivered.",
                ]);
            }

            if (! $hasActiveShipment && $status === Vehicle::STATUS_IN_TRANSIT) {
                throw ValidationException::withMessages([
                    'status' => "Vehicle {$vehicle->registration_number} has no active shipment, so it cannot be set to In Transit manually.",
                ]);
            }

            $previousStatus = $vehicle->status;
            $vehicle->status = $status;

            if ($location !== null && trim($location) !== '') {
                $vehicle->current_location = trim($location);
            }

            if ($driver !== null && trim($driver) !== '') {
                $vehicle->driver_name = trim($driver);
            }

            if ($previousStatus === Vehicle::STATUS_MAINTENANCE && $status === Vehicle::STATUS_AVAILABLE) {
                $vehicle->last_service_at = now()->toDateString();
            }

            $vehicle->save();

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'vehicle.status.updated',
                'description' => sprintf(
                    'Updated vehicle %s status from %s to %s.',
                    $vehicle->registration_number,
                    $previousStatus,
                    $status
                ),
                'subject_type' => Vehicle::class,
                'subject_id' => $vehicle->id,
                'ip_address' => $ipAddress,
            ]);

            return $vehicle->fresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatVehicle(Vehicle $vehicle): array
    {
        $activeShipment = $vehicle->activeShipment;
        $poNumber = $activeShipment?->purchaseOrder?->po_number;

        $assignedShipment = null;
        if ($activeShipment !== null) {
            $assignedShipment = $poNumber !== null
                ? "{$activeShipment->tracking_number} ({$poNumber})"
                : $activeShipment->tracking_number;
        }

        $route = $vehicle->current_location;
        if ($route === null || $route === '') {
            if ($activeShipment !== null) {
                $destination = $activeShipment->purchaseOrder?->warehouse?->name ?? 'Destination Warehouse';
                $route = "En route to {$destination}";
            } elseif ($vehicle->status === Vehicle::STATUS_MAINTENANCE) {
                $route = 'Fleet Workshop — Scheduled Maintenance';
            } else {
                $route = 'Standby at Dispatch Yard';
            }
        }

        $driver = $vehicle->driver_name;
        if ($driver === null || $driver === '') {
            if ($vehicle->status === Vehicle::STATUS_MAINTENANCE) {
                $driver = 'Out of Service';
            } else {
                $driver = 'Not assigned';
            }
        }

        return [
            'id' => $vehicle->id,
            'registration_number' => $vehicle->registration_number,
            'type' => $vehicle->type,
            'status' => strtolower((string) $vehicle->status),
            'capacity' => $vehicle->capacity !== null ? (float) $vehicle->capacity : null,
            'last_service_at' => $vehicle->last_service_at?->format('Y-m-d'),
            'assigned_shipment' => $assignedShipment,
            'route' => $route,
            'driver' => $driver,
            'current_location' => $vehicle->current_location,
            'driver_name' => $vehicle->driver_name,
        ];
    }
}
