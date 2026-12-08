<?php

namespace App\Http\Controllers\Manager;

use App\Http\Requests\Manager\StoreFulfillmentTaskRequest;
use App\Http\Requests\Manager\StoreWorkflowRequest;
use App\Http\Requests\Manager\UpdateFulfillmentTaskRequest;
use App\Models\FulfillmentTask;
use App\Services\WorkflowTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkflowController extends ManagerController
{
    public function __construct(
        private readonly WorkflowTaskService $workflowTaskService
    ) {}

    /**
     * Display daily/weekly workflows and pending fulfillment tasks.
     */
    public function index(Request $request): View
    {
        $warehouseId = $this->managerWarehouseId($request);

        $overview = $this->workflowTaskService->getOverview(
            $warehouseId,
            $request->only(['search', 'status', 'cadence'])
        );
        $staff = $this->workflowTaskService->getAssignableStaff($warehouseId);
        $purchaseOrders = $this->workflowTaskService->getOpenPurchaseOrders($warehouseId);

        return view('manager.workflows', compact('overview', 'staff', 'purchaseOrders'));
    }

    public function storeWorkflow(StoreWorkflowRequest $request): RedirectResponse
    {
        $workflow = $this->workflowTaskService->createWorkflow(
            $this->managerWarehouseId($request),
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('manager.workflows')
            ->with('success', "Workflow {$workflow->name} created.");
    }

    public function storeTask(StoreFulfillmentTaskRequest $request): RedirectResponse
    {
        $task = $this->workflowTaskService->createTask(
            $this->managerWarehouseId($request),
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('manager.workflows')
            ->with('success', "Task \"{$task->title}\" added.");
    }

    public function updateTask(UpdateFulfillmentTaskRequest $request, FulfillmentTask $task): RedirectResponse
    {
        $updated = $this->workflowTaskService->updateTask(
            $this->managerWarehouseId($request),
            $task,
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('manager.workflows')
            ->with('success', "Task \"{$updated->title}\" updated.");
    }
}
