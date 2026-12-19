<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Logistics\UpdateVehicleStatusRequest;
use App\Models\Vehicle;
use App\Services\VehicleFleetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(
        private readonly VehicleFleetService $vehicleFleetService
    ) {}

    /**
     * Display delivery vehicles availability, assignments, and fleet status.
     */
    public function index(Request $request): View
    {
        $vehicles = $this->vehicleFleetService->getFleetStatus(
            $request->only(['search', 'status'])
        );

        return view('logistics.vehicles', compact('vehicles'));
    }

    /**
     * Update a vehicle's availability status, location, or operator.
     */
    public function updateStatus(UpdateVehicleStatusRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validated();

        $this->vehicleFleetService->updateVehicleStatus(
            $vehicle,
            $request->user(),
            $validated['status'],
            $validated['current_location'] ?? null,
            $validated['driver_name'] ?? null,
            $request->ip()
        );

        return redirect()
            ->route('logistics.vehicles')
            ->with('success', "Vehicle {$vehicle->registration_number} status updated.");
    }
}
