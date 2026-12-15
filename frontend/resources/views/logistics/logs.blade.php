@extends('layouts.app')

@section('title', 'Shipment History & Performance Logs')
@section('heading', 'Shipment History & Performance Logs')

@section('content')
@php
    $shipmentLogs = $shipmentLogs ?? [
        [
            'log_id' => 'LOG-4101',
            'tracking_number' => 'TRK-88205',
            'po_number' => 'PO-9918',
            'sku' => 'SKU-1004',
            'item_name' => 'Safety Gloves (L)',
            'quantity' => 450,
            'unit' => 'pairs',
            'vendor' => 'SafetyFirst Gear Co.',
            'carrier' => 'SwiftHaul Express',
            'category' => 'previous',
            'status' => 'delivered',
            'dispatched_at' => '2026-11-24 08:30 AM',
            'eta' => '2026-11-26 05:00 PM',
            'delivered_at' => '2026-11-26 02:15 PM',
            'transit_time' => '2d 5h',
            'performance' => 'On Time',
            'recorded_by' => 'A. Rahman (Logistics)',
            'message' => 'Signed off at Warehouse A Dock 1; full quantity verified.',
        ],
        [
            'log_id' => 'LOG-4102',
            'tracking_number' => 'TRK-88208',
            'po_number' => 'PO-9919',
            'sku' => 'SKU-1002',
            'item_name' => 'Cardboard Box (Large)',
            'quantity' => 1200,
            'unit' => 'units',
            'vendor' => 'Apex Packaging Ltd.',
            'carrier' => 'MetroFreight',
            'category' => 'previous',
            'status' => 'delivered',
            'dispatched_at' => '2026-11-22 10:00 AM',
            'eta' => '2026-11-24 12:00 PM',
            'delivered_at' => '2026-11-25 09:40 AM',
            'transit_time' => '2d 23h',
            'performance' => 'Delayed (+21h)',
            'recorded_by' => 'N. Sultana (Warehouse)',
            'message' => 'Delivered after overnight customs hold; zero damaged cartons.',
        ],
        [
            'log_id' => 'LOG-4103',
            'tracking_number' => 'TRK-88210',
            'po_number' => 'PO-9921',
            'sku' => 'SKU-1001',
            'item_name' => 'Industrial Steel Pipe 2"',
            'quantity' => 150,
            'unit' => 'lengths',
            'vendor' => 'Global Steel Suppliers',
            'carrier' => 'HeavyLine Logistics',
            'category' => 'current',
            'status' => 'delayed',
            'dispatched_at' => '2026-11-29 07:45 AM',
            'eta' => '2026-11-30 06:30 PM',
            'delivered_at' => null,
            'transit_time' => '38h (Ongoing)',
            'performance' => 'Delayed (+6h)',
            'recorded_by' => 'A. Rahman (Logistics)',
            'message' => 'Route congestion reported at regional weigh station.',
        ],
        [
            'log_id' => 'LOG-4104',
            'tracking_number' => 'TRK-88211',
            'po_number' => 'PO-9925',
            'sku' => 'SKU-1003',
            'item_name' => 'Heavy Duty Pallet Jack',
            'quantity' => 12,
            'unit' => 'units',
            'vendor' => 'Nordic Industrial Tools',
            'carrier' => 'Fleet TRK-1042',
            'category' => 'current',
            'status' => 'in_transit',
            'dispatched_at' => '2026-11-30 08:15 AM',
            'eta' => '2026-12-01 10:00 AM',
            'delivered_at' => null,
            'transit_time' => '15h (Ongoing)',
            'performance' => 'On Track',
            'recorded_by' => 'M. Karim (Logistics)',
            'message' => 'Cleared regional transit hub; approaching destination zone.',
        ],
    ];

    $logCollection = collect($shipmentLogs);
    $totalShipments = $logCollection->count();
    $currentCount = $logCollection->filter(fn ($l) => in_array(strtolower((string) data_get($l, 'status', '')), ['dispatched', 'in_transit', 'delayed'], true))->count();
    $previousCount = $logCollection->filter(fn ($l) => strtolower((string) data_get($l, 'status', '')) === 'delivered')->count();
    $onTimeCount = $logCollection->filter(fn ($l) => str_contains(strtolower((string) data_get($l, 'performance', '')), 'on time') || str_contains(strtolower((string) data_get($l, 'performance', '')), 'on track'))->count();
    $onTimeRate = $totalShipments > 0 ? round(($onTimeCount / $totalShipments) * 100) : 0;

    $hasFilterRoute = \Illuminate\Support\Facades\Route::has('logistics.logs');
