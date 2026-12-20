@extends('layouts.app')

@section('title', 'System Broadcasts')
@section('heading', 'Broadcasts')

@section('content')
@php
    $overview = $overview ?? ['history' => [], 'summary' => [], 'audiences' => ['all'], 'severities' => ['info', 'warning', 'emergency']];
    $summary = $overview['summary'];
    $audienceLabel = fn ($a) => $a === 'all' ? 'Everyone' : ucwords(str_replace('_', ' ', $a));
    $severityBadges = [
        'info' => ['bg-primary-subtle text-primary', 'Info'],
        'warning' => ['bg-warning-subtle text-warning-emphasis', 'Warning'],
        'emergency' => ['bg-danger-subtle text-danger', 'Emergency'],
    ];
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
            <h2 class="fw-bold mb-1">System-wide & Emergency Broadcasts</h2>
            <p class="text-muted mb-0">Everyone in the audience gets an in-app notice. Warning and emergency broadcasts are also e-mailed.</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Broadcasts Sent</small>
                <h3 class="fw-bold mb-0 mt-1">{{ $summary['total'] ?? 0 }}</h3>
            </div></div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Emergency</small>
                <h3 class="fw-bold mb-0 mt-1 text-danger">{{ $summary['emergency'] ?? 0 }}</h3>
            </div></div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <small class="text-muted text-uppercase fw-semibold">Last 24 Hours</small>
                <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $summary['last_24h'] ?? 0 }}</h3>
            </div></div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Compose -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-megaphone me-2"></i>New Broadcast</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.broadcasts.store') }}" method="POST" id="broadcastForm">
                        @csrf
                        <div class="mb-3">
                            <label for="title" class="form-label small fw-semibold">Title</label>
                            <input type="text" id="title" name="title" class="form-control" maxlength="150" value="{{ old('title') }}" placeholder="Short headline" required>
                        </div>
                        <div class="mb-3">
                            <label for="severity" class="form-label small fw-semibold">Severity</label>
                            <select id="severity" name="severity" class="form-select" required>
                                @foreach($overview['severities'] as $s)
                                    <option value="{{ $s }}" @selected(old('severity') === $s)>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="audience" class="form-label small fw-semibold">Audience</label>
                            <select id="audience" name="audience" class="form-select" required>
                                @foreach($overview['audiences'] as $a)
                                    <option value="{{ $a }}" @selected(old('audience') === $a)>{{ $audienceLabel($a) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="body" class="form-label small fw-semibold">Message</label>
                            <textarea id="body" name="body" class="form-control" rows="5" maxlength="2000" placeholder="What should people know or do?" required>{{ old('body') }}</textarea>
                            <small class="text-muted"><span id="bodyCount">0</span> / 2000 characters · <span id="channelHint"></span></small>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send me-1"></i> Send Broadcast</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- History -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Broadcast History</h5>
                    <small class="text-muted">{{ count($overview['history']) }} shown · delivered and read counts</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Sent</th>
                                    <th class="text-center">Severity</th>
                                    <th>Audience</th>
                                    <th>Message</th>
                                    <th class="text-center">Delivered</th>
                                    <th class="pe-4" style="min-width: 120px;">Read</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($overview['history'] as $b)
                                    @php
                                        [$badgeClass, $badgeLabel] = $severityBadges[$b['severity']] ?? $severityBadges['info'];
                                        $readPct = $b['sent'] > 0 ? round($b['read'] / $b['sent'] * 100) : null;
                                    @endphp
                                    <tr>
                                        <td class="ps-4">{{ $b['published_at'] }}<br><small class="text-muted">by {{ $b['author'] }}</small></td>
                                        <td class="text-center"><span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $badgeLabel }}</span></td>
                                        <td>{{ $audienceLabel($b['audience']) }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $b['title'] }}</span><br>
                                            <small class="text-muted">{{ \Illuminate\Support\Str::limit($b['body'], 120) }}</small>
                                        </td>
                                        <td class="text-center fw-semibold">{{ $b['sent'] }}</td>
                                        <td class="pe-4">
                                            @if($readPct === null)
                                                <span class="text-muted">—</span>
                                            @else
                                                <div class="progress" style="height: 8px;"><div class="progress-bar bg-success" style="width: {{ $readPct }}%"></div></div>
                                                <small class="text-muted">{{ $b['read'] }} / {{ $b['sent'] }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-5 text-muted">No broadcasts sent yet.</td></tr>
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
    const form = document.getElementById('broadcastForm');
    const body = document.getElementById('body');
    const severity = document.getElementById('severity');
    const audience = document.getElementById('audience');
    const count = document.getElementById('bodyCount');
    const hint = document.getElementById('channelHint');

    function update() {
        count.textContent = body.value.length;
        hint.textContent = severity.value === 'info' ? 'in-app only' : 'in-app + e-mail';
    }

    body.addEventListener('input', update);
    severity.addEventListener('change', update);
    update();

    form.addEventListener('submit', function (event) {
        if (severity.value === 'emergency') {
            const who = audience.options[audience.selectedIndex].textContent;
            if (!confirm('Send this EMERGENCY broadcast to ' + who + ' now?')) {
                event.preventDefault();
            }
        }
    });
});
</script>
@endsection
