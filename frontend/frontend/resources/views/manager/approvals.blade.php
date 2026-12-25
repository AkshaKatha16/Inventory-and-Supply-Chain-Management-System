@extends('layouts.app')

@section('title', 'Requisition & Write-off Approvals')
@section('heading', 'Approvals')

@section('content')
@php
    $overview = $overview ?? ['status' => 'pending', 'requisitions' => [], 'write_offs' => [], 'summary' => []];
    $summary = $overview['summary'];
    $current = $overview['status'];
    $statusBadges = [
        'pending' => ['bg-warning-subtle text-warning-emphasis', 'Pending'],
        'approved' => ['bg-success-subtle text-success', 'Approved'],
        'rejected' => ['bg-danger-subtle text-danger', 'Rejected'],
    ];
    $qty = fn ($n) => rtrim(rtrim(number_format($n, 2), '0'), '.');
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
            <h2 class="fw-bold mb-1">Purchase Requisitions & Write-off Approvals</h2>
            <p class="text-muted mb-0">Authorize draft purchase orders and approve stock write-offs for your warehouse.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
                <a href="{{ route('manager.approvals', ['status' => $key]) }}"
                   class="btn btn-sm {{ $current === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Requisitions Waiting</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ $summary['pending_requisitions'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Write-offs Waiting</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ $summary['pending_write_offs'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Approved</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $summary['approved_total'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Rejected</small>
                    <h3 class="fw-bold mb-0 mt-1 text-danger">{{ $summary['rejected_total'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase Requisitions -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-clipboard-check me-2"></i>Purchase Requisitions</h5>
            <small class="text-muted">Approve issues the order to the supplier. You cannot decide one you raised yourself</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">PO</th>
                            <th>Supplier</th>
                            <th>Raised By</th>
                            <th>Items</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($overview['requisitions'] as $r)
                            @php [$badgeClass, $badgeLabel] = $statusBadges[$r['status']]; @endphp
                            <tr>
                                <td class="ps-4">
                                    <span class="font-monospace fw-bold text-primary">{{ $r['po_number'] }}</span>
                                    @if($r['notes'])<br><small class="text-muted">{{ $r['notes'] }}</small>@endif
                                </td>
                                <td class="fw-semibold text-dark">{{ $r['supplier'] }}</td>
                                <td>{{ $r['requested_by'] }}</td>
                                <td>
                                    @foreach($r['items'] as $line)
                                        <small class="d-block">{{ $line['sku'] }} · {{ $line['name'] }} <span class="fw-semibold">× {{ $qty($line['quantity']) }}</span></small>
                                    @endforeach
                                </td>
                                <td class="text-end fw-semibold">${{ number_format($r['total'], 2) }}</td>
                                <td class="text-center"><span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $badgeLabel }}</span></td>
                                <td class="text-end pe-4">
                                    @if($r['status'] === 'pending')
                                        <form method="POST" action="{{ route('manager.approvals.requisitions.decide', $r['id']) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button>
                                            <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject and cancel {{ $r['po_number'] }}?');"><i class="bi bi-x-lg me-1"></i>Reject</button>
                                        </form>
                                    @else
                                        <span class="text-muted">Decided</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No purchase requisitions for this filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Write-offs -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-trash3 me-2"></i>Write-off Requests</h5>
            <small class="text-muted">Approve removes the quantity from stock and records a write-off movement</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">SKU & Item</th>
                            <th class="text-end">Qty</th>
                            <th>Reason</th>
                            <th>Requested By</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($overview['write_offs'] as $w)
                            @php [$badgeClass, $badgeLabel] = $statusBadges[$w['status']] ?? $statusBadges['pending']; @endphp
                            <tr>
                                <td class="ps-4">
                                    <span class="font-monospace fw-bold text-primary">{{ $w['sku'] }}</span><br>
                                    <span class="fw-semibold text-dark">{{ $w['item'] }}</span>
                                </td>
                                <td class="text-end fw-semibold">{{ $qty($w['quantity']) }}</td>
                                <td>{{ $w['reason'] }}</td>
                                <td>{{ $w['requested_by'] }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $badgeLabel }}</span>
                                    @if($w['status'] !== 'pending')<br><small class="text-muted">by {{ $w['decided_by'] }}</small>@endif
                                </td>
                                <td class="text-end pe-4">
                                    @if($w['status'] === 'pending')
                                        <form method="POST" action="{{ route('manager.approvals.writeoffs.decide', $w['id']) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success" onclick="return confirm('Write off {{ $qty($w['quantity']) }} × {{ $w['sku'] }} from stock?');"><i class="bi bi-check-lg me-1"></i>Approve</button>
                                            <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Reject</button>
                                        </form>
                                    @else
                                        <span class="text-muted">Decided</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No write-off requests for this filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
