@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Inventory Operations & Movements</h2>
        <p class="text-muted mb-0">Record new stock arrivals, process inventory adjustments, and view recent sorting logs.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- Card 1: Record Stock Arrival -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-box-arrow-in-down me-2"></i>Record Stock Arrival</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('inventory.arrival') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="arrival_sku" class="form-label small fw-semibold">Item SKU or Name</label>
                            <input type="text" class="form-control" id="arrival_sku" name="sku" placeholder="e.g. SKU-1001" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="arrival_qty" class="form-label small fw-semibold">Quantity Arrived</label>
                                <input type="number" class="form-control" id="arrival_qty" name="quantity" min="1" placeholder="e.g. 50" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="arrival_location" class="form-label small fw-semibold">Target Location</label>
                                <select class="form-select" id="arrival_location" name="location" required>
                                    <option value="">Select location...</option>
                                    <option value="Warehouse A - Aisle 1">Warehouse A - Aisle 1</option>
                                    <option value="Warehouse A - Aisle 3">Warehouse A - Aisle 3</option>
                                    <option value="Warehouse B - Zone C">Warehouse B - Zone C</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="arrival_notes" class="form-label small fw-semibold">Supplier / Shipment Ref Notes</label>
                            <input type="text" class="form-control" id="arrival_notes" name="notes" placeholder="e.g. PO-9921 from Global Suppliers">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Stock Arrival</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Card 2: Stock Adjustment -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-warning-emphasis"><i class="bi bi-sliders me-2"></i>Conduct Stock Adjustment</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('inventory.adjustment') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="adj_sku" class="form-label small fw-semibold">Item SKU</label>
                            <input type="text" class="form-control" id="adj_sku" name="sku" placeholder="e.g. SKU-1002" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="adj_type" class="form-label small fw-semibold">Adjustment Type</label>
                                <select class="form-select" id="adj_type" name="type" required>
                                    <option value="damage">Damaged / Defective</option>
                                    <option value="loss">Missing / Lost</option>
                                    <option value="audit_correction">Audit Count Correction</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="adj_qty" class="form-label small fw-semibold">Quantity Adjustment</label>
                                <input type="number" class="form-control" id="adj_qty" name="quantity" placeholder="e.g. -2 or +5" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="adj_reason" class="form-label small fw-semibold">Reason / Description</label>
                            <input type="text" class="form-control" id="adj_reason" name="reason" placeholder="e.g. Forklift drop damage in aisle" required>
                        </div>
                        <button type="submit" class="btn btn-warning w-100">Apply Adjustment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Operations Log Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Recent Movement & Sorting Logs</h5>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" style="width: 180px;">
                    <option value="">Sort By: Newest</option>
                    <option value="sku">Sort By: SKU</option>
                    <option value="type">Sort By: Operation Type</option>
                </select>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Log ID</th>
                            <th>Operation Type</th>
                            <th>SKU & Item Name</th>
                            <th>Quantity Change</th>
                            <th>Location</th>
                            <th>Timestamp</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOperations as $op)
                            <tr>
                                <td class="ps-4 fw-bold">#{{ $op['id'] }}</td>
                                <td>
                                    @if($op['type'] === 'Stock Arrival')
                                        <span class="badge bg-success-subtle text-success">{{ $op['type'] }}</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis">{{ $op['type'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-monospace fw-bold">{{ $op['sku'] }}</span><br>
                                    <small class="text-muted">{{ $op['item_name'] }}</small>
                                </td>
                                <td><span class="fw-bold">{{ $op['quantity_changed'] }}</span></td>
                                <td>{{ $op['location'] }}</td>
                                <td><small class="text-muted">{{ $op['timestamp'] }}</small></td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $op['status'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No recent arrival or adjustment records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection