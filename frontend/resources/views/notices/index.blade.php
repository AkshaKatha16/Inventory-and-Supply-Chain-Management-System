@extends('layouts.app')

@section('title', 'Notices')
@section('heading', 'Notices')

@section('content')
@php
    $inbox = $inbox ?? ['notices' => collect(), 'unread' => 0];
    $notices = $inbox['notices'];
    $severityBadges = [
        'info' => 'bg-primary-subtle text-primary',
        'warning' => 'bg-warning-subtle text-warning-emphasis',
        'emergency' => 'bg-danger-subtle text-danger',
    ];
@endphp

<div class="container-fluid py-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Notices</h2>
            <p class="text-muted mb-0">Broadcasts from the administrator and decisions on your requests. Unread: <span class="fw-semibold text-dark">{{ $inbox['unread'] }}</span></p>
        </div>
        @if($inbox['unread'] > 0)
            <form method="POST" action="{{ route('notices.readAll') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-check2-all me-1"></i> Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="list-group list-group-flush">
                @forelse($inbox['notices'] as $notice)
                    @php $sev = $notice->data['severity'] ?? 'info'; @endphp
                    <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-start gap-3 {{ $notice->read_at === null ? 'bg-light' : '' }}">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="{{ $notice->read_at === null ? 'fw-bold' : 'fw-semibold' }} text-dark">{{ $notice->data['title'] ?? 'Notice' }}</span>
                                @if($sev !== 'info')
                                    <span class="badge {{ $severityBadges[$sev] ?? $severityBadges['info'] }} px-3 py-2 rounded-pill">{{ ucfirst($sev) }}</span>
                                @endif
                                @if($notice->read_at === null)
                                    <span class="badge bg-primary rounded-pill">New</span>
                                @endif
                            </div>
                            <p class="mb-1 text-muted">{{ $notice->data['body'] ?? '' }}</p>
                            <small class="text-muted">{{ $notice->created_at->format('Y-m-d h:i A') }}</small>
                        </div>
                        @if($notice->read_at === null)
                            <form method="POST" action="{{ route('notices.read', $notice->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Mark read</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-5 text-muted">You have no notices.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
