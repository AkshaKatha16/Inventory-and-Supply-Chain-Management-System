@extends('layouts.app')

@section('title', 'Delivery Vehicles Availability & Status')
@section('heading', 'Delivery Vehicles & Fleet Status')

@section('content')
@php
    $vehicles = $vehicles ?? [
        [
            'registration_number' => 'TRK-1042',
            'type' => 'Heavy Box Truck (10T)',
            'status' => 'in_transit',
            'capacity' => 10000,
            'last_service_at' => '2026-10-28',
            'assigned_shipment' => 'TRK-88211 (PO-9925)',
            'route' => 'Hub East → Warehouse A Dock 1',
            'driver' => 'F. Hossain',
        ],
        [
            'registration_number' => 'VAN-2088',
            'type' => 'Cargo Van (2.5T)',
            'status' => 'available',
            'capacity' => 2500,
            'last_service_at' => '2026-11-15',
            'assigned_shipment' => null,
            'route' => 'Ready at Warehouse A Bay 4',
            'driver' => 'Standby Pool',
        ],
        [
            'registration_number' => 'TRK-1095',
            'type' => 'Refrigerated Truck (8T)',
            'status' => 'available',
            'capacity' => 8000,
            'last_service_at' => '2026-11-18',
            'assigned_shipment' => null,
            'route' => 'Ready at Cold Storage Bay 2',
            'driver' => 'Standby Pool',
        ],
        [
            'registration_number' => 'FLT-3011',
            'type' => 'Flatbed Hauler (15T)',
            'status' => 'maintenance',
            'capacity' => 15000,
            'last_service_at' => '2026-11-27',
            'assigned_shipment' => null,
            'route' => 'Fleet Workshop — Brake Inspection',
            'driver' => 'Out of Service',
        ],
        [
            'registration_number' => 'VAN-2104',
            'type' => 'Express Courier Van (1.8T)',
            'status' => 'in_transit',
            'capacity' => 1800,
            'last_service_at' => '2026-11-05',
            'assigned_shipment' => 'TRK-88210 (PO-9921)',
            'route' => 'Port Gate → Warehouse A Dock 2',
            'driver' => 'R. Uddin',
        ],
    ];

    $vehicleCollection = collect($vehicles);
    $totalVehicles = $vehicleCollection->count();
    $availableCount = $vehicleCollection->filter(fn ($v) => strtolower((string) data_get($v, 'status', '')) === 'available')->count();
    $inTransitCount = $vehicleCollection->filter(fn ($v) => strtolower((string) data_get($v, 'status', '')) === 'in_transit')->count();
    $maintenanceCount = $vehicleCollection->filter(fn ($v) => strtolower((string) data_get($v, 'status', '')) === 'maintenance')->count();
@endphp

