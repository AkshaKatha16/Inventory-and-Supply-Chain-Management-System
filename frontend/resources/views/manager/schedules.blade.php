@extends('layouts.app')

@section('title', 'Shift Schedules & Workstation Assignments')
@section('heading', 'Shift Schedules & Workstations')

@section('content')
@php
    $schedule = $schedule ?? ['shifts' => [], 'summary' => [], 'week_label' => '', 'week_start' => '', 'previous_week' => '', 'next_week' => ''];
    $staff = $staff ?? [];
    $workstations = $workstations ?? [];
    $summary = $schedule['summary'];
    $shifts = collect($schedule['shifts']);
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
            <h2 class="fw-bold mb-1">Shift Schedules & Workstation Assignments</h2>
            <p class="text-muted mb-0">Plan who works when, and which workstation each person covers. Overlapping shifts are blocked automatically.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('manager.schedules', ['week' => $schedule['previous_week']]) }}" class="btn btn-outline-secondary btn-sm">&laquo; Previous</a>
            <span class="badge bg-light text-dark border px-3 py-2">{{ $schedule['week_label'] }}</span>
            <a href="{{ route('manager.schedules', ['week' => $schedule['next_week']]) }}" class="btn btn-outline-secondary btn-sm">Next &raquo;</a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Shifts This Week</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $summary['total_shifts'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Staff Scheduled</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $summary['staff_scheduled'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">No Workstation Yet</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis">{{ $summary['unassigned'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Scheduled Hours</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $summary['total_hours'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Add Shift Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-calendar-plus me-2"></i>Schedule a Shift
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('manager.schedules.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="user_id" class="form-label small fw-semibold">Staff Member</label>
                            <select id="user_id" name="user_id" class="form-select" required>
                                <option value="">Choose staff...</option>
                                @foreach($staff as $member)
                                    <option value="{{ $member['id'] }}" @selected((string) old('user_id') === (string) $member['id'])>{{ $member['name'] }} ({{ $member['role'] }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="workstation_id" class="form-label small fw-semibold">Workstation</label>
                            <select id="workstation_id" name="workstation_id" class="form-select">
                                <option value="">Unassigned</option>
                                @foreach($workstations as $station)
                                    <option value="{{ $station['id'] }}" @selected((string) old('workstation_id') === (string) $station['id'])>{{ $station['code'] }} — {{ $station['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="shift_date" class="form-label small fw-semibold">Shift Date</label>
                            <input type="date" id="shift_date" name="shift_date" class="form-control" value="{{ old('shift_date', $schedule['week_start']) }}" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="start_time" class="form-label small fw-semibold">Start</label>
                                <input type="time" id="start_time" name="start_time" class="form-control" value="{{ old('start_time', '08:00') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="end_time" class="form-label small fw-semibold">End</label>
                                <input type="time" id="end_time" name="end_time" class="form-control" value="{{ old('end_time', '16:00') }}" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i> Save Shift
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Schedule Table -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <label for="shiftSearch" class="form-label small fw-semibold text-muted">Search Staff / Workstation</label>
                            <input type="text" id="shiftSearch" class="form-control" placeholder="e.g. Warehouse Staff, RCV-01, Unassigned...">
                        </div>
                        <div class="col-md-4">
                            <button type="button" id="resetShiftFilters" class="btn btn-outline-secondary w-100">Reset</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Weekly Roster</h5>
                    <small class="text-muted">Edit a row to move a shift or change its workstation</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Day</th>
                                    <th>Staff</th>
                                    <th class="text-center">Hours</th>
                                    <th>Workstation</th>
                                    <th style="min-width: 360px;">Update / Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($shifts as $shift)
                                    <tr class="shift-row" data-search="{{ strtolower($shift['staff_name'] . ' ' . $shift['role'] . ' ' . $shift['workstation']) }}">
                                        <td class="ps-4 fw-semibold text-dark">{{ $shift['day_label'] }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $shift['staff_name'] }}</span><br>
                                            <small class="text-muted">{{ $shift['role'] }}</small>
                                        </td>
                                        <td class="text-center">
                                            {{ $shift['start_time'] }} – {{ $shift['end_time'] }}<br>
                                            <small class="text-muted">{{ $shift['hours'] }} h</small>
                                        </td>
                                        <td>
                                            @if($shift['workstation_id'])
                                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">{{ $shift['workstation'] }}</span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">Unassigned</span>
                                            @endif
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('manager.schedules.update', $shift['id']) }}" class="d-flex flex-wrap gap-1 mb-1">
                                                @csrf
                                                @method('PUT')
                                                <input type="date" name="shift_date" class="form-control form-control-sm" style="width: 140px;" value="{{ $shift['shift_date'] }}" required>
                                                <input type="time" name="start_time" class="form-control form-control-sm" style="width: 100px;" value="{{ $shift['start_time'] }}" required>
                                                <input type="time" name="end_time" class="form-control form-control-sm" style="width: 100px;" value="{{ $shift['end_time'] }}" required>
                                                <select name="workstation_id" class="form-select form-select-sm" style="width: 170px;" aria-label="Workstation for {{ $shift['staff_name'] }}">
                                                    <option value="">Unassigned</option>
                                                    @foreach($workstations as $station)
                                                        <option value="{{ $station['id'] }}" @selected($shift['workstation_id'] === $station['id'])>{{ $station['code'] }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                            <form method="POST" action="{{ route('manager.schedules.destroy', $shift['id']) }}" onsubmit="return confirm('Remove this shift?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">No shifts scheduled for this week.</td>
                                    </tr>
                                @endforelse
                                <tr id="emptyShiftFilterRow" class="d-none">
                                    <td colspan="5" class="text-center py-4 text-muted">No shifts match your search.</td>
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
    const searchInput = document.getElementById('shiftSearch');
    const resetBtn = document.getElementById('resetShiftFilters');
    const rows = Array.from(document.querySelectorAll('.shift-row'));
    const emptyRow = document.getElementById('emptyShiftFilterRow');

    function filterShifts() {
        const query = (searchInput.value || '').trim().toLowerCase();
        let visible = 0;

        rows.forEach(row => {
            const show = !query || (row.dataset.search || '').includes(query);
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    if (searchInput) searchInput.addEventListener('input', filterShifts);

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            filterShifts();
        });
    }
});
</script>
@endsection
