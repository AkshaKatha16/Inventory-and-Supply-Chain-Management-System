
# Inventory and Supply Chain Management System

**CSE470: Software Engineering | Section 09 | Group 9**
Faculty: Sadif Ahmed
Repository: https://github.com/AkshaKatha16/Inventory-and-Supply-Chain-Management-System
Tech stack: Laravel 13 (PHP), Blade + Bootstrap 5, MySQL, MVC

A role-based web application that digitalizes warehouse and stock operations. It has 20 features for 5 roles.

## Group members

| Student ID | Name |
|---|---|
| 22299185 | Md. Nazmus Sajid |
| 24101556 | Safwan Mohammad Siam |
| 24101589 | Al-Aksha Ali Katha |
| 24101630 | Md. Raisul Islam Bhuiyan |

## Contribution (feature owner)

| Member | Features |
|---|---|
| Md. Nazmus Sajid | F1 Stock view, F5 Shipment manifests, F6 Dispatch/delay notices, F11 Supplier documents, F18 Attendance, task completion and activity logs |
| Safwan Mohammad Siam | F4 Barcode and scan logs, F8 Vehicle status, F10 Supplier catalog, F12 Supplier profile and restricted access, F16 Requisition and write-off approvals |
| Al-Aksha Ali Katha | F2 Stock arrivals and adjustments, F9 Supplier purchase orders, F15 Turnover and supplier reports, F17 Account management, F20 Broadcast and emergency notifications |
| Md. Raisul Islam Bhuiyan | F3 Threshold alerts, F7 Shipped-items log, F13 Shift schedules, F14 Workflows and fulfillment tasks, F19 Itemized expense reports |

| Role | Features |
|---|---|
| Warehouse Staff | F1, F2, F3, F4 |
| Logistics Coordinator | F5, F6, F7, F8 |
| Supplier | F9, F10, F11, F12 |
| Warehouse Manager | F13, F14, F15, F16 |
| Administrator | F17, F18, F19, F20 |

Login and logout are supporting infrastructure and are not counted as features.

---

## 1. Class diagram

![Class diagram](docs/class_diagram.png)

### 1.1 Class diagram to code mapping

Laravel keeps data in Eloquent models, rules in Services, and request handling in Controllers. So one diagram method is usually
implemented by a Service method called from a Controller method.

