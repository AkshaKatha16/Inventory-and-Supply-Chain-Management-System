<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Broadcast;
use App\Models\Expense;
use App\Models\FulfillmentTask;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Manifest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\ScanLog;
use App\Models\Shift;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use App\Models\SupplierCatalog;
use App\Models\SupplierDocument;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use App\Models\WriteOff;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function staff(): View
    {
        return view('dashboards.warehouse-staff', [
            'cards' => [
                ['label' => 'Warehouses', 'value' => Warehouse::query()->count()],
                ['label' => 'Items', 'value' => Item::query()->count()],
                ['label' => 'Stock records', 'value' => Inventory::query()->count()],
                ['label' => 'Scan logs', 'value' => ScanLog::query()->count()],
            ],
        ]);
    }

    public function logistics(): View
    {
        return view('dashboards.logistics-coordinator', [
            'cards' => [
                ['label' => 'Shipments', 'value' => Shipment::query()->count()],
                ['label' => 'Manifests', 'value' => Manifest::query()->count()],
                ['label' => 'Vehicles', 'value' => Vehicle::query()->count()],
                ['label' => 'Shipment logs', 'value' => ShipmentLog::query()->count()],
            ],
        ]);
    }

    public function supplier(): View
    {
        $supplierId = auth()->user()?->supplier?->id;

        return view('dashboards.supplier', [
            'cards' => [
                ['label' => 'Purchase orders', 'value' => $supplierId ? PurchaseOrder::query()->where('supplier_id', $supplierId)->count() : 0],
                ['label' => 'Catalog items', 'value' => $supplierId ? SupplierCatalog::query()->where('supplier_id', $supplierId)->count() : 0],
                ['label' => 'Documents', 'value' => $supplierId ? SupplierDocument::query()->where('supplier_id', $supplierId)->count() : 0],
            ],
        ]);
    }

    public function manager(): View
    {
        return view('dashboards.warehouse-manager', [
            'cards' => [
                ['label' => 'Shifts', 'value' => Shift::query()->count()],
                ['label' => 'Open tasks', 'value' => FulfillmentTask::query()->where('status', FulfillmentTask::STATUS_PENDING)->count()],
                ['label' => 'Requisitions', 'value' => PurchaseRequisition::query()->where('status', PurchaseRequisition::STATUS_PENDING)->count()],
                ['label' => 'Write-offs', 'value' => WriteOff::query()->where('status', WriteOff::STATUS_PENDING)->count()],
            ],
        ]);
    }

    public function admin(): View
    {
        return view('dashboards.administrator', [
            'cards' => [
                ['label' => 'Accounts', 'value' => User::query()->count()],
                ['label' => 'Attendance rows', 'value' => Attendance::query()->count()],
                ['label' => 'Expenses', 'value' => Expense::query()->count()],
                ['label' => 'Broadcasts', 'value' => Broadcast::query()->count()],
                ['label' => 'Activity logs', 'value' => ActivityLog::query()->count()],
            ],
        ]);
    }
}
