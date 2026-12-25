@extends('layouts.app')

@section('title', 'Itemized Financial Expense Reports')
@section('heading', 'Expenses')

@section('content')
@php
    $report = $report ?? ['from' => '', 'to' => '', 'by_category' => [], 'by_warehouse' => [], 'summary' => [], 'warehouses' => [], 'categories' => [], 'lines' => []];
    $summary = $report['summary'];
    $money = fn ($v) => '$'.number_format((float) $v, 2);
    $maxCategory = max(1, collect($report['by_category'])->max('total') ?? 1);
    $maxWarehouse = max(1, collect($report['by_warehouse'])->max('total') ?? 1);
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
            <h2 class="fw-bold mb-1">Itemized Financial Expense Report</h2>
            <p class="text-muted mb-0">{{ $report['from'] }} to {{ $report['to'] }}. Filter, review every line, and export to CSV.</p>
        </div>
        <a href="{{ route('admin.expenses.export', request()->query()) }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.expenses') }}" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label for="from" class="form-label small fw-semibold text-muted">From</label>
                    <input type="date" id="from" name="from" class="form-control" value="{{ $report['from'] }}">
                </div>
                <div class="col-md-2">
                    <label for="to" class="form-label small fw-semibold text-muted">To</label>
                    <input type="date" id="to" name="to" class="form-control" value="{{ $report['to'] }}">
                </div>
                <div class="col-md-3">
                    <label for="warehouseFilter" class="form-label small fw-semibold text-muted">Warehouse</label>
                    <select id="warehouseFilter" name="warehouse_id" class="form-select">
                        <option value="">All Warehouses</option>
                        @foreach($report['warehouses'] as $wh)
                            <option value="{{ $wh->id }}" @selected((string) request('warehouse_id') === (string) $wh->id)>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="categoryFilter" class="form-label small fw-semibold text-muted">Category</label>
                    <select id="categoryFilter" name="category" class="form-select">
                        <option value="">All Categories</option>
                        @foreach($report['categories'] as $cat)
                            <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Apply</button>
                    <a href="{{ route('admin.expenses') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Total Expenses</small>
                <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $money($summary['total'] ?? 0) }}</h3>
            </div></div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Expense Lines</small>
                <h3 class="fw-bold mb-0 mt-1">{{ $summary['line_count'] ?? 0 }}</h3>
            </div></div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Largest Category</small>
                <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ !empty($summary['largest_category']) ? ucfirst($summary['largest_category']) : '—' }}</h3>
            </div></div>
        </div>
    </div>

    <!-- Totals -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">By Category</h5></div>
                <div class="card-body">
                    @forelse($report['by_category'] as $row)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold text-dark">{{ ucfirst($row['category']) }} <span class="text-muted">({{ $row['lines'] }})</span></span>
                                <span class="fw-semibold">{{ $money($row['total']) }}</span>
                            </div>
                            <div class="progress" style="height: 8px;"><div class="progress-bar" style="width: {{ round($row['total'] / $maxCategory * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-muted text-center py-4 mb-0">No expenses in this period.</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">By Warehouse</h5></div>
                <div class="card-body">
                    @forelse($report['by_warehouse'] as $row)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold text-dark">{{ $row['warehouse'] }} <span class="text-muted">({{ $row['lines'] }})</span></span>
                                <span class="fw-semibold">{{ $money($row['total']) }}</span>
                            </div>
                            <div class="progress" style="height: 8px;"><div class="progress-bar bg-success" style="width: {{ round($row['total'] / $maxWarehouse * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-muted text-center py-4 mb-0">No expenses in this period.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Record expense -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-receipt me-2"></i>Record Expense</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.expenses.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="category" class="form-label small fw-semibold">Category</label>
                            <select id="category" name="category" class="form-select" required>
                                @foreach($report['categories'] as $cat)
                                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ ucfirst($cat) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="warehouse_id" class="form-label small fw-semibold">Warehouse</label>
                            <select id="warehouse_id" name="warehouse_id" class="form-select">
                                <option value="">Company-wide</option>
                                @foreach($report['warehouses'] as $wh)
                                    <option value="{{ $wh->id }}" @selected((string) old('warehouse_id') === (string) $wh->id)>{{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label small fw-semibold">Amount</label>
                                <input type="number" step="0.01" min="0.01" id="amount" name="amount" class="form-control" value="{{ old('amount') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="incurred_on" class="form-label small fw-semibold">Date</label>
                                <input type="date" id="incurred_on" name="incurred_on" class="form-control" value="{{ old('incurred_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold">Description</label>
                            <input type="text" id="description" name="description" class="form-control" maxlength="500" value="{{ old('description') }}" placeholder="e.g. Fleet fuel for November">
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i> Save Expense</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Itemized lines -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Itemized Lines</h5>
                    <small class="text-muted">{{ count($report['lines']) }} shown · newest first</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Date</th>
                                    <th>Warehouse</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Recorded By</th>
                                    <th class="text-end pe-4">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($report['lines'] as $e)
                                    <tr>
                                        <td class="ps-4">{{ $e->incurred_on->toDateString() }}</td>
                                        <td>{{ $e->warehouse?->name ?? 'Company-wide' }}</td>
                                        <td><span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">{{ ucfirst($e->category) }}</span></td>
                                        <td>{{ $e->description }}</td>
                                        <td class="text-muted">{{ $e->recorder?->name }}</td>
                                        <td class="text-end fw-bold pe-4">{{ $money($e->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-5 text-muted">No expenses match your filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
