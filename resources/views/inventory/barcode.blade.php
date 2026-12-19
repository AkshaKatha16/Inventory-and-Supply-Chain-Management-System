@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Barcode Tags & Scan Logs</h2>
        <p class="text-muted mb-0">Generate printable barcode tags for inventory items and monitor real-time scan activity logs.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- Barcode Generator Card -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-upc-scan me-2"></i>Print Barcode Tag</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('barcode.print') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="barcode_sku" class="form-label small fw-semibold">Select Item SKU</label>
                            <select class="form-select" id="barcode_sku" name="sku" required>
                                <option value="">Choose item SKU...</option>
                                <option value="SKU-1001">SKU-1001 - Industrial Steel Pipe 2"</option>
                                <option value="SKU-1002">SKU-1002 - Cardboard Box (Large)</option>
                                <option value="SKU-1003">SKU-1003 - Heavy Duty Pallet Jack</option>
                                <option value="SKU-1004">SKU-1004 - Safety Gloves (L)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="label_qty" class="form-label small fw-semibold">Number of Labels to Print</label>
                            <input type="number" class="form-control" id="label_qty" name="quantity" min="1" value="1" required>
                        </div>
                        <div class="mb-3">
                            <label for="printer_select" class="form-label small fw-semibold">Target Label Printer</label>
                            <select class="form-select" id="printer_select" name="printer">
                                <option value="thermal_01">Warehouse A - Thermal Printer #1</option>
                                <option value="thermal_02">Warehouse B - Thermal Printer #2</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mt-2">
                            <i class="bi bi-printer me-1"></i> Print Barcode Tags
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Quick Preview Mock Card -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100 bg-light d-flex align-items-center justify-content-center text-center p-4">
                <div class="card-body">
                    <i class="bi bi-upc fs-1 text-secondary mb-2"></i>
                    <h5 class="fw-bold text-dark font-monospace">||||| | |||| ||| |||||||</h5>
                    <p class="text-muted small mb-3">SKU-1001 • Industrial Steel Pipe 2"</p>
                    <span class="badge bg-white text-dark border px-3 py-2">Preview Tag Template (A4 / Thermal Roll)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Scan Logs Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Recent Item Scan Logs</h5>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.location.reload()">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh Logs
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Scan ID</th>
                            <th>SKU & Item Name</th>
                            <th>Scanned By</th>
                            <th>Action Type</th>
                            <th>Timestamp</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($scanLogs as $log)
                            <tr>
                                <td class="ps-4 font-monospace fw-bold">{{ $log['scan_id'] }}</td>
                                <td>
                                    <span class="font-monospace fw-bold">{{ $log['sku'] }}</span><br>
                                    <small class="text-muted">{{ $log['item_name'] }}</small>
                                </td>
                                <td>{{ $log['scanned_by'] }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $log['action'] }}</span>
                                </td>
                                <td><small class="text-muted">{{ $log['timestamp'] }}</small></td>
                                <td class="text-center">
                                    <span class="badge bg-success-subtle text-success">Verified</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No scan logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection