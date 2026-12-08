@extends('layouts.app')

@section('title', 'Supplier Data & Access')
@section('heading', 'Your Supplier Data')

@section('content')
@php
    $profile = $profile ?? [];
    $accessHistory = $accessHistory ?? [];
    $records = $profile['records'] ?? ['purchase_orders' => 0, 'catalog_items' => 0, 'documents' => 0];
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
            <h2 class="fw-bold mb-1">Supplier Data & Restricted Access</h2>
            <p class="text-muted mb-0">Review the company details stored for your account. Your purchase orders, catalog, and documents are visible only to you and authorised warehouse roles.</p>
        </div>
        <span class="badge bg-light text-dark border px-3 py-2">
            <i class="bi bi-shield-lock me-1"></i> Signed in as {{ $profile['login_email'] ?? auth()->user()->email }}
        </span>
    </div>

    <!-- Record Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Purchase Orders</small>
                    <h3 class="fw-bold mb-0 mt-1">{{ $records['purchase_orders'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Catalog Items</small>
                    <h3 class="fw-bold mb-0 mt-1 text-primary">{{ $records['catalog_items'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold">Stored Documents</small>
                    <h3 class="fw-bold mb-0 mt-1 text-success">{{ $records['documents'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Profile Form -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-building me-2"></i>Company Profile
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('supplier.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="company_name" class="form-label small fw-semibold">Company Name</label>
                            <input type="text" id="company_name" name="company_name" class="form-control" maxlength="255" value="{{ old('company_name', $profile['company_name'] ?? '') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="contact_name" class="form-label small fw-semibold">Contact Person</label>
                            <input type="text" id="contact_name" name="contact_name" class="form-control" maxlength="255" value="{{ old('contact_name', $profile['contact_name'] ?? '') }}" required>
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="email" class="form-label small fw-semibold">Business Email</label>
                                <input type="email" id="email" name="email" class="form-control" maxlength="255" value="{{ old('email', $profile['email'] ?? '') }}" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="phone" class="form-label small fw-semibold">Phone</label>
                                <input type="text" id="phone" name="phone" class="form-control" maxlength="30" value="{{ old('phone', $profile['phone'] ?? '') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label small fw-semibold">Address</label>
                            <input type="text" id="address" name="address" class="form-control" maxlength="255" value="{{ old('address', $profile['address'] ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="tax_id" class="form-label small fw-semibold">Tax ID</label>
                            <input type="text" id="tax_id" name="tax_id" class="form-control" maxlength="255" value="{{ old('tax_id', $profile['tax_id'] ?? '') }}">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i> Save Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Access Rules + History -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Who Can See Your Data</h5>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Only your supplier account can open your purchase orders, catalog, and documents.</li>
                        <li>Other suppliers can never view or change your records.</li>
                        <li>Uploaded files are kept in private storage and are served only after an ownership check.</li>
                        <li>Every upload, download, and profile change is written to your activity history below.</li>
                    </ul>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Recent Account Activity</h5>
                    <small class="text-muted">Last {{ count($accessHistory) }} events</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">When</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th class="pe-4">IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($accessHistory as $entry)
                                    <tr>
                                        <td class="ps-4">{{ $entry['recorded_at'] }}</td>
                                        <td class="font-monospace text-primary">{{ $entry['action'] }}</td>
                                        <td>{{ $entry['description'] }}</td>
                                        <td class="pe-4 text-muted">{{ $entry['ip_address'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">No account activity recorded yet.</td>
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
@endsection
