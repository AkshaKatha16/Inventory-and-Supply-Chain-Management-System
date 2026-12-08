@extends('layouts.app')

@section('title', 'Workflows & Pending Fulfillment Tasks')
@section('heading', 'Workflows & Fulfillment Tasks')

@section('content')
@php
    $overview = $overview ?? ['workflows' => [], 'tasks' => [], 'summary' => []];
    $staff = $staff ?? [];
    $purchaseOrders = $purchaseOrders ?? [];
    $summary = $overview['summary'];
    $workflows = $overview['workflows'];
    $tasks = $overview['tasks'];

    $statusLabels = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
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
            <h2 class="fw-bold mb-1">Daily & Weekly Workflows</h2>
            <p class="text-muted mb-0">Define recurring warehouse routines and keep pending fulfillment tasks moving.</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Pending</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $summary['pending'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">In Progress</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $summary['in_progress'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Overdue</small>
                    <h3 class="fw-bold mb-0 mt-1 text-danger">{{ $summary['overdue'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Completed</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $summary['completed'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Workflows list -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Workflows</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($workflows as $workflow)
                            <li class="list-group-item py-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="fw-semibold text-dark">{{ $workflow['name'] }}</span><br>
                                        <small class="text-muted">{{ $workflow['description'] }}</small>
                                    </div>
                                    <span class="badge {{ $workflow['cadence'] === 'daily' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success' }} px-3 py-2 rounded-pill text-capitalize">{{ $workflow['cadence'] }}</span>
                                </div>
                                <small class="text-muted">{{ $workflow['open_tasks'] }} open · {{ $workflow['completed_tasks'] }} completed</small>
                            </li>
                        @empty
                            <li class="list-group-item text-center py-4 text-muted">No workflows defined yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <!-- Forms -->
        <div class="col-lg-7">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0 text-primary">New Workflow</h6>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('manager.workflows.store') }}" method="POST">
                                @csrf
                                <div class="mb-2">
                                    <label for="workflow_name" class="form-label small fw-semibold">Name</label>
                                    <input type="text" id="workflow_name" name="name" class="form-control form-control-sm" maxlength="255" required>
                                </div>
                                <div class="mb-2">
                                    <label for="workflow_cadence" class="form-label small fw-semibold">Cadence</label>
                                    <select id="workflow_cadence" name="cadence" class="form-select form-select-sm" required>
                                        <option value="daily">Daily</option>
                                        <option value="weekly">Weekly</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="workflow_description" class="form-label small fw-semibold">Description</label>
                                    <input type="text" id="workflow_description" name="description" class="form-control form-control-sm" maxlength="1000">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">Create Workflow</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0 text-primary">New Fulfillment Task</h6>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('manager.tasks.store') }}" method="POST">
                                @csrf
                                <div class="mb-2">
                                    <label for="task_title" class="form-label small fw-semibold">Title</label>
                                    <input type="text" id="task_title" name="title" class="form-control form-control-sm" maxlength="255" required>
                                </div>
                                <div class="mb-2">
                                    <label for="task_workflow" class="form-label small fw-semibold">Workflow</label>
                                    <select id="task_workflow" name="workflow_id" class="form-select form-select-sm">
                                        <option value="">Ad hoc</option>
                                        @foreach($workflows as $workflow)
                                            <option value="{{ $workflow['id'] }}">{{ $workflow['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label for="task_po" class="form-label small fw-semibold">Purchase Order</label>
                                    <select id="task_po" name="purchase_order_id" class="form-select form-select-sm">
                                        <option value="">None</option>
                                        @foreach($purchaseOrders as $order)
                                            <option value="{{ $order['id'] }}">{{ $order['po_number'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label for="task_assignee" class="form-label small fw-semibold">Assign To</label>
                                    <select id="task_assignee" name="assigned_to" class="form-select form-select-sm">
                                        <option value="">Unassigned</option>
                                        @foreach($staff as $member)
                                            <option value="{{ $member['id'] }}">{{ $member['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="task_due" class="form-label small fw-semibold">Due</label>
                                    <input type="datetime-local" id="task_due" name="due_at" class="form-control form-control-sm">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">Add Task</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('manager.workflows') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="taskSearch" class="form-label small fw-semibold text-muted">Search Task / Workflow / Assignee</label>
                    <input type="text" id="taskSearch" name="search" class="form-control" value="{{ request('search') }}" placeholder="e.g. PO-9921, cycle count...">
                </div>
                <div class="col-md-3">
                    <label for="taskStatusFilter" class="form-label small fw-semibold text-muted">Status</label>
                    <select id="taskStatusFilter" name="status" class="form-select">
                        <option value="">Open (Pending + In Progress)</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                        <option value="in_progress" @selected(request('status') === 'in_progress')>In Progress</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                        <option value="all" @selected(request('status') === 'all')>All</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="taskCadenceFilter" class="form-label small fw-semibold text-muted">Cadence</label>
                    <select id="taskCadenceFilter" name="cadence" class="form-select">
                        <option value="">All</option>
                        <option value="daily" @selected(request('cadence') === 'daily')>Daily</option>
                        <option value="weekly" @selected(request('cadence') === 'weekly')>Weekly</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="{{ route('manager.workflows') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tasks Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Fulfillment Tasks</h5>
            <small class="text-muted">{{ count($tasks) }} shown</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Task</th>
                            <th>Workflow</th>
                            <th>PO</th>
                            <th>Due</th>
                            <th class="text-center">Status</th>
                            <th style="min-width: 300px;">Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tasks as $task)
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-semibold text-dark">{{ $task['title'] }}</span><br>
                                    <small class="text-muted">{{ $task['assignee'] }}</small>
                                </td>
                                <td>
                                    {{ $task['workflow'] }}
                                    @if($task['cadence'])
                                        <br><small class="text-muted text-capitalize">{{ $task['cadence'] }}</small>
                                    @endif
                                </td>
                                <td class="font-monospace text-primary">{{ $task['po_number'] }}</td>
                                <td>
                                    {{ $task['due_at'] }}
                                    @if($task['is_overdue'])
                                        <br><span class="badge bg-danger-subtle text-danger rounded-pill">Overdue</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($task['status'] === 'completed')
                                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Completed</span>
                                    @elseif($task['status'] === 'in_progress')
                                        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">In Progress</span>
                                    @elseif($task['status'] === 'cancelled')
                                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">Cancelled</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">Pending</span>
                                    @endif
                                </td>
                                <td>
                                    @if(in_array($task['status'], ['pending', 'in_progress'], true))
                                        <form method="POST" action="{{ route('manager.tasks.update', $task['id']) }}" class="d-flex flex-wrap gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-select form-select-sm" style="width: 130px;" aria-label="Status for {{ $task['title'] }}">
                                                @foreach($statusLabels as $value => $label)
                                                    <option value="{{ $value }}" @selected($task['status'] === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <select name="assigned_to" class="form-select form-select-sm" style="width: 140px;" aria-label="Assignee for {{ $task['title'] }}">
                                                <option value="">Unassigned</option>
                                                @foreach($staff as $member)
                                                    <option value="{{ $member['id'] }}" @selected($task['assignee_id'] === $member['id'])>{{ $member['name'] }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                        </form>
                                    @else
                                        <small class="text-muted">Closed</small>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No fulfillment tasks match your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
