<?php

namespace App\Http\Controllers\Supplier;

use App\Models\PurchaseOrder;
use App\Services\SupplierOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderController extends SupplierController
{
    public function __construct(
        private readonly SupplierOrderService $supplierOrderService
    ) {}

    /**
     * Display active purchase orders and line-item specifications for the authenticated supplier.
     */
    public function index(Request $request): View
    {
        $supplier = $this->authenticatedSupplier($request);

        $purchaseOrders = $this->supplierOrderService->getPurchaseOrdersForSupplier(
            $supplier,
            $request->only(['search', 'status'])
        );

        return view('supplier.orders', compact('purchaseOrders'));
    }

    /**
     * Acknowledge an issued purchase order owned by the authenticated supplier.
     */
    public function acknowledge(Request $request, int $id): RedirectResponse
    {
        $supplier = $this->authenticatedSupplier($request);
        $purchaseOrder = PurchaseOrder::query()->findOrFail($id);

        $updated = $this->supplierOrderService->acknowledgeOrder(
            $supplier,
            $purchaseOrder,
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('supplier.orders')
            ->with('success', "Purchase order {$updated->po_number} acknowledged for fulfillment.");
    }
}