| Diagram class | Diagram method | Where it is implemented in the code | Feature |
|---|---|---|---|
| **User** | `login(email, password)`, `logout()` | `Auth/LoginController::store()`, `::destroy()` (+ `EnsureUserHasRole` middleware blocks wrong roles and inactive users) | infrastructure |
| User | `updateProfile()` | `SupplierProfileService::updateProfile()` (supplier profile) | F12 |
| **WarehouseStaff** | `viewStock(warehouse)` | `StockController::index()` | F1 |
| | `recordArrival(item, qty)` | `InventoryOperationController::storeArrival()` | F2 |
| | `adjustStock(item, qty)` | `InventoryOperationController::storeAdjustment()` | F2 |
| | `generateBarcode(item)` | `BarcodeController::printTag()` | F4 |
| **Warehouse** | `getStockLevels()` | `Warehouse::inventories()` relation, used by stock/threshold/report pages | F1, F3 |
| **InventoryItem** | `isLowStock()` | quantity compared with `reorder_threshold` on the `Inventory` model (`ThresholdController::index()`) | F3 |
| | `updateQuantity(delta)` | `Inventory.quantity_on_hand` changed in `ApprovalService::approveWriteOff()` (and F2 arrival/adjustment) | F2, F16 |
| **ScanLog** | (attributes) | `ScanLog` model, listed by `BarcodeController::index()` | F4 |
| **LogisticsCoordinator** | `uploadManifest(po, trackingNo)` | `ShipmentController::storeManifest()` | F5 |
| | `updateShipmentStatus(s, status)` | `ShipmentNotificationService::sendNotification()` (sets dispatched/delayed + writes `ShipmentLog`) | F6 |
| | `viewShipmentLogs()` | `ShipmentLogService::getPerformanceLogs()` via `ShipmentLogController::index()` | F7 |
| **Shipment** | `markDispatched()`, `markDelayed(reason)` | `ShipmentNotificationService::sendNotification()` with type `dispatched` or `delayed` | F6 |
| **Vehicle** | `checkAvailability()` | `VehicleFleetService::getFleetStatus()` / `::updateVehicleStatus()` | F8 |
| **Supplier** | `viewPurchaseOrders()` | `SupplierOrderService::getPurchaseOrdersForSupplier()` | F9 |
| | `updateCatalog(item)` | `SupplierCatalogService::updateCatalogItem()` | F10 |
| | `uploadInvoice(doc)` | `SupplierDocumentService::storeDocument()` | F11 |
| **CatalogItem** | `updatePrice()`, `updateAvailability()` | `SupplierCatalog` model, changed by `SupplierCatalogService::updateCatalogItem()` | F10 |
| **Document** | (attributes) | `SupplierDocument` model (private disk) | F11 |
| **PurchaseOrder** | `updateStatus(status)` | `SupplierOrderService::acknowledgeOrder()` (issued -> acknowledged) and `ApprovalService::decideRequisition()` (draft -> issued / cancelled) | F9, F16 |
| | `addLine(line)`, `calculateTotal()` | Lines are `PurchaseOrderItem` rows; totals (quantity x unit price) are calculated in the services, not as model methods | F9, F16 |
| **OrderLine** | `getSubtotal()` | `PurchaseOrderItem` (quantity x unit_price), calculated in the services | F9, F16 |
| **Shift** | (attributes) | `Shift` model | F13 |
| **WarehouseManager** | `updateShift(shift)` | `ShiftScheduleService::createShift()`, `::updateShift()`, `::deleteShift()` | F13 |
| | `approveRequisition(po)` | `ApprovalService::approveRequisition()` / `::rejectRequisition()` | F16 |
| | `approveWriteOff(item, qty)` | `ApprovalService::approveWriteOff()` | F16 |
| | `viewPerformanceMetrics()` | `ManagerReportService::buildReport()` via `Manager/ReportController::index()` | F15 |
| **Administrator** | `manageAccount(user, action)` | `AccountManagementService::manageAccount()` | F17 |
| | `broadcastAlert(message)` | `BroadcastService::broadcastAlert()` | F20 |
| | `generateExpenseReport()` | `ExpenseReportService::generateExpenseReport()` returns a `Report` | F19 |
| **Report** | `generate()`, `export(format)` | `App\Support\Report::generate()`, `::export('csv')` | F19 (F15 uses `ManagerReportService::toCsvRows()`) |
| **ActivityLog** | `performs` | `ActivityLog` model, written by the services of F6, F8-F20 and shown in F12 and F18 | F12, F18 |
| **Notification** | `send()` | Laravel notifications: `ShipmentStatusNotification` (F6), `ApprovalDecisionNotification` (F16), `SystemBroadcastNotification` (F20) | F6, F16, F20 |

---

## 2. Feature summary

Status: **Complete** means real database logic. **Placeholder** means the page works but the controller still uses
hard-coded sample data or does not save anything yet (see section 5).

