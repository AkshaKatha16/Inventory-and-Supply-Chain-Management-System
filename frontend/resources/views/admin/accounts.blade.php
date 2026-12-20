@extends('layouts.app')

@section('title', 'Account Management')
@section('heading', 'Accounts')

@section('content')
@php
    $overview = $overview ?? ['accounts' => collect(), 'summary' => []];
    $warehouses = $warehouses ?? [];
    $roles = $roles ?? [];
    $editing = $editing ?? null;
    $summary = $overview['summary'];
    $accounts = $overview['accounts'];
    $roleLabel = fn ($r) => ucwords(str_replace('_', ' ', $r));
    $warehouseRoles = ['warehouse_staff', 'logistics_coordinator', 'warehouse_manager'];

    // The form card creates a new account, or edits one when ?edit=ID is present.
    $formAction = $editing ? route('admin.accounts.update', $editing) : route('admin.accounts.store');
    $currentRole = old('role', $editing?->role->value ?? ($roles[0] ?? 'warehouse_staff'));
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
            <h2 class="fw-bold mb-1">Staff, Supplier & Management Accounts</h2>
            <p class="text-muted mb-0">Create accounts, change roles and warehouses, reset passwords, and activate or deactivate access.</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Total Accounts</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $summary['total'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Active</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $summary['active'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Inactive</small>
                    <h3 class="fw-bold mb-0 mt-1 text-danger">{{ $summary['inactive'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Suppliers</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $summary['suppliers'] ?? 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Create / Edit Form -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi {{ $editing ? 'bi-pencil-square' : 'bi-person-plus' }} me-2"></i>{{ $editing ? 'Edit Account' : 'New Account' }}
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ $formAction }}" method="POST" id="accountForm">
                        @csrf
                        @if($editing)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" maxlength="255" value="{{ old('name', $editing?->name) }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email</label>
                            <input type="email" id="email" name="email" class="form-control" maxlength="255" value="{{ old('email', $editing?->email) }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control" maxlength="30" value="{{ old('phone', $editing?->phone) }}">
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label small fw-semibold">Role</label>
                            <select id="role" name="role" class="form-select" required>
                                @foreach($roles as $role)
                                    {{-- a supplier stays a supplier, internal roles stay internal --}}
                                    @if(! $editing || ($editing->role->value === 'supplier') === ($role === 'supplier'))
                                        <option value="{{ $role }}" @selected($currentRole === $role)>{{ $roleLabel($role) }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3 show-for" data-roles="{{ implode(',', $warehouseRoles) }}">
                            <label for="warehouse_id" class="form-label small fw-semibold">Warehouse</label>
                            <select id="warehouse_id" name="warehouse_id" class="form-select">
                                <option value="">Choose warehouse...</option>
                                @foreach($warehouses as $wh)
                                    <option value="{{ $wh->id }}" @selected((string) old('warehouse_id', $editing?->warehouse_id) === (string) $wh->id)>{{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3 show-for" data-roles="supplier">
                            <label for="company_name" class="form-label small fw-semibold">Company Name</label>
                            <input type="text" id="company_name" name="company_name" class="form-control" maxlength="255" value="{{ old('company_name', $editing?->supplier?->company_name) }}">
                        </div>

                        @unless($editing)
                            <div class="mb-3 show-for" data-roles="supplier">
                                <label for="address" class="form-label small fw-semibold">Address</label>
                                <input type="text" id="address" name="address" class="form-control" maxlength="255" value="{{ old('address') }}">
                            </div>
                        @endunless

                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">{{ $editing ? 'New Password' : 'Temporary Password' }}</label>
                            <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" placeholder="{{ $editing ? 'Leave empty to keep current' : 'Minimum 8 characters' }}" @required(! $editing)>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i> {{ $editing ? 'Save Changes' : 'Create Account' }}
                        </button>
                        @if($editing)
                            <a href="{{ route('admin.accounts') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <!-- Accounts -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.accounts') }}" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="search" class="form-label small fw-semibold text-muted">Search Name / Email</label>
                            <input type="text" id="search" name="search" class="form-control" placeholder="e.g. Rahim, supplier@..." value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3">
                            <label for="roleFilter" class="form-label small fw-semibold text-muted">Role</label>
                            <select id="roleFilter" name="role" class="form-select">
                                <option value="">All Roles</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ $roleLabel($role) }}</option>
                                @endforeach
                                <option value="administrator" @selected(request('role') === 'administrator')>Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="statusFilter" class="form-label small fw-semibold text-muted">Status</label>
                            <select id="statusFilter" name="status" class="form-select">
                                <option value="">Any Status</option>
                                <option value="active" @selected(request('status') === 'active')>Active</option>
                                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                            <a href="{{ route('admin.accounts') }}" class="btn btn-outline-secondary w-100">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Accounts</h5>
                    <small class="text-muted">{{ count($accounts) }} shown · administrator accounts are protected</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Name</th>
                                    <th>Role</th>
                                    <th>Warehouse</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-4" style="min-width: 190px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($accounts as $account)
                                    @php $isAdmin = $account->role === \App\Enums\UserRole::Administrator; @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-semibold text-dark">{{ $account->name }}</span><br>
                                            <small class="text-muted">{{ $account->email }}@if($account->phone) · {{ $account->phone }}@endif</small>
                                            @if($account->supplier)
                                                <br><small class="text-muted">{{ $account->supplier->company_name }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $account->role->label() }}</td>
                                        <td>{{ $account->warehouse?->name ?? '—' }}</td>
                                        <td class="text-center">
                                            @if($account->status === 'active')
                                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Active</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4">
                                            @if($isAdmin)
                                                <small class="text-muted"><i class="bi bi-shield-lock me-1"></i>Protected</small>
                                            @else
                                                <div class="d-inline-flex gap-1">
                                                    <a href="{{ route('admin.accounts', array_merge(request()->query(), ['edit' => $account->id])) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <form method="POST" action="{{ route('admin.accounts.status', $account) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        @if($account->status === 'active')
                                                            <input type="hidden" name="status" value="inactive">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Deactivate {{ $account->name }}? They will be signed out.');">Deactivate</button>
                                                        @else
                                                            <input type="hidden" name="status" value="active">
                                                            <button type="submit" class="btn btn-sm btn-success">Activate</button>
                                                        @endif
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">No accounts match your filters.</td>
                                    </tr>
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
    const roleSelect = document.getElementById('role');
    const groups = Array.from(document.querySelectorAll('#accountForm .show-for'));

    // Show only the fields that belong to the selected role (warehouse for staff, company for suppliers).
    function syncFields() {
        groups.forEach(group => {
            const show = group.dataset.roles.split(',').includes(roleSelect.value);
            group.classList.toggle('d-none', !show);
            group.querySelectorAll('input, select').forEach(input => { input.disabled = !show; });
        });
    }

    roleSelect.addEventListener('change', syncFields);
    syncFields();
});
</script>
@endsection
