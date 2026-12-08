@extends('layouts.app')

@section('title', 'Inventory Turnover & Supplier Performance')
@section('heading', 'Turnover & Supplier Reports')

@section('content')
@php
    $report = $report ?? ['days' => 30, 'turnover' => [], 'suppliers' => [], 'summary' => []];
    $summary = $report['summary'];
    $days = $report['days'];

    $turnoverBadges = [
        'fast' => ['bg-success-subtle text-success', 'Fast'],
        'normal' => ['bg-primary-subtle text-primary', 'Normal'],
        'slow' => ['bg-warning-subtle text-warning-emphasis', 'Slow'],
        'no_movement' => ['bg-light text-dark border', 'No movement'],
    ];
    $ratingBadges = [
        'excellent' => ['bg-success-subtle text-success', 'Excellent'],
        'good' => ['bg-primary-subtle text-primary', 'Good'],
        'needs_attention' => ['bg-danger-subtle text-danger', 'Needs attention'],
        'no_data' => ['bg-light text-dark border', 'No data'],
    ];
@endphp

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Inventory Turnover & Supplier Performance</h2>
            <p class="text-muted mb-0">See how quickly stock moves and how reliably suppliers deliver over the selected period.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach([30, 60, 90] as $option)
                <a href="{{ route('manager.reports', ['days' => $option]) }}"
                   class="btn btn-sm {{ $days === $option ? 'btn-primary' : 'btn-outline-secondary' }}">Last {{ $option }} days</a>
            @endforeach
            <a href="{{ route('manager.reports.export', ['days' => $days]) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Items Tracked</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $summary['items_tracked'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Avg. Turnover Ratio</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $summary['avg_turnover'] !== null ? number_format($summary['avg_turnover'], 2) : '—' }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Slow-Moving Items</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ $summary['slow_moving'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Avg. Supplier On-Time</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $summary['avg_on_time'] !== null ? $summary['avg_on_time'].'%' : '—' }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Turnover Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Inventory Turnover</h5>
            <small class="text-muted">Turnover = units issued ÷ average stock on hand. Speed is judged per 30 days</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">SKU & Item</th>
                            <th>Warehouse</th>
                            <th class="text-end">Opening</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Issued</th>
                            <th class="text-end">Written Off</th>
                            <th class="text-end">Closing</th>
                            <th class="text-end">Turnover</th>
                            <th class="text-end">Days of Supply</th>
                            <th class="text-center pe-4">Speed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['turnover'] as $row)
                            @php [$badgeClass, $badgeLabel] = $turnoverBadges[$row['status']]; @endphp
                            <tr>
                                <td class="ps-4">
                                    <span class="font-monospace fw-bold text-primary">{{ $row['sku'] }}</span><br>
                                    <span class="fw-semibold text-dark">{{ $row['name'] }}</span>
                                </td>
                                <td>{{ $row['warehouse'] }}</td>
                                <td class="text-end">{{ number_format($row['opening'], 0) }}</td>
                                <td class="text-end">{{ number_format($row['received'], 0) }}</td>
                                <td class="text-end">{{ number_format($row['issued'], 0) }}</td>
                                <td class="text-end">{{ number_format($row['written_off'], 0) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($row['closing'], 0) }}</td>
                                <td class="text-end fw-bold">
                                    {{ $row['turnover_ratio'] !== null ? number_format($row['turnover_ratio'], 2) : '—' }}
                                    @if($days !== 30 && $row['turnover_per_30_days'] !== null)
                                        <br><small class="text-muted fw-normal">{{ number_format($row['turnover_per_30_days'], 2) }} / 30 d</small>
                                    @endif
                                </td>
                                <td class="text-end">{{ $row['days_of_supply'] !== null ? $row['days_of_supply'].' d' : '—' }}</td>
                                <td class="text-center pe-4"><span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $badgeLabel }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">No stock records found for the selected warehouse.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Supplier Performance Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Supplier Performance</h5>
            <small class="text-muted">Orders placed in the last {{ $days }} days</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Supplier</th>
                            <th class="text-center">Orders</th>
                            <th class="text-center">Open</th>
                            <th class="text-center">Received</th>
                            <th class="text-end">Order Value</th>
                            <th class="text-center">Delivered</th>
                            <th class="text-center">Delayed Now</th>
                            <th class="text-end">On-Time Rate</th>
                            <th class="text-end">Avg. Lead Time</th>
                            <th class="text-center pe-4">Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['suppliers'] as $row)
                            @php [$badgeClass, $badgeLabel] = $ratingBadges[$row['rating']]; @endphp
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $row['company'] }}</td>
                                <td class="text-center">{{ $row['orders'] }}</td>
                                <td class="text-center">{{ $row['open_orders'] }}</td>
                                <td class="text-center">{{ $row['received_orders'] }}</td>
                                <td class="text-end">${{ number_format($row['order_value'], 2) }}</td>
                                <td class="text-center">{{ $row['delivered'] }}</td>
                                <td class="text-center">{{ $row['delayed_now'] }}</td>
                                <td class="text-end fw-bold">{{ $row['on_time_rate'] !== null ? $row['on_time_rate'].'%' : '—' }}</td>
                                <td class="text-end">{{ $row['avg_lead_days'] !== null ? $row['avg_lead_days'].' d' : '—' }}</td>
                                <td class="text-center pe-4"><span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $badgeLabel }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">No supplier orders in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
