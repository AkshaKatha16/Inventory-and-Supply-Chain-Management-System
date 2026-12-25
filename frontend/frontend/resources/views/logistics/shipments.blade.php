@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Shipment Tracking & Vendor Dispatches</h2>
        <p class="text-muted mb-0">Upload shipping manifests, link tracking details to purchase orders, and monitor transit statuses.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- Upload Manifest Card -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-cloud-arrow-up me-2"></i>Upload Shipping Manifest</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('logistics.manifest.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="po_ref" class="form-label small fw-semibold">Purchase Order (PO) Reference</label>
                            <input type="text" class="form-control" id="po_ref" name="po_ref" placeholder="e.g. PO-9921" required>
                        </div>
                        <div class="mb-3">
                            <label for="tracking_no" class="form-label small fw-semibold">Tracking Number / Waybill</label>
                            <input type="text" class="form-control" id="tracking_no" name="tracking_no" placeholder="e.g. TRK-88210" required>
                        </div>
                        <div class="mb-3">
                            <label for="vendor_name" class="form-label small fw-semibold">Vendor / Supplier Name</label>
                            <input type="text" class="form-control" id="vendor_name" name="vendor_name" placeholder="e.g. Global Steel Suppliers" required>
                        </div>
                        <div class="mb-3">
                            <label for="manifest_file" class="form-label small fw-semibold">Manifest Document (PDF / Scan)</label>
                            <input type="file" class="form-control" id="manifest_file" name="manifest_file" accept=".pdf,.jpg,.png" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Upload & Link Manifest</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Quick Summary Metrics Card -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100 p-4">
                <div class="card-body d-flex flex-column justify-content-center">
                    <h5 class="fw-bold text-dark mb-3">Logistics Coordinator Overview</h5>
                    <p class="text-muted mb-4">Ensure all incoming vendor dispatches have verified manifest documentation linked prior to warehouse arrival intake.</p>
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="p-3 bg-light rounded border">
                                <h3 class="fw-bold text-primary mb-1">2</h3>
                                <small class="text-muted">In Transit</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded border">
                                <h3 class="fw-bold text-warning mb-1">1</h3>
                                <small class="text-muted">Dispatched</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded border">
                                <h3 class="fw-bold text-success mb-1">1</h3>
                                <small class="text-muted">Delivered</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Shipments & Dispatch Schedule Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Active Shipment Tracking & Manifests</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tracking No.</th>
                            <th>PO Reference</th>
                            <th>Vendor</th>
                            <th>Manifest File</th>
                            <th>Estimated Delivery (ETA)</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shipments as $shipment)
                            <tr>
                                <td class="ps-4 font-monospace fw-bold text-primary">{{ $shipment['tracking_no'] }}</td>
                                <td><span class="fw-semibold">{{ $shipment['po_ref'] }}</span></td>
                                <td>{{ $shipment['vendor'] }}</td>
                                <td>
                                    <a href="#" class="text-decoration-none small">
                                        <i class="bi bi-file-earmark-pdf text-danger me-1"></i> {{ $shipment['manifest_file'] }}
                                    </a>
                                </td>
                                <td>{{ $shipment['eta'] }}</td>
                                <td class="text-center">
                                    @if($shipment['status'] === 'In Transit')
                                        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">In Transit</span>
                                    @elseif($shipment['status'] === 'Dispatched')
                                        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">Dispatched</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Delivered</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No shipment records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection