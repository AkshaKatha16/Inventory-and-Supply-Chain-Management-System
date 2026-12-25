@extends('layouts.app')

@section('title', 'Attendance, Task Completion & Activity Logs')
@section('heading', 'Activity')

@section('content')
@php
    $overview = $overview ?? ['days' => 30, 'from' => '', 'attendance' => [], 'tasks' => [], 'summary' => [], 'staff' => [], 'actions' => [], 'logs' => []];
    $summary = $overview['summary'];
    $days = $overview['days'];
    $pct = fn ($v) => $v === null ? '—' : $v.'%';
    $tone = fn ($rate) => $rate === null ? 'bg-secondary' : ($rate >= 90 ? 'bg-success' : ($rate >= 70 ? 'bg-warning' : 'bg-danger'));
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
            <h2 class="fw-bold mb-1">Attendance, Task Completion & Activity Logs</h2>
            <p class="text-muted mb-0">Since {{ $overview['from'] }}. Attendance rate counts present and late days; completion rate ignores cancelled tasks.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @foreach([7, 30, 90] as $option)
                <a href="{{ route('admin.activity', ['days' => $option]) }}"
                   class="btn btn-sm {{ $days === $option ? 'btn-primary' : 'btn-outline-secondary' }}">Last {{ $option }} days</a>
            @endforeach
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Attendance Rate</small>
                <h3 class="fw-bold mb-0 mt-1 text-success">{{ $pct($summary['attendance_rate'] ?? null) }}</h3>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Absences</small>
                <h3 class="fw-bold mb-0 mt-1 text-danger">{{ $summary['absences'] ?? 0 }}</h3>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Late Arrivals</small>
                <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ $summary['late'] ?? 0 }}</h3>
            </div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Task Completion</small>
                <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $pct($summary['completion_rate'] ?? null) }}</h3>
                <small class="text-muted">{{ $summary['tasks_assigned'] ?? 0 }} tasks assigned</small>
            </div></div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Attendance -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Attendance</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Name</th>
                                    <th class="text-center">Present</th>
                                    <th class="text-center">Late</th>
                                    <th class="text-center">Absent</th>
                                    <th class="pe-4" style="min-width: 140px;">Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($overview['attendance'] as $row)
                                    <tr>
                                        <td class="ps-4"><span class="fw-semibold text-dark">{{ $row['name'] }}</span><br><small class="text-muted">{{ $row['role'] }}</small></td>
                                        <td class="text-center">{{ $row['present'] }}</td>
                                        <td class="text-center">{{ $row['late'] }}</td>
                                        <td class="text-center">{{ $row['absent'] }}</td>
                                        <td class="pe-4">
                                            @if($row['rate'] === null)
                                                <span class="text-muted">No data</span>
                                            @else
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 8px;"><div class="progress-bar {{ $tone($row['rate']) }}" style="width: {{ min(100, $row['rate']) }}%"></div></div>
                                                    <small class="fw-semibold">{{ $row['rate'] }}%</small>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No staff to track.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Task completion -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0">Task Completion</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Name</th>
                                    <th class="text-center">Assigned</th>
                                    <th class="text-center">Done</th>
                                    <th class="text-center">Open</th>
                                    <th class="pe-4" style="min-width: 140px;">Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($overview['tasks'] as $row)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-dark">{{ $row['name'] }}</td>
                                        <td class="text-center">{{ $row['assigned'] }}</td>
                                        <td class="text-center">{{ $row['completed'] }}</td>
                                        <td class="text-center">{{ $row['open'] }}</td>
                                        <td class="pe-4">
                                            @if($row['rate'] === null)
                                                <span class="text-muted">No data</span>
                                            @else
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 8px;"><div class="progress-bar {{ $tone($row['rate']) }}" style="width: {{ min(100, $row['rate']) }}%"></div></div>
                                                    <small class="fw-semibold">{{ $row['rate'] }}%</small>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No assigned tasks in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Record attendance -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-calendar-check me-2"></i>Record Attendance</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.attendance.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="user_id" class="form-label small fw-semibold">Person</label>
                            <select id="user_id" name="user_id" class="form-select" required>
                                @foreach($overview['staff'] as $person)
                                    <option value="{{ $person['id'] }}" @selected((string) old('user_id') === (string) $person['id'])>{{ $person['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="work_date" class="form-label small fw-semibold">Date</label>
                            <input type="date" id="work_date" name="work_date" class="form-control" value="{{ old('work_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="attStatus" class="form-label small fw-semibold">Status</label>
                            <select id="attStatus" name="status" class="form-select" required>
                                <option value="present">Present</option>
                                <option value="late">Late</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>
                        <div class="row att-time">
                            <div class="col-md-6 mb-3">
                                <label for="check_in" class="form-label small fw-semibold">Check In</label>
                                <input type="time" id="check_in" name="check_in" class="form-control" value="{{ old('check_in') }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="check_out" class="form-label small fw-semibold">Check Out</label>
                                <input type="time" id="check_out" name="check_out" class="form-control" value="{{ old('check_out') }}">
                            </div>
                        </div>
                        <small class="text-muted d-block mb-3">One entry per person per day. Saving again corrects the earlier entry.</small>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-save me-1"></i> Save Attendance</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Activity log -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.activity') }}" class="row g-3 align-items-end">
                        <input type="hidden" name="days" value="{{ $days }}">
                        <div class="col-md-4">
                            <label for="search" class="form-label small fw-semibold text-muted">Search</label>
                            <input type="text" id="search" name="search" class="form-control" placeholder="Description or action" value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3">
                            <label for="actionFilter" class="form-label small fw-semibold text-muted">Action</label>
                            <select id="actionFilter" name="action" class="form-select">
                                <option value="">All Actions</option>
                                @foreach($overview['actions'] as $action)
                                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="userFilter" class="form-label small fw-semibold text-muted">User</label>
                            <select id="userFilter" name="user_id" class="form-select">
                                <option value="">All Staff</option>
                                @foreach($overview['staff'] as $person)
                                    <option value="{{ $person['id'] }}" @selected((string) request('user_id') === (string) $person['id'])>{{ $person['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Activity Log</h5>
                    <small class="text-muted">{{ count($overview['logs']) }} shown (latest 50)</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">When</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th class="pe-4">IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($overview['logs'] as $log)
                                    <tr>
                                        <td class="ps-4">{{ $log->created_at?->format('Y-m-d h:i A') }}</td>
                                        <td>{{ $log->user?->name ?? 'System' }}</td>
                                        <td class="font-monospace text-primary">{{ $log->action }}</td>
                                        <td>{{ $log->description }}</td>
                                        <td class="pe-4 text-muted">{{ $log->ip_address ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No activity recorded.</td></tr>
                                @endforelse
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
    const status = document.getElementById('attStatus');
    const times = document.querySelector('.att-time');

    function toggleTimes() {
        const absent = status.value === 'absent';
        times.classList.toggle('d-none', absent);
        times.querySelectorAll('input').forEach(function (input) { input.disabled = absent; });
    }

    status.addEventListener('change', toggleTimes);
    toggleTimes();
});
</script>
@endsection
