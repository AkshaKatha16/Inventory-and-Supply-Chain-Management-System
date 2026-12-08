@extends('layouts.app')

@section('title', 'Shipping Invoices & Compliance Documents')
@section('heading', 'Invoices & Compliance Documents')

@section('content')
@php
    $documents = $documents ?? [];
    $purchaseOrders = $purchaseOrders ?? [];

    $documentCollection = collect($documents);
    $totalDocuments = $documentCollection->count();
    $invoiceCount = $documentCollection->where('document_type', 'invoice')->count();
    $complianceCount = $documentCollection->where('document_type', 'compliance')->count();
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
            <h2 class="fw-bold mb-1">Shipping Invoices & Compliance Documents</h2>
            <p class="text-muted mb-0">Upload shipping invoices and compliance files for your purchase orders. Only you and the warehouse can see your documents.</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Total Documents</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $totalDocuments }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Shipping Invoices</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $invoiceCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Compliance Documents</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $complianceCount }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Upload Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-upload me-2"></i>Upload Document
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('supplier.documents.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="document_type" class="form-label small fw-semibold">Document Type</label>
                            <select id="document_type" name="document_type" class="form-select" required>
                                <option value="invoice" @selected(old('document_type') === 'invoice')>Shipping Invoice</option>
                                <option value="compliance" @selected(old('document_type') === 'compliance')>Compliance Document</option>
                                <option value="other" @selected(old('document_type') === 'other')>Other</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="purchase_order_id" class="form-label small fw-semibold">Purchase Order (optional)</label>
                            <select id="purchase_order_id" name="purchase_order_id" class="form-select">
                                <option value="">Not linked to a PO</option>
                                @foreach($purchaseOrders as $order)
                                    <option value="{{ $order['id'] }}" @selected((string) old('purchase_order_id') === (string) $order['id'])>{{ $order['po_number'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="document" class="form-label small fw-semibold">File (PDF, JPG, PNG, DOC, max 5 MB)</label>
                            <input type="file" id="document" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-cloud-arrow-up me-1"></i> Upload Document
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Documents Table -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="documentSearch" class="form-label small fw-semibold text-muted">Search File / PO</label>
                            <input type="text" id="documentSearch" class="form-control" placeholder="e.g. INV-2026, PO-9921...">
                        </div>
                        <div class="col-md-4">
                            <label for="documentTypeFilter" class="form-label small fw-semibold text-muted">Document Type</label>
                            <select id="documentTypeFilter" class="form-select">
                                <option value="">All Types</option>
                                <option value="invoice">Shipping Invoice</option>
                                <option value="compliance">Compliance Document</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="resetDocumentFilters" class="btn btn-outline-secondary w-100">Reset</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Your Uploaded Documents</h5>
                    <small class="text-muted">Downloads are recorded in your activity history</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">File</th>
                                    <th>Type</th>
                                    <th>Purchase Order</th>
                                    <th>Uploaded</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($documents as $document)
                                    <tr
                                        class="document-row"
                                        data-type="{{ $document['document_type'] }}"
                                        data-search="{{ strtolower($document['original_name'] . ' ' . $document['po_number'] . ' ' . $document['type_label']) }}"
                                    >
                                        <td class="ps-4 fw-semibold text-dark">{{ $document['original_name'] }}</td>
                                        <td>
                                            @if($document['document_type'] === 'invoice')
                                                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">{{ $document['type_label'] }}</span>
                                            @elseif($document['document_type'] === 'compliance')
                                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">{{ $document['type_label'] }}</span>
                                            @else
                                                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">{{ $document['type_label'] }}</span>
                                            @endif
                                        </td>
                                        <td class="font-monospace text-primary">{{ $document['po_number'] }}</td>
                                        <td>
                                            {{ $document['uploaded_at'] }}<br>
                                            <small class="text-muted">by {{ $document['uploaded_by'] }}</small>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="{{ route('supplier.documents.download', $document['id']) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-download me-1"></i> Download
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">No documents uploaded yet.</td>
                                    </tr>
                                @endforelse
                                <tr id="emptyDocumentFilterRow" class="d-none">
                                    <td colspan="5" class="text-center py-4 text-muted">No documents match your filters.</td>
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
    const searchInput = document.getElementById('documentSearch');
    const typeSelect = document.getElementById('documentTypeFilter');
    const resetBtn = document.getElementById('resetDocumentFilters');
    const rows = Array.from(document.querySelectorAll('.document-row'));
    const emptyRow = document.getElementById('emptyDocumentFilterRow');

    function filterDocuments() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const type = typeSelect.value;
        let visible = 0;

        rows.forEach(row => {
            const matchSearch = !query || (row.dataset.search || '').includes(query);
            const matchType = !type || row.dataset.type === type;
            const show = matchSearch && matchType;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    [searchInput, typeSelect].forEach(el => {
        if (el) el.addEventListener('input', filterDocuments);
        if (el) el.addEventListener('change', filterDocuments);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            typeSelect.value = '';
            filterDocuments();
        });
    }
});
</script>
@endsection
