@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Stock Availability & Inventory Locations</h2>
            <p class="text-muted mb-0">View live item quantities, availability status, and aisle placement.</p>
        </div>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Stock Sheet
        </button>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('stock.index') }}" method="GET" class="row g-3">
                <div class="col-md-5">
                    <label for="search" class="form-label small fw-semibold text-muted">Search Item / SKU</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="Search by SKU, product name...">
                </div>
                <div class="col-md-4">
                    <label for="location" class="form-label small fw-semibold text-muted">Filter by Location</label>
                    <select id="location" name="location" class="form-select">
                        <option value="">All Locations</option>
                        <option value="Warehouse A - Aisle 1">Warehouse A - Aisle 1</option>
                        <option value="Warehouse A - Aisle 3">Warehouse A - Aisle 3</option>
                        <option value="Warehouse B - Zone C">Warehouse B - Zone C</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-secondary w-100 me-2">Filter</button>
                    <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Inventory Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">SKU</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Storage Location</th>
                            <th class="text-center">Quantity on Hand</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stocks as $item)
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
                                <td class="text-center fw-bold fs-6">
                                    {{ $item['quantity'] }}
                                </td>
                                <td class="text-center">
                                    @if($item['status'] === 'In Stock')
                                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">In Stock</span>
                                    @elseif($item['status'] === 'Low Stock')
                                        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">Low Stock</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">Out of Stock</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    No stock items match your search parameters.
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