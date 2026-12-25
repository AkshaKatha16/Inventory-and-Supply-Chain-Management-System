<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Requests\Supplier\StoreSupplierDocumentRequest;
use App\Models\SupplierDocument;
use App\Services\SupplierDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends SupplierController
{
    public function __construct(
        private readonly SupplierDocumentService $supplierDocumentService
    ) {}

    /**
     * Display the supplier's own invoices and compliance documents with the upload form.
     */
    public function index(Request $request): View
    {
        $supplier = $this->authenticatedSupplier($request);

        $documents = $this->supplierDocumentService->getDocumentsForSupplier(
            $supplier,
            $request->only(['search', 'document_type'])
        );
        $purchaseOrders = $this->supplierDocumentService->getAttachableOrders($supplier);

        return view('supplier.documents', compact('documents', 'purchaseOrders'));
    }

    /**
     * Upload a shipping invoice or compliance document.
     */
    public function store(StoreSupplierDocumentRequest $request): RedirectResponse
    {
        $supplier = $this->authenticatedSupplier($request);

        $document = $this->supplierDocumentService->storeDocument(
            $supplier,
            $request->validated(),
            $request->file('document'),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('supplier.documents')
            ->with('success', "Document {$document->original_name} uploaded successfully.");
    }

    /**
     * Download a document owned by the authenticated supplier.
     */
    public function download(Request $request, SupplierDocument $document): BinaryFileResponse
    {
        $supplier = $this->authenticatedSupplier($request);

        $path = $this->supplierDocumentService->resolveDownload(
            $supplier,
            $document,
            $request->user(),
            $request->ip()
        );

        return response()->download($path, $document->original_name);
    }
}
