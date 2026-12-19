<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Requests\Supplier\UpdateSupplierCatalogRequest;
use App\Services\SupplierCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends SupplierController
{
    public function __construct(
        private readonly SupplierCatalogService $supplierCatalogService
    ) {}

    /**
     * Display the authenticated supplier's product catalog, pricing, and lead times.
     */
    public function index(Request $request): View
    {
        $supplier = $this->authenticatedSupplier($request);

        $catalogItems = $this->supplierCatalogService->getCatalogForSupplier(
            $supplier,
            $request->only(['search', 'is_active'])
        );

        return view('supplier.catalog', compact('catalogItems'));
    }

    /**
     * Update unit price, lead time, available quantity, and availability for a catalog item.
     */
    public function update(UpdateSupplierCatalogRequest $request): RedirectResponse
    {
        $supplier = $this->authenticatedSupplier($request);

        $updated = $this->supplierCatalogService->updateCatalogItem(
            $supplier,
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        $sku = $updated->item?->sku ?? '#'.$updated->id;

        return redirect()
            ->route('supplier.catalog')
            ->with('success', "Catalog entry {$sku} updated successfully.");
    }
}
