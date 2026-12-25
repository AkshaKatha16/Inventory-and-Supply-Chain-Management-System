<?php

namespace App\Http\Controllers\Manager;

use App\Http\Requests\Manager\DecideApprovalRequest;
use App\Models\PurchaseOrder;
use App\Models\WriteOff;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends ManagerController
{
    public function __construct(private readonly ApprovalService $approvalService) {}

    public function index(Request $request): View
    {
        $overview = $this->approvalService->getOverview(
            $this->managerWarehouseId($request),
            $request->only(['status'])
        );

        return view('manager.approvals', compact('overview'));
    }

    public function decideRequisition(DecideApprovalRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $decided = $this->approvalService->decideRequisition(
            $purchaseOrder,
            $this->managerWarehouseId($request),
            $request->validated('decision'),
            $request->user(),
            $request->ip()
        );

        $label = $decided->status === PurchaseOrder::STATUS_CANCELLED ? 'rejected' : 'approved';

        return redirect()->route('manager.approvals')
            ->with('success', "Requisition {$decided->po_number} {$label}.");
    }

    public function decideWriteOff(DecideApprovalRequest $request, WriteOff $writeOff): RedirectResponse
    {
        $decided = $this->approvalService->decideWriteOff(
            $writeOff,
            $this->managerWarehouseId($request),
            $request->validated('decision'),
            $request->user(),
            $request->ip()
        );

        return redirect()->route('manager.approvals')
            ->with('success', "Write-off #{$decided->id} {$decided->status}.");
    }
}
