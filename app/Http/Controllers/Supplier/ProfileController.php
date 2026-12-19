<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Requests\Supplier\UpdateSupplierProfileRequest;
use App\Services\SupplierProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends SupplierController
{
    public function __construct(
        private readonly SupplierProfileService $supplierProfileService
    ) {}

    /**
     * Display the supplier's own profile, record summary, and access history.
     */
    public function show(Request $request): View
    {
        $supplier = $this->authenticatedSupplier($request);

        $profile = $this->supplierProfileService->getProfile($supplier);
        $accessHistory = $this->supplierProfileService->getAccessHistory($request->user());

        return view('supplier.profile', compact('profile', 'accessHistory'));
    }

    /**
     * Update the authenticated supplier's own profile.
     */
    public function update(UpdateSupplierProfileRequest $request): RedirectResponse
    {
        $supplier = $this->authenticatedSupplier($request);

        $this->supplierProfileService->updateProfile(
            $supplier,
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('supplier.profile')
            ->with('success', 'Supplier profile updated successfully.');
    }
}
