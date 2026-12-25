@extends('layouts.app')

@section('title', 'Dispatch & Delay Notifications')
@section('heading', 'Dispatch & Delay Notifications')

@section('content')
@php
    $notifications = $notifications ?? [
        [
            'id' => 'NTF-601',
            'tracking_number' => 'TRK-88210',
            'po_number' => 'PO-9921',
            'vendor' => 'Global Steel Suppliers',
            'warehouse' => 'Warehouse A - Dock 2',
            'type' => 'delayed',
            'audience' => 'Logistics Coordinator & Warehouse Staff',
            'title' => 'Shipment Delayed in Transit',
            'message' => 'Highway congestion near port checkpoint delayed arrival by 6 hours. Reschedule dock intake slot.',
            'timestamp' => '2026-11-30 09:40 AM',
            'eta' => '2026-11-30 06:30 PM',
            'delay_duration' => '+6 hrs',
            'is_read' => false,
        ],
        [
            'id' => 'NTF-602',
            'tracking_number' => 'TRK-88211',
            'po_number' => 'PO-9925',
            'vendor' => 'Apex Packaging Ltd.',
            'warehouse' => 'Warehouse A - Dock 1',
            'type' => 'dispatched',
            'audience' => 'Logistics Coordinator & Warehouse Staff',
            'title' => 'Vendor Dispatch Confirmed',
            'message' => 'Carrier departed vendor facility with 12 pallets of packaging materials. Prepare receiving bay.',
            'timestamp' => '2026-11-30 08:15 AM',
            'eta' => '2026-11-30 02:00 PM',
            'delay_duration' => 'On Schedule',
            'is_read' => false,
        ],
        [
            'id' => 'NTF-603',
            'tracking_number' => 'TRK-88214',
            'po_number' => 'PO-9928',
            'vendor' => 'SafetyFirst Gear Co.',
            'warehouse' => 'Warehouse B - Zone C',
            'type' => 'delayed',
            'audience' => 'Warehouse Staff',
            'title' => 'Customs Hold Delay Alert',
            'message' => 'Inspection clearance pending at regional hub. Warehouse receiving team notified of revised delivery window.',
            'timestamp' => '2026-11-29 04:50 PM',
            'eta' => '2026-12-01 11:00 AM',
            'delay_duration' => '+1 day',
            'is_read' => true,
        ],
        [
            'id' => 'NTF-604',
            'tracking_number' => 'TRK-88219',
            'po_number' => 'PO-9930',
            'vendor' => 'Nordic Industrial Tools',
            'warehouse' => 'Warehouse A - Dock 3',
            'type' => 'dispatched',
            'audience' => 'Logistics Coordinator & Warehouse Staff',
            'title' => 'Outbound Dispatch En Route',
            'message' => 'Heavy equipment consignment dispatched via Fleet Vehicle TRK-1042 with verified manifest.',
            'timestamp' => '2026-11-29 01:20 PM',
            'eta' => '2026-11-30 04:15 PM',
            'delay_duration' => 'On Schedule',
            'is_read' => true,
        ],
    ];

    $notificationCollection = collect($notifications);
    $totalAlerts = $notificationCollection->count();
    $dispatchedCount = $notificationCollection->filter(fn ($n) => strtolower((string) data_get($n, 'type', '')) === 'dispatched')->count();
    $delayedCount = $notificationCollection->filter(fn ($n) => strtolower((string) data_get($n, 'type', '')) === 'delayed')->count();
    $unreadCount = $notificationCollection->filter(fn ($n) => ! (bool) data_get($n, 'is_read', false))->count();

    $hasMarkReadRoute = \Illuminate\Support\Facades\Route::has('logistics.notifications.read');
    $hasMarkAllReadRoute = \Illuminate\Support\Facades\Route::has('logistics.notifications.readAll');
    $hasNotifyStoreRoute = \Illuminate\Support\Facades\Route::has('logistics.notifications.store');
    $canSendNotice = in_array(auth()->user()?->role, [
        \App\Enums\UserRole::LogisticsCoordinator,
        \App\Enums\UserRole::Administrator,
    ], true);