| ID | Feature | Actor | URL | Status |
|---|---|---|---|---|
| F1 | Stock availability and inventory locations | Warehouse Staff | `/stock` | Placeholder |
| F2 | Stock arrivals, adjustments and categorization | Warehouse Staff | `/inventory/operations` | Placeholder |
| F3 | Inventory thresholds and low-stock alerts | Warehouse Staff | `/inventory/thresholds` | Partial |
| F4 | Barcode labels and scan logs | Warehouse Staff | `/inventory/barcode` | Placeholder |
| F5 | Shipping manifests and tracking numbers linked to POs | Logistics Coordinator | `/logistics/shipments` | Placeholder |
| F6 | Dispatch and delay notifications | Logistics Coordinator | `/logistics/notifications` | Complete |
| F7 | Shipment logs for performance review | Logistics Coordinator | `/logistics/logs` | Complete |
| F8 | Vehicle and transport equipment status | Logistics Coordinator | `/logistics/vehicles` | Complete |
| F9 | View active purchase orders | Supplier | `/supplier/orders` | Complete |
| F10 | Update catalog, pricing, lead times, availability | Supplier | `/supplier/catalog` | Complete |
| F11 | Upload shipping invoices and compliance documents | Supplier | `/supplier/documents` | Complete |
| F12 | Secure supplier data and restricted access | Supplier | `/supplier/profile` | Complete |
| F13 | Shift schedules and workstation assignments | Warehouse Manager | `/manager/schedules` | Complete |
| F14 | Daily/weekly workflows and pending fulfillment tasks | Warehouse Manager | `/manager/workflows` | Complete |
| F15 | Inventory turnover reports and supplier performance | Warehouse Manager | `/manager/reports` | Complete |
| F16 | Authorize purchase requisitions and approve write-offs | Warehouse Manager | `/manager/approvals` | Complete |
| F17 | Manage staff, supplier and management accounts | Administrator | `/admin/accounts` | Complete |
| F18 | Attendance, task completion rates and activity logs | Administrator | `/admin/activity` | Complete |
| F19 | Itemized financial expense reports | Administrator | `/admin/expenses` | Complete |
| F20 | System-wide broadcast and emergency notifications | Administrator | `/admin/broadcasts`, `/notices` | Complete |

---

## 3. Function reference per feature

Every row is `Class::method()` followed by what it does.

### Warehouse Staff

**F1. Stock Availability and Inventory Locations** (`/stock`)
- `StockController::index()`: shows SKU, item, category, storage location, quantity and status (In Stock, Low Stock, Out of Stock). Print stock sheet, search and filter by location are on the page.

**F2. Inventory Operations and Movements** (`/inventory/operations`)
- `InventoryOperationController::index()`: shows the arrival form, the adjustment form and recent movements.
- `::storeArrival()`: record incoming stock (SKU, quantity, target location, supplier/shipment note).
- `::storeAdjustment()`: record a stock correction (type such as Damaged/Defective, signed quantity, reason).
- Models: `StockTransaction` (every movement), `Category` (item categorization).

**F3. Inventory Threshold Warnings** (`/inventory/thresholds`)
- `ThresholdController::index()`: lists inventory lines that are low on stock and counts the items that need restock.
- `::update()`: intended to change the low-stock threshold of one inventory record (no route yet).

**F4. Barcode Tags and Scan Logs** (`/inventory/barcode`)
- `BarcodeController::index()`: shows the label form and the recent scan log (scan ID, SKU, item, scanned by, action, time).
- `::printTag()`: print a barcode tag for an item (SKU, number of labels, printer).
- Models: `BarcodeLabel`, `ScanLog`.

### Logistics Coordinator

**F5. Shipment Tracking and Vendor Dispatches** (`/logistics/shipments`)
- `ShipmentController::index()`: shipments with status, manifest, ETA; counts of In Transit and Dispatched.
- `::storeManifest()`: upload a shipping manifest (PDF/scan) with PO reference, tracking number and vendor.
- Models: `Shipment`, `Manifest`.

**F6. Dispatch and Delay Notices** (`/logistics/notifications`)
- `ShipmentNotificationController::index()`: notice list with counts (total, dispatched, delayed, unread) and filters.
- `::store()`: send a dispatch or delay notice for a shipment.
- `::markAsRead()`, `::markAllAsRead()`: mark one or all notices as read.
- `ShipmentNotificationService::sendNotification()`: checks tracking number and PO match, blocks delivered/cancelled shipments, requires a later ETA for a delay, sets the shipment to dispatched or delayed, writes a `ShipmentLog`, and sends the notice by mail and database to the chosen audience.
- `::getNotificationsForUser()`, `::markAsRead()`, `::markAllAsRead()`: read side of the same notices.
- `ShipmentStatusNotification`: the Laravel notification (mail + database).