<div class="container-fluid py-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Delivery Vehicles Availability & Status</h2>
            <p class="text-muted mb-0">Monitor real-time availability, load capacity, service readiness, and active dispatch assignments across the fleet.</p>
        </div>
        <span class="badge bg-light text-dark border px-3 py-2">
            <i class="bi bi-truck me-1"></i> {{ $availableCount }} of {{ $totalVehicles }} Vehicles Available
        </span>
    </div>

    <!-- Fleet Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Total Fleet</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $totalVehicles }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Available for Dispatch</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $availableCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">In Transit</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $inTransitCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Under Maintenance</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ $maintenanceCount }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Controls -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="vehicleSearch" class="form-label small fw-semibold text-muted">Search Registration / Vehicle Type / Driver</label>
                    <input type="text" id="vehicleSearch" class="form-control" placeholder="e.g. TRK-1042, Refrigerated, Van...">
                </div>
                <div class="col-md-4">
                    <label for="vehicleStatusFilter" class="form-label small fw-semibold text-muted">Filter by Status</label>
                    <select id="vehicleStatusFilter" class="form-select">
                        <option value="">All Vehicle Statuses</option>
                        <option value="available">Available</option>
                        <option value="in_transit">In Transit</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="button" id="resetVehicleFilters" class="btn btn-outline-secondary w-100">Reset Filters</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Vehicle Fleet Status Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Fleet Availability Roster</h5>
            <small class="text-muted">Updated for dispatch planning</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Registration No.</th>
                            <th>Vehicle Type</th>
                            <th class="text-center">Capacity (kg)</th>
                            <th>Current Assignment / Location</th>
                            <th>Last Service Date</th>
                            <th class="text-center">Availability Status</th>
                            <th style="min-width: 320px;">Update Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehicles as $vehicle)
                            @php
                                $status = strtolower((string) data_get($vehicle, 'status', 'available'));
                                $reg = data_get($vehicle, 'registration_number', '—');
                                $type = data_get($vehicle, 'type', '—');
                                $capacity = data_get($vehicle, 'capacity');
                                $lastService = data_get($vehicle, 'last_service_at', 'N/A');
                                $assigned = data_get($vehicle, 'assigned_shipment');
                                $route = data_get($vehicle, 'route', '—');
                                $driver = data_get($vehicle, 'driver', '—');
                                $vehicleId = data_get($vehicle, 'id');
                            @endphp
                            <tr
                                class="vehicle-row"
                                data-status="{{ $status }}"
                                data-search="{{ strtolower($reg . ' ' . $type . ' ' . $route . ' ' . $driver) }}"
                            >
                                <td class="ps-4 font-monospace fw-bold text-primary">{{ $reg }}</td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $type }}</span><br>
                                    <small class="text-muted">Operator: {{ $driver }}</small>
                                </td>
                                <td class="text-center fw-semibold">
                                    {{ $capacity !== null ? number_format((float) $capacity, 0) : '—' }}
                                </td>
                                <td>
                                    @if($assigned)
                                        <span class="fw-semibold text-dark">{{ $assigned }}</span><br>
                                    @endif
                                    <small class="text-muted">{{ $route }}</small>
                                </td>
                                <td>{{ $lastService ?: 'Not recorded' }}</td>
                                <td class="text-center">
                                    @if($status === 'available')
                                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                                            <i class="bi bi-check-circle-fill me-1"></i> Available
                                        </span>
                                    @elseif($status === 'in_transit')
                                        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                                            <i class="bi bi-truck me-1"></i> In Transit
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">
                                            <i class="bi bi-wrench-adjustable me-1"></i> Maintenance
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($vehicleId)
                                        <form method="POST" action="{{ route('logistics.vehicles.status', $vehicleId) }}" class="d-flex flex-column gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-select form-select-sm" aria-label="Status for {{ $reg }}">
                                                @foreach(['available' => 'Available', 'in_transit' => 'In Transit', 'maintenance' => 'Maintenance'] as $value => $label)
                                                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="current_location" class="form-control form-control-sm"
                                                   placeholder="Location" maxlength="255"
                                                   value="{{ data_get($vehicle, 'current_location') }}">
                                            <input type="text" name="driver_name" class="form-control form-control-sm"
                                                   placeholder="Driver" maxlength="255"
                                                   value="{{ data_get($vehicle, 'driver_name') }}">
                                            <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No delivery vehicles registered in the fleet.</td>
                            </tr>
                        @endforelse
                        <tr id="emptyVehicleFilterRow" class="d-none">
                            <td colspan="7" class="text-center py-4 text-muted">No vehicles match your search or status filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('vehicleSearch');
    const statusSelect = document.getElementById('vehicleStatusFilter');
    const resetBtn = document.getElementById('resetVehicleFilters');
    const rows = Array.from(document.querySelectorAll('.vehicle-row'));
    const emptyRow = document.getElementById('emptyVehicleFilterRow');

    function filterVehicles() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const status = statusSelect.value;
        let visible = 0;

        rows.forEach(row => {
            const matchSearch = !query || (row.dataset.search || '').includes(query);
            const matchStatus = !status || row.dataset.status === status;
            const show = matchSearch && matchStatus;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    [searchInput, statusSelect].forEach(el => {
        if (el) el.addEventListener('input', filterVehicles);
        if (el) el.addEventListener('change', filterVehicles);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            statusSelect.value = '';
            filterVehicles();
        });
    }
});
</script>
@endsection
