@extends('layouts.app')

@section('title', 'Supplier Purchase Orders')
@section('heading', 'Purchase Orders & Specifications')

@section('content')
@php
    $purchaseOrders = $purchaseOrders ?? [
        [
            'id' => 1,
            'po_number' => 'PO-9921',
            'warehouse' => 'Warehouse A (Central Hub)',
            'status' => 'issued',
            'ordered_at' => '2026-11-28',
            'expected_at' => '2026-12-03',
            'notes' => 'Deliver palletized bundles to Dock 2. Include mill test certificate with packing slip.',
            'items' => [
                [
                    'sku' => 'SKU-1001',
                    'name' => 'Industrial Steel Pipe 2"',
                    'specification' => 'Schedule 40 galvanized carbon steel, 6m standard length, threaded ends capped.',
                    'quantity' => 150,
                    'unit' => 'lengths',
                    'unit_price' => 42.50,
                ],
                [
                    'sku' => 'SKU-1012',
                    'name' => 'Heavy Flange Coupler 2"',
                    'specification' => 'ANSI Class 150 forged steel, anti-rust oil coating.',
                    'quantity' => 300,
                    'unit' => 'pcs',
                    'unit_price' => 8.75,
                ],
            ],
        ],
        [
            'id' => 2,
            'po_number' => 'PO-9925',
            'warehouse' => 'Warehouse B (Packaging Wing)',
            'status' => 'acknowledged',
            'ordered_at' => '2026-11-27',
            'expected_at' => '2026-12-01',
            'notes' => 'Flat-pack cartons in moisture-resistant shrink wrap. Morning dock delivery preferred.',
            'items' => [
                [
                    'sku' => 'SKU-1002',
                    'name' => 'Cardboard Box (Large)',
                    'specification' => 'Double-wall corrugated 60x40x40cm, ECT-44 strength rating, plain kraft finish.',
                    'quantity' => 1200,
                    'unit' => 'units',
                    'unit_price' => 1.85,
                ],
            ],
        ],
        [
            'id' => 3,
            'po_number' => 'PO-9918',
            'warehouse' => 'Warehouse A (PPE Store)',
            'status' => 'received',
            'ordered_at' => '2026-11-20',
            'expected_at' => '2026-11-26',
            'notes' => 'Standard carton labeling with batch expiry and EN388 compliance mark.',
            'items' => [
                [
                    'sku' => 'SKU-1004',
                    'name' => 'Safety Gloves (L)',
                    'specification' => 'Nitrile-coated cut-resistant Level A3, Size L, bundled in packs of 10 pairs.',
                    'quantity' => 450,
                    'unit' => 'pairs',
                    'unit_price' => 4.20,
                ],
            ],
        ],
    ];

    $poCollection = collect($purchaseOrders);
    $totalOrders = $poCollection->count();
    $awaitingAck = $poCollection->filter(fn ($po) => strtolower((string) data_get($po, 'status', '')) === 'issued')->count();
    $totalRequiredQty = $poCollection->sum(function ($po) {
        return collect(data_get($po, 'items', []))->sum(fn ($item) => (float) data_get($item, 'quantity', 0));
    });
    $totalOrderValue = $poCollection->sum(function ($po) {
        return collect(data_get($po, 'items', []))->sum(fn ($item) => (float) data_get($item, 'quantity', 0) * (float) data_get($item, 'unit_price', 0));
    });

    $hasAckRoute = \Illuminate\Support\Facades\Route::has('supplier.orders.acknowledge');