**F7. Shipped-Items Log** (`/logistics/logs`)
- `ShipmentLogController::index()`: shows the log page.
- `ShipmentLogService::getPerformanceLogs()`: summary (total shipments, currently shipped, previously shipped, on-time rate), search and filters, vendor, dispatch/delivery timeline and latest audit note per shipment.

**F8. Vehicle and Transport Equipment Status** (`/logistics/vehicles`)
- `VehicleController::index()`: fleet page.
- `VehicleFleetService::getFleetStatus()`: totals for available, in-transit and maintenance vehicles, plus registration, type, capacity, assignment/location and last service date.
- `::updateVehicleStatus()` / `VehicleController::updateStatus()`: change a vehicle's status, route/location and driver.

### Supplier (each supplier sees only their own data)

**F9. Supplier Purchase Orders** (`/supplier/orders`)
- `PurchaseOrderController::index()`: own orders with totals, line items (SKU, specification, quantity, unit price, line total) and a status filter.
- `SupplierOrderService::getPurchaseOrdersForSupplier()`: loads only this supplier's orders.
- `::acknowledgeOrder()` / `PurchaseOrderController::acknowledge()`: acknowledge an issued order.

**F10. Supplier Catalog** (`/supplier/catalog`)
- `CatalogController::index()`: own catalog with active/unavailable totals and average lead time.
- `SupplierCatalogService::getCatalogForSupplier()`: own catalog rows only.
- `::updateCatalogItem()` / `CatalogController::update()`: change unit price, lead time, available quantity and available/suspended flag, with numeric limits.

**F11. Invoices and Compliance Documents** (`/supplier/documents`)
- `DocumentController::index()`, `::store()`, `::download()`: list, upload and download own documents.
- `SupplierDocumentService::storeDocument()`: stores PDF, JPG, PNG, DOC or DOCX (max 5 MB) on a private disk; every upload and download goes to the activity log.
- `::getAttachableOrders()`: own purchase orders the file can be attached to.
- `::resolveDownload()`: ownership check before the file is returned.

**F12. Supplier Data and Restricted Access** (`/supplier/profile`)
- `ProfileController::show()`, `::update()`: view and update the own profile.
- `SupplierProfileService::getProfile()`: profile with counts of own orders, catalog items and documents.
- `::getAccessHistory()`: last events from the activity log for this supplier.
- `::updateProfile()`: company name, contact, e-mail, phone, address, tax ID. Another supplier's data returns 403.

### Warehouse Manager

**F13. Shift Schedules and Workstations** (`/manager/schedules`)
- `ShiftController::index()`, `::store()`, `::update()`, `::destroy()`.
- `ShiftScheduleService::getWeeklySchedule()`: Saturday-to-Friday roster with totals.
- `::getSchedulableStaff()`, `::getWorkstations()`: dropdown data (own warehouse only).
- `::createShift()`, `::updateShift()`, `::deleteShift()`: end time must be after start time; no overlapping shift for the same staff member or workstation.

**F14. Workflows and Fulfillment Tasks** (`/manager/workflows`)
- `WorkflowController::index()`, `::storeWorkflow()`, `::storeTask()`, `::updateTask()`.
- `WorkflowTaskService::getOverview()`: workflows with their open tasks (default list shows open tasks only).
- `::createWorkflow()`, `::createTask()`: daily/weekly workflows; tasks assigned to staff and linked to open POs.
- `::updateTask()`: pending / in progress / completed / cancelled. Completed or cancelled tasks cannot be reopened.
- `::getAssignableStaff()`, `::getOpenPurchaseOrders()`: dropdown data.

