@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1 text-danger">Inventory Threshold Warnings</h2>
            <p class="text-muted mb-0">Monitor stock levels that have breached minimum operating limits requiring attention.</p>
        </div>
        <div class="alert alert-danger py-2 px-3 mb-0 d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
            <div><strong>3 Items</strong> require immediate restock action.</div>
        </div>
    </div>

    <!-- Threshold Warning Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-dark">Active Low Stock Alerts</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">SKU</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Storage Location</th>
                            <th class="text-center">Current Qty</th>
                            <th class="text-center">Min Threshold</th>
                            <th class="text-center">Alert Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStockItems as $item)
                            <tr>
                                <td class="ps-4 font-monospace fw-bold">{{ $item['sku'] }}</td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $item['name'] }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $item['category'] }}</span>
                                </td>
                                <td>
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                    {{ $item['location'] }}
                                </td>
                                <td class="text-center fw-bold text-danger fs-6">
                                    {{ $item['quantity'] }}
                                </td>
                                <td class="text-center text-muted fw-semibold">
                                    {{ $item['min_threshold'] }}
                                </td>
                                <td class="text-center">
                                    @if($item['severity'] === 'Out of Stock')
                                        <span class="badge bg-danger px-3 py-2 rounded-pill">Out of Stock</span>
                                    @else
                                        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Critical Low</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('inventory.operations') }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-plus-circle me-1"></i> Restock
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-success fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i> All inventory items are above safe threshold limits.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection