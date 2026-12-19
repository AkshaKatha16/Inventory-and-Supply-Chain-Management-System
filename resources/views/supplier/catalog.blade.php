@extends('layouts.app')

@section('title', 'Supplier Catalog Management')
@section('heading', 'Catalog Pricing, Lead Times & Availability')

@section('content')
@php
    $catalogItems = $catalogItems ?? [
        [
            'id' => 101,
            'sku' => 'SKU-1001',
            'name' => 'Industrial Steel Pipe 2"',
            'category' => 'Hardware',
            'unit' => 'lengths',
            'unit_price' => 42.50,
            'lead_time_days' => 5,
            'available_quantity' => 600,
            'is_active' => true,
            'updated_at' => '2026-11-28',
        ],
        [
            'id' => 102,
            'sku' => 'SKU-1002',
            'name' => 'Cardboard Box (Large)',
            'category' => 'Packaging',
            'unit' => 'units',
            'unit_price' => 1.85,
            'lead_time_days' => 2,
            'available_quantity' => 5400,
            'is_active' => true,
            'updated_at' => '2026-11-29',
        ],
        [
            'id' => 103,
            'sku' => 'SKU-1004',
            'name' => 'Safety Gloves (L)',
            'category' => 'PPE',
            'unit' => 'pairs',
            'unit_price' => 4.20,
            'lead_time_days' => 3,
            'available_quantity' => 1200,
            'is_active' => true,
            'updated_at' => '2026-11-25',
        ],
        [
            'id' => 104,
            'sku' => 'SKU-1015',
            'name' => 'Reinforced Steel Pallet Rack Beam',
            'category' => 'Equipment',
            'unit' => 'units',
            'unit_price' => 68.00,
            'lead_time_days' => 12,
            'available_quantity' => 0,
            'is_active' => false,
            'updated_at' => '2026-11-20',
        ],
    ];

    $catalogCollection = collect($catalogItems);
    $totalItems = $catalogCollection->count();
    $activeCount = $catalogCollection->filter(fn ($c) => (bool) data_get($c, 'is_active', false))->count();
    $unavailableCount = $totalItems - $activeCount;
    $avgLeadTime = $totalItems > 0 ? round($catalogCollection->avg(fn ($c) => (int) data_get($c, 'lead_time_days', 0)), 1) : 0;

    $hasUpdateRoute = \Illuminate\Support\Facades\Route::has('supplier.catalog.update');