**F15. Turnover and Supplier Performance Reports** (`/manager/reports`)
- `Manager/ReportController::index()`: report for the last 30, 60 or 90 days. `::export()`: same report as CSV.
- `ManagerReportService::buildReport()`: combines both parts below.
- `::getInventoryTurnover()`: turnover = issued quantity / average stock (average = (opening + closing) / 2). Fast (1.0 or more), Normal (0.3 or more), Slow (below 0.3).
- `::getSupplierPerformance()`: on-time % = on-time deliveries / (delivered + currently delayed). Excellent (90 or more), Good (75 or more), otherwise Needs attention.
- `::normalizePeriod()`, `::toCsvRows()`: period check and CSV rows.

**F16. Requisition Authorization and Write-off Approval** (`/manager/approvals`)
- `ApprovalController::index()`, `::decideRequisition()`, `::decideWriteOff()`.
- `ApprovalService::getOverview()`: pending/approved/rejected lists and counts for the manager's warehouse.
- `::approveRequisition(po)` / `::rejectRequisition(po)`: a draft purchase order becomes issued (the supplier can then see it) or cancelled.
- `::approveWriteOff(item, qty)`: removes the quantity from stock and records a negative `write_off` stock transaction. Blocked when quantity is more than stock on hand.
- `::decideWriteOff()`: approve (calls `approveWriteOff`) or reject a write-off request.
- Rules: only the manager's own warehouse (otherwise 403); a manager cannot decide a request they raised; a decided request cannot be decided again. The requester gets a notification and the action is written to the activity log.

### Administrator

**F17. Account Management** (`/admin/accounts`)
- `AccountController::index()`, `::store()`, `::update()`, `::updateStatus()`.
- `AccountManagementService::getOverview()`: accounts with search, role and status filters and totals.
- `::manageAccount(user, action)`: actions `create`, `update`, `activate`, `deactivate`.
- Rules: administrator accounts cannot be changed here; staff/logistics/manager need a warehouse; a supplier account also creates the supplier profile and a supplier cannot be changed into an internal role; deactivating also signs the user out.

**F18. Attendance, Task Completion and Activity Logs** (`/admin/activity`)
- `ActivityController::index()`, `::storeAttendance()`.
- `AdminActivityService::getOverview()`: last 7, 30 or 90 days. Attendance rate = (present + late) / recorded days. Task completion rate = completed / (assigned - cancelled).
- `::getLogs()`: latest 50 activity log rows, filter by text, action and user.
- `::recordAttendance()`: one row per person per day (saving again corrects it); check-out must be after check-in.

**F19. Itemized Financial Expense Reports** (`/admin/expenses`)
- `ExpenseReportController::index()`, `::store()`, `::export()`.
- `ExpenseReportService::generateExpenseReport()`: returns a `Report` with totals by category and by warehouse, itemized lines and the grand total (date, warehouse and category filters).
- `::recordExpense()`: add one expense (category, amount above 0, date not in the future).
- `Report::generate()`, `::export('csv')`: on-screen figures and CSV rows (formula-safe cells).

**F20. System-wide Broadcast and Emergency Notifications** (`/admin/broadcasts`, `/notices`)
- `BroadcastController::index()`, `::store()`.
- `BroadcastService::broadcastAlert(message)`: saves the broadcast (severity info, warning or emergency; audience everyone or one role) and notifies every active user in the audience. Everyone gets an in-app notice; warning and emergency are also e-mailed.
- `::getOverview()`: history with delivered and read counts.
- `NoticeController::index()`, `::markAsRead()`, `::markAllAsRead()` with `BroadcastService::inboxFor()`, `::markRead()`, `::markAllRead()`: the notice inbox every role can open.

---

## 4. Shared parts

- `EnsureUserHasRole` middleware: every route is protected by `role:...`; wrong role gives 403.
- `RoleNavigation`: sidebar links per role.
- `DashboardController`: one dashboard per role with summary cards.
- `Admin/AdminRequest`: base form request for F17 to F20 (administrator only).
- `ActivityLog`: who did what (action, description, IP), used by F11, F12, F16 to F20.