@endphp

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Purchase Orders & Fulfillment Instructions</h2>
            <p class="text-muted mb-0">Review assigned purchase orders, line-item technical specifications, and required delivery quantities.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Order Summary
        </button>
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

    <div id="poFeedbackAlert" class="alert alert-success d-none" role="alert"></div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Assigned Orders</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $totalOrders }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Awaiting Acknowledgment</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis" id="awaitingAckCount">{{ $awaitingAck }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Total Required Units</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ number_format($totalRequiredQty, 0) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Combined Order Value</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">${{ number_format($totalOrderValue, 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Status Filter -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="poSearch" class="form-label small fw-semibold text-muted">Search PO Number, Item SKU, or Specification</label>
                    <input type="text" id="poSearch" class="form-control" placeholder="e.g. PO-9921, SKU-1001, galvanized...">
                </div>
                <div class="col-md-4">
                    <label for="poStatusFilter" class="form-label small fw-semibold text-muted">Order Status</label>
                    <select id="poStatusFilter" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="issued">Issued (Action Needed)</option>
                        <option value="acknowledged">Acknowledged</option>
                        <option value="partially_received">Partially Received</option>
                        <option value="received">Received</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" id="resetPoFilters" class="btn btn-outline-secondary w-100">Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase Orders Accordion/Card Stack -->
    <div class="d-grid gap-4" id="purchaseOrdersContainer">
        @forelse($purchaseOrders as $po)
            @php
                $poNumber = data_get($po, 'po_number', '—');
                $poStatus = strtolower((string) data_get($po, 'status', 'issued'));
                $warehouse = data_get($po, 'warehouse.name', data_get($po, 'warehouse', 'Assigned Warehouse'));
                $items = collect(data_get($po, 'items', []));
                $poTotalQty = $items->sum(fn ($i) => (float) data_get($i, 'quantity', 0));
                $poTotalAmount = $items->sum(fn ($i) => (float) data_get($i, 'quantity', 0) * (float) data_get($i, 'unit_price', 0));
                $itemSearchText = $items->map(fn ($i) => data_get($i, 'sku', '') . ' ' . data_get($i, 'name', '') . ' ' . data_get($i, 'specification', ''))->implode(' ');
            @endphp
            <div
                class="card border-0 shadow-sm po-card"
                data-status="{{ $poStatus }}"
                data-search="{{ strtolower($poNumber . ' ' . $warehouse . ' ' . $itemSearchText) }}"
            >
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-bold mb-0 font-monospace text-primary">{{ $poNumber }}</h5>
                            <span class="po-status-badge badge rounded-pill px-3 py-2 {{ $poStatus === 'received' ? 'bg-success-subtle text-success' : ($poStatus === 'acknowledged' ? 'bg-primary-subtle text-primary' : ($poStatus === 'partially_received' ? 'bg-info-subtle text-info-emphasis' : 'bg-warning-subtle text-warning-emphasis')) }}">
                                {{ ucfirst(str_replace('_', ' ', $poStatus)) }}
                            </span>
                        </div>
                        <small class="text-muted">
                            Destination: <strong>{{ $warehouse }}</strong> • Ordered: {{ data_get($po, 'ordered_at', '—') }} • Required Delivery: <strong>{{ data_get($po, 'expected_at', '—') }}</strong>
                        </small>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="text-end">
                            <small class="text-muted d-block">Total Required Qty / Value</small>
                            <strong>{{ number_format($poTotalQty, 0) }} units • ${{ number_format($poTotalAmount, 2) }}</strong>
                        </div>
                        @if($poStatus === 'issued')
                            <form
                                action="{{ $hasAckRoute ? route('supplier.orders.acknowledge', ['id' => data_get($po, 'id')]) : '#' }}"
                                method="POST"
                                class="po-ack-form"
                                data-po="{{ $poNumber }}"
                            >
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary po-ack-btn">
                                    <i class="bi bi-check-circle me-1"></i> Acknowledge Order
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if(data_get($po, 'notes'))
                    <div class="px-4 py-2 bg-light border-bottom small">
                        <strong><i class="bi bi-info-circle me-1 text-primary"></i>Fulfillment Instructions:</strong>
                        {{ data_get($po, 'notes') }}
                    </div>
                @endif

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">SKU</th>
                                    <th>Item Name</th>
                                    <th>Item Specifications</th>
                                    <th class="text-center">Required Quantity</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end pe-4">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $item)
                                    @php
                                        $qty = (float) data_get($item, 'quantity', 0);
                                        $price = (float) data_get($item, 'unit_price', 0);
                                        $lineTotal = $qty * $price;
                                    @endphp
                                    <tr>
                                        <td class="ps-4 font-monospace fw-bold">{{ data_get($item, 'sku', data_get($item, 'item.sku', '—')) }}</td>
                                        <td class="fw-semibold text-dark">{{ data_get($item, 'name', data_get($item, 'item.name', '—')) }}</td>
                                        <td class="small text-muted">{{ data_get($item, 'specification', 'Standard specification') }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-1">
                                                {{ number_format($qty, 0) }} {{ data_get($item, 'unit', data_get($item, 'item.unit', 'units')) }}
                                            </span>
                                        </td>
                                        <td class="text-end">${{ number_format($price, 2) }}</td>
                                        <td class="text-end pe-4 fw-bold">${{ number_format($lineTotal, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted">No line items attached to this purchase order.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    No purchase orders have been assigned to your supplier account yet.
                </div>
            </div>
        @endforelse

        <div id="emptyPoFilterState" class="card border-0 shadow-sm d-none">
            <div class="card-body text-center py-5 text-muted">
                No purchase orders match your search or status filter.
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('poSearch');
    const statusFilter = document.getElementById('poStatusFilter');
    const resetBtn = document.getElementById('resetPoFilters');
    const cards = Array.from(document.querySelectorAll('.po-card'));
    const emptyState = document.getElementById('emptyPoFilterState');
    const feedbackAlert = document.getElementById('poFeedbackAlert');
    const awaitingAckEl = document.getElementById('awaitingAckCount');

    function filterOrders() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const status = statusFilter.value;
        let visible = 0;

        cards.forEach(card => {
            const matchSearch = !query || (card.dataset.search || '').includes(query);
            const matchStatus = !status || card.dataset.status === status;
            const show = matchSearch && matchStatus;
            card.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyState) {
            emptyState.classList.toggle('d-none', visible > 0 || cards.length === 0);
        }
    }

    [searchInput, statusFilter].forEach(el => {
        if (el) el.addEventListener('input', filterOrders);
        if (el) el.addEventListener('change', filterOrders);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            statusFilter.value = '';
            filterOrders();
        });
    }

    document.querySelectorAll('.po-ack-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            if (form.getAttribute('action') === '#') {
                e.preventDefault();
                const card = form.closest('.po-card');
                const poNo = form.dataset.po;
                if (card) {
                    card.dataset.status = 'acknowledged';
                    const badge = card.querySelector('.po-status-badge');
                    if (badge) {
                        badge.className = 'po-status-badge badge rounded-pill px-3 py-2 bg-primary-subtle text-primary';
                        badge.textContent = 'Acknowledged';
                    }
                }
                form.remove();
                if (awaitingAckEl) {
                    const remaining = cards.filter(c => c.dataset.status === 'issued').length;
                    awaitingAckEl.textContent = remaining;
                }
                if (feedbackAlert) {
                    feedbackAlert.textContent = `Purchase order ${poNo} acknowledged for fulfillment.`;
                    feedbackAlert.classList.remove('d-none');
                }
                filterOrders();
            }
        });
    });
});
</script>
@endsection