@endphp

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Supplier Product Catalog Management</h2>
            <p class="text-muted mb-0">Update your product unit pricing, production/delivery lead times, available stock quantities, and item availability status.</p>
        </div>
    </div>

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

    <div id="catalogFeedbackAlert" class="alert alert-success d-none" role="alert"></div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Catalog Products</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $totalItems }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Available Items</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success" id="activeCatalogCount">{{ $activeCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Unavailable / Paused</small>
                    <h3 class="fw-bold mb-0 mt-1 text-danger" id="inactiveCatalogCount">{{ $unavailableCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Avg. Lead Time</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $avgLeadTime }} days</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Quick Catalog Update Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-pencil-square me-2"></i>Update Catalog Details
                    </h5>
                </div>
                <div class="card-body">
                    <form
                        id="catalogQuickForm"
                        action="{{ $hasUpdateRoute ? route('supplier.catalog.update') : '#' }}"
                        method="POST"
                        data-has-route="{{ $hasUpdateRoute ? '1' : '0' }}"
                    >
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="catalog_item_select" class="form-label small fw-semibold">Select Product SKU</label>
                            <select id="catalog_item_select" name="catalog_id" class="form-select" required>
                                <option value="">Choose catalog item...</option>
                                @foreach($catalogItems as $item)
                                    <option
                                        value="{{ data_get($item, 'id') }}"
                                        data-sku="{{ data_get($item, 'sku') }}"
                                        data-price="{{ data_get($item, 'unit_price') }}"
                                        data-lead="{{ data_get($item, 'lead_time_days') }}"
                                        data-qty="{{ data_get($item, 'available_quantity') }}"
                                        data-active="{{ (bool) data_get($item, 'is_active', true) ? '1' : '0' }}"
                                    >
                                        {{ data_get($item, 'sku') }} — {{ data_get($item, 'name') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="catalog_unit_price" class="form-label small fw-semibold">Unit Price (USD)</label>
                            <input type="number" id="catalog_unit_price" name="unit_price" class="form-control" step="0.01" min="0" placeholder="e.g. 42.50" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="catalog_lead_time" class="form-label small fw-semibold">Lead Time (Days)</label>
                                <input type="number" id="catalog_lead_time" name="lead_time_days" class="form-control" min="0" placeholder="e.g. 5" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="catalog_available_qty" class="form-label small fw-semibold">Available Quantity</label>
                                <input type="number" id="catalog_available_qty" name="available_quantity" class="form-control" step="1" min="0" placeholder="e.g. 500" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="catalog_availability" class="form-label small fw-semibold">Item Availability</label>
                            <select id="catalog_availability" name="is_active" class="form-select" required>
                                <option value="1">Available (Active for Ordering)</option>
                                <option value="0">Unavailable (Temporarily Suspended)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i> Save Catalog Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Catalog Table -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="catalogSearch" class="form-label small fw-semibold text-muted">Search SKU / Product / Category</label>
                            <input type="text" id="catalogSearch" class="form-control" placeholder="e.g. SKU-1001, Cardboard, PPE...">
                        </div>
                        <div class="col-md-4">
                            <label for="catalogStatusFilter" class="form-label small fw-semibold text-muted">Availability Filter</label>
                            <select id="catalogStatusFilter" class="form-select">
                                <option value="">All Products</option>
                                <option value="1">Available</option>
                                <option value="0">Unavailable</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="resetCatalogFilters" class="btn btn-outline-secondary w-100">Reset</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Your Product Catalog</h5>
                    <small class="text-muted">Click "Edit" on any row to load into editor</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">SKU & Product</th>
                                    <th>Category</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-center">Lead Time</th>
                                    <th class="text-center">Available Qty</th>
                                    <th class="text-center">Availability</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($catalogItems as $item)
                                    @php
                                        $id = data_get($item, 'id');
                                        $sku = data_get($item, 'sku', data_get($item, 'item.sku', '—'));
                                        $name = data_get($item, 'name', data_get($item, 'item.name', '—'));
                                        $category = data_get($item, 'category', data_get($item, 'item.category.name', 'General'));
                                        $unit = data_get($item, 'unit', data_get($item, 'item.unit', 'units'));
                                        $price = (float) data_get($item, 'unit_price', 0);
                                        $leadDays = (int) data_get($item, 'lead_time_days', 0);
                                        $qty = (float) data_get($item, 'available_quantity', 0);
                                        $isActive = (bool) data_get($item, 'is_active', true);
                                    @endphp
                                    <tr
                                        class="catalog-row"
                                        data-id="{{ $id }}"
                                        data-active="{{ $isActive ? '1' : '0' }}"
                                        data-search="{{ strtolower($sku . ' ' . $name . ' ' . $category) }}"
                                    >
                                        <td class="ps-4">
                                            <span class="font-monospace fw-bold text-primary">{{ $sku }}</span><br>
                                            <span class="fw-semibold text-dark">{{ $name }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $category }}</span>
                                        </td>
                                        <td class="text-end fw-bold cell-price">${{ number_format($price, 2) }}</td>
                                        <td class="text-center cell-lead">{{ $leadDays }} {{ $leadDays === 1 ? 'day' : 'days' }}</td>
                                        <td class="text-center fw-semibold cell-qty">{{ number_format($qty, 0) }} {{ $unit }}</td>
                                        <td class="text-center cell-status">
                                            @if($isActive)
                                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Available</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">Unavailable</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary edit-catalog-btn"
                                                data-id="{{ $id }}"
                                                data-price="{{ number_format($price, 2, '.', '') }}"
                                                data-lead="{{ $leadDays }}"
                                                data-qty="{{ (int) $qty }}"
                                                data-active="{{ $isActive ? '1' : '0' }}"
                                            >
                                                <i class="bi bi-pencil me-1"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">No catalog items found for your supplier profile.</td>
                                    </tr>
                                @endforelse
                                <tr id="emptyCatalogFilterRow" class="d-none">
                                    <td colspan="7" class="text-center py-4 text-muted">No catalog products match your filters.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemSelect = document.getElementById('catalog_item_select');
    const priceInput = document.getElementById('catalog_unit_price');
    const leadInput = document.getElementById('catalog_lead_time');
    const qtyInput = document.getElementById('catalog_available_qty');
    const activeSelect = document.getElementById('catalog_availability');
    const quickForm = document.getElementById('catalogQuickForm');
    const feedbackAlert = document.getElementById('catalogFeedbackAlert');

    const searchInput = document.getElementById('catalogSearch');
    const statusFilter = document.getElementById('catalogStatusFilter');
    const resetBtn = document.getElementById('resetCatalogFilters');
    const rows = Array.from(document.querySelectorAll('.catalog-row'));
    const emptyRow = document.getElementById('emptyCatalogFilterRow');

    function populateEditor(id, price, lead, qty, active) {
        if (itemSelect) itemSelect.value = id;
        if (priceInput) priceInput.value = price;
        if (leadInput) leadInput.value = lead;
        if (qtyInput) qtyInput.value = qty;
        if (activeSelect) activeSelect.value = active;
    }

    if (itemSelect) {
        itemSelect.addEventListener('change', function () {
            const opt = itemSelect.options[itemSelect.selectedIndex];
            if (!opt || !opt.value) return;
            populateEditor(opt.value, opt.dataset.price || '', opt.dataset.lead || '', opt.dataset.qty || '', opt.dataset.active || '1');
        });
    }

    document.querySelectorAll('.edit-catalog-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            populateEditor(btn.dataset.id, btn.dataset.price, btn.dataset.lead, btn.dataset.qty, btn.dataset.active);
            priceInput.focus();
        });
    });

    function filterCatalog() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const activeVal = statusFilter.value;
        let visible = 0;

        rows.forEach(row => {
            const matchSearch = !query || (row.dataset.search || '').includes(query);
            const matchActive = activeVal === '' || row.dataset.active === activeVal;
            const show = matchSearch && matchActive;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    [searchInput, statusFilter].forEach(el => {
        if (el) el.addEventListener('input', filterCatalog);
        if (el) el.addEventListener('change', filterCatalog);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            statusFilter.value = '';
            filterCatalog();
        });
    }

    if (quickForm) {
        quickForm.addEventListener('submit', function (e) {
            if (quickForm.dataset.hasRoute === '0') {
                e.preventDefault();
                const id = itemSelect.value;
                const price = parseFloat(priceInput.value || '0').toFixed(2);
                const lead = parseInt(leadInput.value || '0', 10);
                const qty = parseInt(qtyInput.value || '0', 10);
                const active = activeSelect.value === '1';

                const targetRow = rows.find(r => r.dataset.id === id);
                if (targetRow) {
                    targetRow.dataset.active = active ? '1' : '0';
                    targetRow.querySelector('.cell-price').textContent = `$${price}`;
                    targetRow.querySelector('.cell-lead').textContent = `${lead} ${lead === 1 ? 'day' : 'days'}`;
                    const currentUnitText = (targetRow.querySelector('.cell-qty').textContent || '').split(' ').slice(1).join(' ') || 'units';
                    targetRow.querySelector('.cell-qty').textContent = `${qty.toLocaleString()} ${currentUnitText}`;
                    targetRow.querySelector('.cell-status').innerHTML = active
                        ? '<span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Available</span>'
                        : '<span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">Unavailable</span>';

                    const editBtn = targetRow.querySelector('.edit-catalog-btn');
                    if (editBtn) {
                        editBtn.dataset.price = price;
                        editBtn.dataset.lead = String(lead);
                        editBtn.dataset.qty = String(qty);
                        editBtn.dataset.active = active ? '1' : '0';
                    }
                }

                const activeCountEl = document.getElementById('activeCatalogCount');
                const inactiveCountEl = document.getElementById('inactiveCatalogCount');
                const activeTotal = rows.filter(r => r.dataset.active === '1').length;
                if (activeCountEl) activeCountEl.textContent = activeTotal;
                if (inactiveCountEl) inactiveCountEl.textContent = rows.length - activeTotal;

                const selectedLabel = itemSelect.options[itemSelect.selectedIndex]?.text || 'Catalog item';
                feedbackAlert.textContent = `Updated ${selectedLabel}: $${price}/unit, ${lead}d lead time, ${qty} available (${active ? 'Available' : 'Unavailable'}).`;
                feedbackAlert.classList.remove('d-none');
                filterCatalog();
            }
        });
    }
});
</script>
@endsection