@endphp

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Shipped Items Log & Performance Review</h2>
            <p class="text-muted mb-0">Formatted audit log of previously delivered and currently shipped items to evaluate carrier and dispatch performance.</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Performance Report
        </button>
    </div>

    <!-- Performance KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Total Logged Shipments</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $totalShipments }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Currently Shipped (Active)</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $currentCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Previously Shipped (Delivered)</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $previousCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">On-Time Performance</small>
                    <h3 class="fw-bold mb-0 mt-1 text-dark">{{ $onTimeRate }}%</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Scope Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ $hasFilterRoute ? route('logistics.logs') : '#' }}" method="GET" class="row g-3 align-items-end" id="shipmentLogFilterForm">
                <div class="col-md-4">
                    <label for="logSearch" class="form-label small fw-semibold text-muted">Search Item / SKU / Tracking / Vendor</label>
                    <input type="text" id="logSearch" name="search" value="{{ request('search') }}" class="form-control" placeholder="e.g. SKU-1001, TRK-88205, Apex...">
                </div>
                <div class="col-md-3">
                    <label for="logScope" class="form-label small fw-semibold text-muted">Shipment Period</label>
                    <select id="logScope" name="scope" class="form-select">
                        <option value="">All Shipped Items</option>
                        <option value="current" @selected(request('scope') === 'current')>Currently Shipped (In Transit / Delayed)</option>
                        <option value="previous" @selected(request('scope') === 'previous')>Previously Shipped (Delivered)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="logStatus" class="form-label small fw-semibold text-muted">Status</label>
                    <select id="logStatus" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="delivered" @selected(request('status') === 'delivered')>Delivered</option>
                        <option value="in_transit" @selected(request('status') === 'in_transit')>In Transit</option>
                        <option value="dispatched" @selected(request('status') === 'dispatched')>Dispatched</option>
                        <option value="delayed" @selected(request('status') === 'delayed')>Delayed</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="button" id="resetLogFilters" class="btn btn-outline-secondary w-100">Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Formatted Shipment Log Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="fw-bold mb-0">Formatted Shipment Item Log</h5>
            <div class="btn-group btn-group-sm" role="group" aria-label="Quick scope filter">
                <button type="button" class="btn btn-outline-primary active log-tab-btn" data-scope="">All</button>
                <button type="button" class="btn btn-outline-primary log-tab-btn" data-scope="current">Currently Shipped</button>
                <button type="button" class="btn btn-outline-primary log-tab-btn" data-scope="previous">Previously Shipped</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Log & Tracking</th>
                            <th>Shipped Item & Qty</th>
                            <th>Vendor / Carrier</th>
                            <th>Dispatch & Delivery Timeline</th>
                            <th>Transit & Performance</th>
                            <th class="text-center">Status</th>
                            <th class="pe-4">Latest Audit Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shipmentLogs as $log)
                            @php
                                $status = strtolower((string) data_get($log, 'status', 'in_transit'));
                                $scope = $status === 'delivered' ? 'previous' : 'current';
                                $perf = (string) data_get($log, 'performance', 'On Track');
                                $isDelayedPerf = str_contains(strtolower($perf), 'delay');
                                $searchIndex = strtolower(
                                    data_get($log, 'log_id', '') . ' ' .
                                    data_get($log, 'tracking_number', '') . ' ' .
                                    data_get($log, 'po_number', '') . ' ' .
                                    data_get($log, 'sku', '') . ' ' .
                                    data_get($log, 'item_name', '') . ' ' .
                                    data_get($log, 'vendor', '') . ' ' .
                                    data_get($log, 'carrier', '')
                                );
                            @endphp
                            <tr class="shipment-log-row" data-scope="{{ $scope }}" data-status="{{ $status }}" data-search="{{ $searchIndex }}">
                                <td class="ps-4">
                                    <span class="font-monospace fw-bold text-primary">{{ data_get($log, 'tracking_number', '—') }}</span><br>
                                    <small class="text-muted">{{ data_get($log, 'log_id', '—') }} • {{ data_get($log, 'po_number', '—') }}</small>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ data_get($log, 'item_name', '—') }}</span><br>
                                    <small class="text-muted font-monospace">{{ data_get($log, 'sku', '—') }}</small>
                                    <span class="badge bg-light text-dark border ms-1">
                                        {{ data_get($log, 'quantity', 0) }} {{ data_get($log, 'unit', 'units') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-semibold">{{ data_get($log, 'vendor', '—') }}</span><br>
                                    <small class="text-muted">{{ data_get($log, 'carrier', '—') }}</small>
                                </td>
                                <td class="small">
                                    <div><strong>Dispatched:</strong> {{ data_get($log, 'dispatched_at', '—') }}</div>
                                    <div><strong>ETA:</strong> {{ data_get($log, 'eta', '—') }}</div>
                                    <div>
                                        <strong>Delivered:</strong>
                                        {{ data_get($log, 'delivered_at') ?: 'In Progress' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ data_get($log, 'transit_time', '—') }}</div>
                                    <span class="badge {{ $isDelayedPerf ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                                        {{ $perf }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($status === 'delivered')
                                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Delivered</span>
                                    @elseif($status === 'delayed')
                                        <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">Delayed</span>
                                    @elseif($status === 'dispatched')
                                        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">Dispatched</span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">In Transit</span>
                                    @endif
                                </td>
                                <td class="pe-4 small">
                                    <div class="text-dark">{{ data_get($log, 'message', 'No notes recorded.') }}</div>
                                    <span class="text-muted">By {{ data_get($log, 'recorded_by', 'System') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No shipment logs available.</td>
                            </tr>
                        @endforelse
                        <tr id="emptyLogFilterRow" class="d-none">
                            <td colspan="7" class="text-center py-4 text-muted">No shipment logs match your filter criteria.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('logSearch');
    const scopeSelect = document.getElementById('logScope');
    const statusSelect = document.getElementById('logStatus');
    const resetBtn = document.getElementById('resetLogFilters');
    const tabBtns = Array.from(document.querySelectorAll('.log-tab-btn'));
    const rows = Array.from(document.querySelectorAll('.shipment-log-row'));
    const emptyRow = document.getElementById('emptyLogFilterRow');

    function filterLogs() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const scope = scopeSelect.value;
        const status = statusSelect.value;
        let visible = 0;

        rows.forEach(row => {
            const matchSearch = !query || (row.dataset.search || '').includes(query);
            const matchScope = !scope || row.dataset.scope === scope;
            const matchStatus = !status || row.dataset.status === status;
            const show = matchSearch && matchScope && matchStatus;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            tabBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            scopeSelect.value = btn.dataset.scope || '';
            filterLogs();
        });
    });

    [searchInput, scopeSelect, statusSelect].forEach(el => {
        if (el) el.addEventListener('input', filterLogs);
        if (el) el.addEventListener('change', function () {
            if (el === scopeSelect) {
                tabBtns.forEach(b => b.classList.toggle('active', (b.dataset.scope || '') === scopeSelect.value));
            }
            filterLogs();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            scopeSelect.value = '';
            statusSelect.value = '';
            tabBtns.forEach(b => b.classList.toggle('active', (b.dataset.scope || '') === ''));
            filterLogs();
        });
    }
});
</script>
@endsection
