<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryOperationController;
use App\Http\Controllers\Logistics\ShipmentLogController;
use App\Http\Controllers\Logistics\ShipmentNotificationController;
use App\Http\Controllers\Logistics\VehicleController;
use App\Http\Controllers\Manager\ReportController;
use App\Http\Controllers\Manager\ShiftController;
use App\Http\Controllers\Manager\WorkflowController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\Supplier\CatalogController;
use App\Http\Controllers\Supplier\DocumentController;
use App\Http\Controllers\Supplier\ProfileController;
use App\Http\Controllers\Supplier\PurchaseOrderController;
use App\Http\Controllers\ThresholdController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/', function () {
        $user = auth()->user();
        if ($user && method_exists($user->role, 'dashboardRoute')) {
            return redirect()->route($user->role->dashboardRoute());
        }
        return redirect('/dashboard/manager');
    })->name('home');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Dashboards
    Route::get('/dashboard/staff', [DashboardController::class, 'staff'])
        ->middleware('role:warehouse_staff')
        ->name('dashboard.staff');

    Route::get('/dashboard/logistics', [DashboardController::class, 'logistics'])
        ->middleware('role:logistics_coordinator')
        ->name('dashboard.logistics');

    Route::get('/dashboard/supplier', [DashboardController::class, 'supplier'])
        ->middleware('role:supplier')
        ->name('dashboard.supplier');

    Route::get('/dashboard/manager', [DashboardController::class, 'manager'])
        ->middleware('role:warehouse_manager')
        ->name('dashboard.manager');

    Route::get('/dashboard/admin', [DashboardController::class, 'admin'])
        ->middleware('role:administrator')
        ->name('dashboard.admin');

    // Feature 1: Stock View
    Route::get('/stock', [StockController::class, 'index'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('stock.index');

    // Feature 2: Stock Operations (Arrivals, Adjustments & Sorting)
    Route::get('/inventory/operations', [InventoryOperationController::class, 'index'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('inventory.operations');

    Route::post('/inventory/arrival', [InventoryOperationController::class, 'storeArrival'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('inventory.arrival');

    Route::post('/inventory/adjustment', [InventoryOperationController::class, 'storeAdjustment'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('inventory.adjustment');

    // Feature 3: Threshold Warnings
    Route::get('/inventory/thresholds', [ThresholdController::class, 'index'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('inventory.thresholds');

    // Feature 4: Barcode Printing & Scan Logs
    Route::get('/inventory/barcode', [BarcodeController::class, 'index'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('inventory.barcode');

    Route::post('/inventory/barcode/print', [BarcodeController::class, 'printTag'])
        ->middleware('role:warehouse_staff,warehouse_manager,administrator')
        ->name('barcode.print');

    // Feature 5: Shipment Tracking & Manifest Upload
    Route::get('/logistics/shipments', [ShipmentController::class, 'index'])
        ->middleware('role:logistics_coordinator,administrator')
        ->name('logistics.shipments');

    Route::post('/logistics/manifest', [ShipmentController::class, 'storeManifest'])
        ->middleware('role:logistics_coordinator,administrator')
        ->name('logistics.manifest.store');

    // Feature 6: Dispatch & Delay Notifications
    Route::get('/logistics/notifications', [ShipmentNotificationController::class, 'index'])
        ->middleware('role:logistics_coordinator,warehouse_staff,administrator')
        ->name('logistics.notifications');

    Route::post('/logistics/notifications', [ShipmentNotificationController::class, 'store'])
        ->middleware('role:logistics_coordinator,administrator')
        ->name('logistics.notifications.store');

    Route::post('/logistics/notifications/read-all', [ShipmentNotificationController::class, 'markAllAsRead'])
        ->middleware('role:logistics_coordinator,warehouse_staff,administrator')
        ->name('logistics.notifications.readAll');

    Route::post('/logistics/notifications/{id}/read', [ShipmentNotificationController::class, 'markAsRead'])
        ->middleware('role:logistics_coordinator,warehouse_staff,administrator')
        ->name('logistics.notifications.read');

    // Feature 7: Shipment Logs & Performance Review
    Route::get('/logistics/logs', [ShipmentLogController::class, 'index'])
        ->middleware('role:logistics_coordinator,warehouse_manager,administrator')
        ->name('logistics.logs');

    // Feature 8: Delivery Vehicles Availability & Status
    Route::get('/logistics/vehicles', [VehicleController::class, 'index'])
        ->middleware('role:logistics_coordinator,administrator')
        ->name('logistics.vehicles');

    Route::patch('/logistics/vehicles/{vehicle}/status', [VehicleController::class, 'updateStatus'])
        ->middleware('role:logistics_coordinator,administrator')
        ->name('logistics.vehicles.status');

    // Feature 9: Supplier Active Purchase Orders & Specifications
    Route::get('/supplier/orders', [PurchaseOrderController::class, 'index'])
        ->middleware('role:supplier')
        ->name('supplier.orders');

    Route::post('/supplier/orders/{id}/acknowledge', [PurchaseOrderController::class, 'acknowledge'])
        ->middleware('role:supplier')
        ->name('supplier.orders.acknowledge');

    // Feature 10: Supplier Catalog Pricing, Lead Times & Availability
    Route::get('/supplier/catalog', [CatalogController::class, 'index'])
        ->middleware('role:supplier')
        ->name('supplier.catalog');

    Route::put('/supplier/catalog', [CatalogController::class, 'update'])
        ->middleware('role:supplier')
        ->name('supplier.catalog.update');

    // Feature 11: Supplier Shipping Invoices & Compliance Documents
    Route::get('/supplier/documents', [DocumentController::class, 'index'])
        ->middleware('role:supplier')
        ->name('supplier.documents');

    Route::post('/supplier/documents', [DocumentController::class, 'store'])
        ->middleware('role:supplier')
        ->name('supplier.documents.store');

    Route::get('/supplier/documents/{document}/download', [DocumentController::class, 'download'])
        ->middleware('role:supplier')
        ->name('supplier.documents.download');

    // Feature 12: Supplier Data Storage & Restricted Access
    Route::get('/supplier/profile', [ProfileController::class, 'show'])
        ->middleware('role:supplier')
        ->name('supplier.profile');

    Route::put('/supplier/profile', [ProfileController::class, 'update'])
        ->middleware('role:supplier')
        ->name('supplier.profile.update');

    // Feature 13: Shift Schedules & Workstation Assignments
    Route::get('/manager/schedules', [ShiftController::class, 'index'])
        ->middleware('role:warehouse_manager')
        ->name('manager.schedules');

    Route::post('/manager/schedules', [ShiftController::class, 'store'])
        ->middleware('role:warehouse_manager')
        ->name('manager.schedules.store');

    Route::put('/manager/schedules/{shift}', [ShiftController::class, 'update'])
        ->middleware('role:warehouse_manager')
        ->name('manager.schedules.update');

    Route::delete('/manager/schedules/{shift}', [ShiftController::class, 'destroy'])
        ->middleware('role:warehouse_manager')
        ->name('manager.schedules.destroy');

    // Feature 14: Daily/Weekly Workflows & Pending Fulfillment Tasks
    Route::get('/manager/workflows', [WorkflowController::class, 'index'])
        ->middleware('role:warehouse_manager')
        ->name('manager.workflows');

    Route::post('/manager/workflows', [WorkflowController::class, 'storeWorkflow'])
        ->middleware('role:warehouse_manager')
        ->name('manager.workflows.store');

    Route::post('/manager/tasks', [WorkflowController::class, 'storeTask'])
        ->middleware('role:warehouse_manager')
        ->name('manager.tasks.store');

    Route::patch('/manager/tasks/{task}', [WorkflowController::class, 'updateTask'])
        ->middleware('role:warehouse_manager')
        ->name('manager.tasks.update');

    // Feature 15: Inventory Turnover Reports & Supplier Performance Metrics
    Route::get('/manager/reports', [ReportController::class, 'index'])
        ->middleware('role:warehouse_manager')
        ->name('manager.reports');

    Route::get('/manager/reports/export', [ReportController::class, 'export'])
        ->middleware('role:warehouse_manager')
        ->name('manager.reports.export');
});