@endphp

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Dispatch & Delay Notifications</h2>
            <p class="text-muted mb-0">Real-time alerts notifying logistics coordinators and warehouse workers about dispatched and delayed shipments.</p>
        </div>
        <div class="d-flex gap-2">
            @if($hasMarkAllReadRoute)
                <form action="{{ route('logistics.notifications.readAll') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary" id="markAllReadBtn">
                        <i class="bi bi-check2-all me-1"></i> Mark All as Read
                    </button>
                </form>
            @else
                <button type="button" class="btn btn-outline-secondary" id="markAllReadBtn">
                    <i class="bi bi-check2-all me-1"></i> Mark All as Read
                </button>
            @endif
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

    <div id="notificationFeedbackAlert" class="alert alert-success d-none" role="alert"></div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Total Notices</small>
                    <h3 class="fw-bold mb-0 mt-1 text-dark" id="totalAlertsCount">{{ $totalAlerts }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Dispatched Alerts</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $dispatchedCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Delayed Alerts</small>
                    <h3 class="fw-bold mb-0 mt-1 text-danger">{{ $delayedCount }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Unread Notices</small>
                    <h3 class="fw-bold mb-0 mt-1 text-warning-emphasis" id="unreadAlertsCount">{{ $unreadCount }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column: Notification Feed -->
        <div class="{{ $canSendNotice ? 'col-lg-8' : 'col-12' }}">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label for="notifSearch" class="form-label small fw-semibold text-muted">Search Tracking / PO / Vendor</label>
                            <input type="text" id="notifSearch" class="form-control" placeholder="e.g. TRK-88210, PO-9921...">
                        </div>
                        <div class="col-md-3">
                            <label for="notifTypeFilter" class="form-label small fw-semibold text-muted">Alert Type</label>
                            <select id="notifTypeFilter" class="form-select">
                                <option value="">All Alerts</option>
                                <option value="dispatched">Dispatched</option>
                                <option value="delayed">Delayed</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="notifReadFilter" class="form-label small fw-semibold text-muted">State</label>
                            <select id="notifReadFilter" class="form-select">
                                <option value="">All</option>
                                <option value="unread">Unread</option>
                                <option value="read">Read</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="resetNotifFilters" class="btn btn-outline-secondary w-100">Reset</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Shipment Notification Feed</h5>
                    <span class="badge bg-light text-dark border">Coordinators & Warehouse Workers</span>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" id="notificationList">
                        @forelse($notifications as $notice)
                            @php
                                $type = strtolower((string) data_get($notice, 'type', 'dispatched'));
                                $isDelayed = $type === 'delayed';
                                $isRead = (bool) data_get($notice, 'is_read', false);
                                $trackingNo = data_get($notice, 'tracking_number', '—');
                                $poNumber = data_get($notice, 'po_number', '—');
                                $vendor = data_get($notice, 'vendor', '—');
                            @endphp
                            <div
                                class="list-group-item p-4 notification-row {{ $isRead ? 'bg-white' : 'bg-light' }}"
                                data-type="{{ $type }}"
                                data-read="{{ $isRead ? 'read' : 'unread' }}"
                                data-search="{{ strtolower($trackingNo . ' ' . $poNumber . ' ' . $vendor . ' ' . data_get($notice, 'message', '')) }}"
                            >
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        @if($isDelayed)
                                            <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Delayed
                                            </span>
                                        @else
                                            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                                                <i class="bi bi-truck me-1"></i> Dispatched
                                            </span>
                                        @endif
                                        <span class="font-monospace fw-bold text-dark">{{ $trackingNo }}</span>
                                        <span class="text-muted small">• {{ $poNumber }}</span>
                                        @if(!$isRead)
                                            <span class="badge bg-warning text-dark unread-pill">Unread</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ data_get($notice, 'timestamp', '') }}</small>
                                </div>

                                <h6 class="fw-bold mb-1">{{ data_get($notice, 'title', 'Shipment Update') }}</h6>
                                <p class="text-muted mb-2">{{ data_get($notice, 'message', '') }}</p>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top small">
                                    <div class="d-flex flex-wrap gap-3 text-muted">
                                        <span><strong>Vendor:</strong> {{ $vendor }}</span>
                                        <span><strong>Destination:</strong> {{ data_get($notice, 'warehouse', '—') }}</span>
                                        <span><strong>ETA:</strong> {{ data_get($notice, 'eta', '—') }}</span>
                                        <span>
                                            <strong>Schedule:</strong>
                                            <span class="{{ $isDelayed ? 'text-danger fw-semibold' : 'text-success fw-semibold' }}">
                                                {{ data_get($notice, 'delay_duration', 'On Schedule') }}
                                            </span>
                                        </span>
                                        <span><strong>Notified:</strong> {{ data_get($notice, 'audience', 'Logistics Coordinator & Warehouse Staff') }}</span>
                                    </div>

                                    <form
                                        action="{{ $hasMarkReadRoute ? route('logistics.notifications.read', ['id' => data_get($notice, 'id')]) : '#' }}"
                                        method="POST"
                                        class="mark-read-form"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $isRead ? 'btn-outline-secondary disabled' : 'btn-outline-primary' }} mark-read-btn"
                                            @disabled($isRead)
                                        >
                                            <i class="bi bi-check2 me-1"></i> {{ $isRead ? 'Acknowledged' : 'Mark as Read' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted">
                                No dispatch or delay notifications found.
                            </div>
                        @endforelse
                    </div>
                    <div id="emptyNotifFilterState" class="text-center py-5 text-muted d-none">
                        No notifications match the selected filters.
                    </div>
                </div>
            </div>
        </div>

        @if($canSendNotice)
        <!-- Right Column: Trigger Dispatch / Delay Notification -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-bell-fill me-2"></i>Send Dispatch / Delay Notice
                    </h5>
                </div>
                <div class="card-body">
                    <form
                        id="sendNoticeForm"
                        action="{{ $hasNotifyStoreRoute ? route('logistics.notifications.store') : '#' }}"
                        method="POST"
                        data-has-route="{{ $hasNotifyStoreRoute ? '1' : '0' }}"
                    >
                        @csrf
                        <div class="mb-3">
                            <label for="notice_tracking" class="form-label small fw-semibold">Shipment Tracking Number</label>
                            <input type="text" id="notice_tracking" name="tracking_number" class="form-control" placeholder="e.g. TRK-88210" required>
                        </div>
                        <div class="mb-3">
                            <label for="notice_po" class="form-label small fw-semibold">PO Reference</label>
                            <input type="text" id="notice_po" name="po_number" class="form-control" placeholder="e.g. PO-9921" required>
                        </div>
                        <div class="mb-3">
                            <label for="notice_type" class="form-label small fw-semibold">Notification Status</label>
                            <select id="notice_type" name="type" class="form-select" required>
                                <option value="dispatched">Dispatched — En Route to Warehouse</option>
                                <option value="delayed">Delayed — Revised ETA Notice</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="notice_audience" class="form-label small fw-semibold">Notify Recipients</label>
                            <select id="notice_audience" name="audience" class="form-select" required>
                                <option value="Logistics Coordinator & Warehouse Staff">Logistics Coordinators & Warehouse Workers</option>
                                <option value="Warehouse Staff">Warehouse Workers Only</option>
                                <option value="Logistics Coordinator">Logistics Coordinators Only</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="notice_eta" class="form-label small fw-semibold">Updated ETA</label>
                            <input type="datetime-local" id="notice_eta" name="eta" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="notice_message" class="form-label small fw-semibold">Dispatch / Delay Details</label>
                            <textarea id="notice_message" name="message" rows="3" class="form-control" placeholder="Provide dock instructions or delay cause..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send me-1"></i> Broadcast Shipment Notice
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('notifSearch');
    const typeFilter = document.getElementById('notifTypeFilter');
    const readFilter = document.getElementById('notifReadFilter');
    const resetBtn = document.getElementById('resetNotifFilters');
    const rows = Array.from(document.querySelectorAll('.notification-row'));
    const emptyState = document.getElementById('emptyNotifFilterState');
    const unreadCounter = document.getElementById('unreadAlertsCount');
    const feedbackAlert = document.getElementById('notificationFeedbackAlert');

    function updateUnreadCounter() {
        const unread = rows.filter(r => r.dataset.read === 'unread').length;
        if (unreadCounter) unreadCounter.textContent = unread;
    }

    function applyFilters() {
        const query = (searchInput.value || '').trim().toLowerCase();
        const type = typeFilter.value;
        const read = readFilter.value;
        let visible = 0;

        rows.forEach(row => {
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            const matchesType = !type || row.dataset.type === type;
            const matchesRead = !read || row.dataset.read === read;
            const show = matchesSearch && matchesType && matchesRead;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        if (emptyState) {
            emptyState.classList.toggle('d-none', visible > 0 || rows.length === 0);
        }
    }

    [searchInput, typeFilter, readFilter].forEach(el => {
        if (el) el.addEventListener('input', applyFilters);
        if (el) el.addEventListener('change', applyFilters);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            typeFilter.value = '';
            readFilter.value = '';
            applyFilters();
        });
    }

    document.querySelectorAll('.mark-read-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            if (form.getAttribute('action') === '#') {
                e.preventDefault();
                const row = form.closest('.notification-row');
                const btn = form.querySelector('.mark-read-btn');
                const pill = row ? row.querySelector('.unread-pill') : null;
                if (row) {
                    row.dataset.read = 'read';
                    row.classList.remove('bg-light');
                    row.classList.add('bg-white');
                }
                if (pill) pill.remove();
                if (btn) {
                    btn.disabled = true;
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-outline-secondary', 'disabled');
                    btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Acknowledged';
                }
                updateUnreadCounter();
                applyFilters();
            }
        });
    });

    const markAllBtn = document.getElementById('markAllReadBtn');
    if (markAllBtn && markAllBtn.tagName === 'BUTTON' && !markAllBtn.closest('form')) {
        markAllBtn.addEventListener('click', function () {
            rows.forEach(row => {
                row.dataset.read = 'read';
                row.classList.remove('bg-light');
                row.classList.add('bg-white');
                const pill = row.querySelector('.unread-pill');
                if (pill) pill.remove();
                const btn = row.querySelector('.mark-read-btn');
                if (btn) {
                    btn.disabled = true;
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-outline-secondary', 'disabled');
                    btn.innerHTML = '<i class="bi bi-check2 me-1"></i> Acknowledged';
                }
            });
            updateUnreadCounter();
            applyFilters();
        });
    }

    const sendNoticeForm = document.getElementById('sendNoticeForm');
    if (sendNoticeForm) {
        sendNoticeForm.addEventListener('submit', function (e) {
            if (sendNoticeForm.dataset.hasRoute === '0') {
                e.preventDefault();
                const tracking = document.getElementById('notice_tracking').value;
                const statusText = document.getElementById('notice_type').value === 'delayed' ? 'Delayed' : 'Dispatched';
                const audience = document.getElementById('notice_audience').value;
                feedbackAlert.textContent = `${statusText} notification for ${tracking} queued for ${audience}.`;
                feedbackAlert.classList.remove('d-none');
                sendNoticeForm.reset();
            }
        });
    }
});
</script>
@endsection
