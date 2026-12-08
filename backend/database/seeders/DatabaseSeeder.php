<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\FulfillmentTask;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Manifest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Shift;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\SupplierCatalog;
use App\Models\SupplierDocument;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use App\Models\Workflow;
use App\Models\Workstation;
use App\Notifications\ShipmentStatusNotification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $centralWarehouse = Warehouse::query()->firstOrCreate(
            ['code' => 'WH-DHK-01'],
            [
                'name' => 'Central Warehouse',
                'address' => 'Tejgaon Industrial Area',
                'city' => 'Dhaka',
                'capacity' => 5000,
            ]
        );

        $portWarehouse = Warehouse::query()->firstOrCreate(
            ['code' => 'WH-CTG-02'],
            [
                'name' => 'Warehouse B (Packaging Wing)',
                'address' => 'Patenga Logistics Zone',
                'city' => 'Chattogram',
                'capacity' => 8000,
            ]
        );

        $accounts = [
            [
                'name' => 'Warehouse Staff',
                'email' => 'staff@inventory.test',
                'phone' => '01711111111',
                'role' => UserRole::WarehouseStaff,
                'warehouse_id' => $centralWarehouse->id,
            ],
            [
                'name' => 'Logistics Coordinator',
                'email' => 'logistics@inventory.test',
                'phone' => '01722222222',
                'role' => UserRole::LogisticsCoordinator,
                'warehouse_id' => $centralWarehouse->id,
            ],
            [
                'name' => 'Supplier User',
                'email' => 'supplier@inventory.test',
                'phone' => '01733333333',
                'role' => UserRole::Supplier,
            ],
            [
                'name' => 'Global Steel Rep',
                'email' => 'steel-supplier@inventory.test',
                'phone' => '01733333334',
                'role' => UserRole::Supplier,
            ],
            [
                'name' => 'Warehouse Manager',
                'email' => 'manager@inventory.test',
                'phone' => '01744444444',
                'role' => UserRole::WarehouseManager,
                'warehouse_id' => $centralWarehouse->id,
            ],
            [
                'name' => 'Administrator',
                'email' => 'admin@inventory.test',
                'phone' => '01755555555',
                'role' => UserRole::Administrator,
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'phone' => $account['phone'],
                    'role' => $account['role'],
                    'warehouse_id' => $account['warehouse_id'] ?? null,
                    'password' => 'password',
                    'status' => User::STATUS_ACTIVE,
                    'email_verified_at' => now(),
                ]
            );
        }

        $staffUser = User::query()->where('email', 'staff@inventory.test')->firstOrFail();
        $logisticsUser = User::query()->where('email', 'logistics@inventory.test')->firstOrFail();
        $supplierUser = User::query()->where('email', 'supplier@inventory.test')->firstOrFail();
        $steelSupplierUser = User::query()->where('email', 'steel-supplier@inventory.test')->firstOrFail();
        $managerUser = User::query()->where('email', 'manager@inventory.test')->firstOrFail();

        $primarySupplier = Supplier::query()->firstOrCreate(
            ['user_id' => $supplierUser->id],
            [
                'company_name' => 'Dhaka Textile Supply',
                'contact_name' => $supplierUser->name,
                'email' => $supplierUser->email,
                'phone' => $supplierUser->phone,
                'address' => 'Narayanganj, Dhaka',
            ]
        );

        $secondarySupplier = Supplier::query()->firstOrCreate(
            ['user_id' => $steelSupplierUser->id],
            [
                'company_name' => 'Global Steel Suppliers',
                'contact_name' => $steelSupplierUser->name,
                'email' => $steelSupplierUser->email,
                'phone' => $steelSupplierUser->phone,
                'address' => 'Sitakunda Industrial Belt, Chattogram',
            ]
        );

        $categories = [
            'Hardware' => Category::query()->firstOrCreate(['name' => 'Hardware'], ['description' => 'Industrial pipes, fasteners, and fittings']),
            'Packaging' => Category::query()->firstOrCreate(['name' => 'Packaging'], ['description' => 'Corrugated cartons and protective wrapping']),
            'Equipment' => Category::query()->firstOrCreate(['name' => 'Equipment'], ['description' => 'Material handling and storage racks']),
            'PPE' => Category::query()->firstOrCreate(['name' => 'PPE'], ['description' => 'Personal protective gear for warehouse staff']),
        ];

        $itemsData = [
            ['sku' => 'SKU-1001', 'name' => 'Industrial Steel Pipe 2"', 'category' => 'Hardware', 'unit' => 'lengths', 'description' => 'Schedule 40 galvanized carbon steel, 6m standard length.'],
            ['sku' => 'SKU-1002', 'name' => 'Cardboard Box (Large)', 'category' => 'Packaging', 'unit' => 'units', 'description' => 'Double-wall corrugated 60x40x40cm, ECT-44 strength rating.'],
            ['sku' => 'SKU-1003', 'name' => 'Heavy Duty Pallet Jack', 'category' => 'Equipment', 'unit' => 'units', 'description' => '2500kg hydraulic pallet truck with polyurethane wheels.'],
            ['sku' => 'SKU-1004', 'name' => 'Safety Gloves (L)', 'category' => 'PPE', 'unit' => 'pairs', 'description' => 'Nitrile-coated cut-resistant Level A3 safety gloves.'],
            ['sku' => 'SKU-1012', 'name' => 'Heavy Flange Coupler 2"', 'category' => 'Hardware', 'unit' => 'pcs', 'description' => 'ANSI Class 150 forged steel, anti-rust oil coating.'],
            ['sku' => 'SKU-1015', 'name' => 'Reinforced Steel Pallet Rack Beam', 'category' => 'Equipment', 'unit' => 'units', 'description' => '2.7m heavy duty orange beam for upright rack frames.'],
        ];

        $items = [];
        foreach ($itemsData as $itemRow) {
            $items[$itemRow['sku']] = Item::query()->firstOrCreate(
                ['sku' => $itemRow['sku']],
                [
                    'category_id' => $categories[$itemRow['category']]->id,
                    'name' => $itemRow['name'],
                    'description' => $itemRow['description'],
                    'unit' => $itemRow['unit'],
                    'barcode' => 'BC-'.$itemRow['sku'],
                ]
            );
        }

        foreach ([
            [$centralWarehouse->id, 'SKU-1001', 150, 20],
            [$centralWarehouse->id, 'SKU-1002', 8, 15],
            [$portWarehouse->id, 'SKU-1003', 0, 2],
            [$centralWarehouse->id, 'SKU-1004', 450, 50],
        ] as [$warehouseId, $sku, $qty, $threshold]) {
            Inventory::query()->firstOrCreate(
                ['warehouse_id' => $warehouseId, 'item_id' => $items[$sku]->id],
                ['quantity_on_hand' => $qty, 'reserved_quantity' => 0, 'reorder_threshold' => $threshold]
            );
        }

        $primaryCatalogSeed = [
            ['sku' => 'SKU-1001', 'unit_price' => 42.50, 'lead_time_days' => 5, 'available_quantity' => 600, 'is_active' => true],
            ['sku' => 'SKU-1002', 'unit_price' => 1.85, 'lead_time_days' => 2, 'available_quantity' => 5400, 'is_active' => true],
            ['sku' => 'SKU-1004', 'unit_price' => 4.20, 'lead_time_days' => 3, 'available_quantity' => 1200, 'is_active' => true],
            ['sku' => 'SKU-1015', 'unit_price' => 68.00, 'lead_time_days' => 12, 'available_quantity' => 0, 'is_active' => false],
        ];

        foreach ($primaryCatalogSeed as $row) {
            SupplierCatalog::query()->firstOrCreate(
                ['supplier_id' => $primarySupplier->id, 'item_id' => $items[$row['sku']]->id],
                [
                    'unit_price' => $row['unit_price'],
                    'lead_time_days' => $row['lead_time_days'],
                    'available_quantity' => $row['available_quantity'],
                    'is_active' => $row['is_active'],
                ]
            );
        }

        SupplierCatalog::query()->firstOrCreate(
            ['supplier_id' => $secondarySupplier->id, 'item_id' => $items['SKU-1012']->id],
            ['unit_price' => 8.75, 'lead_time_days' => 4, 'available_quantity' => 900, 'is_active' => true]
        );

        $po9921 = PurchaseOrder::query()->firstOrCreate(
            ['po_number' => 'PO-9921'],
            [
                'supplier_id' => $primarySupplier->id,
                'warehouse_id' => $centralWarehouse->id,
                'created_by' => $managerUser->id,
                'status' => PurchaseOrder::STATUS_ISSUED,
                'ordered_at' => now()->subDays(3),
                'expected_at' => now()->addDays(2),
                'notes' => 'Deliver palletized bundles to Dock 2. Include mill test certificate with packing slip.',
            ]
        );

        if ($po9921->items()->count() === 0) {
            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po9921->id,
                'item_id' => $items['SKU-1001']->id,
                'quantity' => 150,
                'unit_price' => 42.50,
                'specification' => 'Schedule 40 galvanized carbon steel, 6m standard length, threaded ends capped.',
            ]);
            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po9921->id,
                'item_id' => $items['SKU-1012']->id,
                'quantity' => 300,
                'unit_price' => 8.75,
                'specification' => 'ANSI Class 150 forged steel, anti-rust oil coating.',
            ]);
        }

        $po9925 = PurchaseOrder::query()->firstOrCreate(
            ['po_number' => 'PO-9925'],
            [
                'supplier_id' => $primarySupplier->id,
                'warehouse_id' => $portWarehouse->id,
                'created_by' => $managerUser->id,
                'status' => PurchaseOrder::STATUS_ACKNOWLEDGED,
                'ordered_at' => now()->subDays(4),
                'expected_at' => now()->addDay(),
                'notes' => 'Flat-pack cartons in moisture-resistant shrink wrap. Morning dock delivery preferred.',
            ]
        );

        if ($po9925->items()->count() === 0) {
            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po9925->id,
                'item_id' => $items['SKU-1002']->id,
                'quantity' => 1200,
                'unit_price' => 1.85,
                'specification' => 'Double-wall corrugated 60x40x40cm, ECT-44 strength rating, plain kraft finish.',
            ]);
        }

        $po9918 = PurchaseOrder::query()->firstOrCreate(
            ['po_number' => 'PO-9918'],
            [
                'supplier_id' => $primarySupplier->id,
                'warehouse_id' => $centralWarehouse->id,
                'created_by' => $managerUser->id,
                'status' => PurchaseOrder::STATUS_RECEIVED,
                'ordered_at' => now()->subDays(11),
                'expected_at' => now()->subDays(5),
                'notes' => 'Standard carton labeling with batch expiry and EN388 compliance mark.',
            ]
        );

        if ($po9918->items()->count() === 0) {
            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po9918->id,
                'item_id' => $items['SKU-1004']->id,
                'quantity' => 450,
                'unit_price' => 4.20,
                'specification' => 'Nitrile-coated cut-resistant Level A3, Size L, bundled in packs of 10 pairs.',
            ]);
        }

        $po9930 = PurchaseOrder::query()->firstOrCreate(
            ['po_number' => 'PO-9930'],
            [
                'supplier_id' => $secondarySupplier->id,
                'warehouse_id' => $centralWarehouse->id,
                'created_by' => $managerUser->id,
                'status' => PurchaseOrder::STATUS_ISSUED,
                'ordered_at' => now()->subDays(2),
                'expected_at' => now()->addDays(4),
                'notes' => 'Deliver heavy equipment consignment with certified load sheet.',
            ]
        );

        if ($po9930->items()->count() === 0) {
            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po9930->id,
                'item_id' => $items['SKU-1003']->id,
                'quantity' => 12,
                'unit_price' => 320.00,
                'specification' => 'Calibrated hydraulic lift unit, factory tested.',
            ]);
        }

        $trk1042 = Vehicle::query()->firstOrCreate(
            ['registration_number' => 'TRK-1042'],
            [
                'type' => 'Heavy Box Truck (10T)',
                'status' => Vehicle::STATUS_IN_TRANSIT,
                'capacity' => 10000,
                'last_service_at' => now()->subMonth()->toDateString(),
                'driver_name' => 'F. Hossain',
                'current_location' => 'Hub East → Central Warehouse Dock 1',
            ]
        );

        Vehicle::query()->firstOrCreate(
            ['registration_number' => 'VAN-2088'],
            [
                'type' => 'Cargo Van (2.5T)',
                'status' => Vehicle::STATUS_AVAILABLE,
                'capacity' => 2500,
                'last_service_at' => now()->subWeeks(2)->toDateString(),
                'driver_name' => 'Standby Pool',
                'current_location' => 'Ready at Central Warehouse Bay 4',
            ]
        );

        Vehicle::query()->firstOrCreate(
            ['registration_number' => 'TRK-1095'],
            [
                'type' => 'Refrigerated Truck (8T)',
                'status' => Vehicle::STATUS_AVAILABLE,
                'capacity' => 8000,
                'last_service_at' => now()->subDays(10)->toDateString(),
                'driver_name' => 'Standby Pool',
                'current_location' => 'Ready at Cold Storage Bay 2',
            ]
        );

        Vehicle::query()->firstOrCreate(
            ['registration_number' => 'FLT-3011'],
            [
                'type' => 'Flatbed Hauler (15T)',
                'status' => Vehicle::STATUS_MAINTENANCE,
                'capacity' => 15000,
                'last_service_at' => now()->subDays(3)->toDateString(),
                'driver_name' => 'Out of Service',
                'current_location' => 'Fleet Workshop — Brake Inspection',
            ]
        );

        $van2104 = Vehicle::query()->firstOrCreate(
            ['registration_number' => 'VAN-2104'],
            [
                'type' => 'Express Courier Van (1.8T)',
                'status' => Vehicle::STATUS_IN_TRANSIT,
                'capacity' => 1800,
                'last_service_at' => now()->subDays(25)->toDateString(),
                'driver_name' => 'R. Uddin',
                'current_location' => 'Port Gate → Central Warehouse Dock 2',
            ]
        );

        $trk88205 = Shipment::query()->firstOrCreate(
            ['tracking_number' => 'TRK-88205'],
            [
                'purchase_order_id' => $po9918->id,
                'vehicle_id' => $trk1042->id,
                'coordinator_id' => $logisticsUser->id,
                'carrier' => 'SwiftHaul Express',
                'status' => Shipment::STATUS_DELIVERED,
                'dispatched_at' => now()->subDays(7),
                'eta' => now()->subDays(5),
                'delivered_at' => now()->subDays(5)->subHours(3),
                'notes' => 'Signed off at Central Warehouse Dock 1; full quantity verified.',
            ]
        );

        Manifest::query()->firstOrCreate(
            ['shipment_id' => $trk88205->id],
            ['manifest_number' => 'MNF-9918', 'contents_summary' => '450 pairs Safety Gloves (L)']
        );

        if ($trk88205->logs()->count() === 0) {
            ShipmentLog::query()->create([
                'shipment_id' => $trk88205->id,
                'user_id' => $logisticsUser->id,
                'status' => Shipment::STATUS_DELIVERED,
                'message' => 'Signed off at Central Warehouse Dock 1; full quantity verified.',
                'recorded_at' => now()->subDays(5)->subHours(3),
            ]);
        }

        $trk88210 = Shipment::query()->firstOrCreate(
            ['tracking_number' => 'TRK-88210'],
            [
                'purchase_order_id' => $po9921->id,
                'vehicle_id' => $van2104->id,
                'coordinator_id' => $logisticsUser->id,
                'carrier' => 'HeavyLine Logistics',
                'status' => Shipment::STATUS_DELAYED,
                'dispatched_at' => now()->subHours(38),
                'eta' => now()->addHours(6),
                'delivered_at' => null,
                'notes' => 'Route congestion reported at regional weigh station.',
            ]
        );

        Manifest::query()->firstOrCreate(
            ['shipment_id' => $trk88210->id],
            ['manifest_number' => 'MNF-9921', 'contents_summary' => '150 lengths Steel Pipe + 300 Couplers']
        );

        if ($trk88210->logs()->count() === 0) {
            ShipmentLog::query()->create([
                'shipment_id' => $trk88210->id,
                'user_id' => $logisticsUser->id,
                'status' => Shipment::STATUS_DELAYED,
                'message' => 'Route congestion reported at regional weigh station.',
                'recorded_at' => now()->subHours(2),
            ]);
        }

        $trk88211 = Shipment::query()->firstOrCreate(
            ['tracking_number' => 'TRK-88211'],
            [
                'purchase_order_id' => $po9925->id,
                'vehicle_id' => $trk1042->id,
                'coordinator_id' => $logisticsUser->id,
                'carrier' => 'Fleet TRK-1042',
                'status' => Shipment::STATUS_IN_TRANSIT,
                'dispatched_at' => now()->subHours(15),
                'eta' => now()->addHours(12),
                'delivered_at' => null,
                'notes' => 'Cleared regional transit hub; approaching destination zone.',
            ]
        );

        Manifest::query()->firstOrCreate(
            ['shipment_id' => $trk88211->id],
            ['manifest_number' => 'MNF-9925', 'contents_summary' => '1200 units Cardboard Box (Large)']
        );

        if ($trk88211->logs()->count() === 0) {
            ShipmentLog::query()->create([
                'shipment_id' => $trk88211->id,
                'user_id' => $staffUser->id,
                'status' => Shipment::STATUS_IN_TRANSIT,
                'message' => 'Cleared regional transit hub; approaching destination zone.',
                'recorded_at' => now()->subHours(4),
            ]);
        }

        if ($logisticsUser->notifications()->where('type', ShipmentStatusNotification::class)->count() === 0) {
            Notification::send([$logisticsUser, $staffUser], new ShipmentStatusNotification([
                'batch_id' => (string) Str::uuid(),
                'sender_id' => $logisticsUser->id,
                'tracking_number' => 'TRK-88210',
                'po_number' => 'PO-9921',
                'vendor' => $primarySupplier->company_name,
                'warehouse' => $centralWarehouse->name,
                'type' => Shipment::STATUS_DELAYED,
                'audience' => 'Logistics Coordinator & Warehouse Staff',
                'title' => 'Shipment Delayed in Transit',
                'message' => 'Highway congestion near port checkpoint delayed arrival by 6 hours. Reschedule dock intake slot.',
                'eta' => now()->addHours(6)->format('Y-m-d h:i A'),
                'delay_duration' => '+6 hrs',
            ]));

            Notification::send([$logisticsUser, $staffUser], new ShipmentStatusNotification([
                'batch_id' => (string) Str::uuid(),
                'sender_id' => $logisticsUser->id,
                'tracking_number' => 'TRK-88211',
                'po_number' => 'PO-9925',
                'vendor' => $primarySupplier->company_name,
                'warehouse' => $portWarehouse->name,
                'type' => Shipment::STATUS_DISPATCHED,
                'audience' => 'Logistics Coordinator & Warehouse Staff',
                'title' => 'Vendor Dispatch Confirmed',
                'message' => 'Carrier departed vendor facility with 12 pallets of packaging materials. Prepare receiving bay.',
                'eta' => now()->addHours(12)->format('Y-m-d h:i A'),
                'delay_duration' => 'On Schedule',
            ]));
        }
        $this->seedSupplierDocuments($primarySupplier, $po9921, $supplierUser);
        $this->seedSchedulesAndWorkflows($centralWarehouse, $staffUser, $logisticsUser, $po9921, $po9925);
        $this->seedStockMovements($centralWarehouse, $portWarehouse, $items, $staffUser);
    }

    /**
     * Feature 11: sample invoice and compliance documents stored on the private disk.
     */
    private function seedSupplierDocuments(Supplier $supplier, PurchaseOrder $order, User $uploader): void
    {
        $samples = [
            [SupplierDocument::TYPE_INVOICE, 'INV-2026-0042.txt', $order->id, "Shipping invoice INV-2026-0042 for {$order->po_number}\nTotal: 9,000.00 USD\n"],
            [SupplierDocument::TYPE_COMPLIANCE, 'Mill-Test-Certificate.txt', null, "Mill test certificate for galvanized carbon steel pipe, Schedule 40.\n"],
        ];

        foreach ($samples as [$type, $name, $orderId, $body]) {
            $path = 'supplier-documents/'.$supplier->id.'/seed-'.Str::slug(pathinfo($name, PATHINFO_FILENAME)).'.txt';
            Storage::disk('local')->put($path, $body);

            SupplierDocument::query()->firstOrCreate(
                ['supplier_id' => $supplier->id, 'file_path' => $path],
                [
                    'purchase_order_id' => $orderId,
                    'uploaded_by' => $uploader->id,
                    'document_type' => $type,
                    'original_name' => $name,
                ]
            );
        }
    }

    /**
     * Features 13 and 14: workstations, this week's shifts, workflows, and fulfillment tasks.
     */
    private function seedSchedulesAndWorkflows(
        Warehouse $warehouse,
        User $staff,
        User $logistics,
        PurchaseOrder $po9921,
        PurchaseOrder $po9925
    ): void {
        $stations = [];
        foreach ([
            ['RCV-01', 'Receiving Dock 1'],
            ['PCK-01', 'Pick & Pack Line'],
            ['PKG-01', 'Packing Bay'],
            ['CNT-01', 'Cycle Count Desk'],
        ] as [$code, $name]) {
            $stations[$code] = Workstation::query()->firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'code' => $code],
                ['name' => $name]
            );
        }

        $today = Carbon::today();
        foreach ([
            [$staff, 0, '08:00', '16:00', 'RCV-01'],
            [$staff, 1, '08:00', '16:00', 'PCK-01'],
            [$staff, 2, '14:00', '22:00', 'PKG-01'],
            [$logistics, 0, '09:00', '17:00', null],
            [$logistics, 1, '09:00', '17:00', 'RCV-01'],
        ] as [$user, $offset, $start, $end, $stationCode]) {
            $date = $today->copy()->addDays($offset);

            Shift::query()->firstOrCreate(
                ['user_id' => $user->id, 'shift_date' => $date->toDateString()],
                [
                    'warehouse_id' => $warehouse->id,
                    'workstation_id' => $stationCode ? $stations[$stationCode]->id : null,
                    'starts_at' => Carbon::parse($date->toDateString().' '.$start),
                    'ends_at' => Carbon::parse($date->toDateString().' '.$end),
                ]
            );
        }

        $workflows = [];
        foreach ([
            ['Morning Receiving Check', Workflow::CADENCE_DAILY, 'Inspect inbound pallets and match them against purchase orders.'],
            ['Dock Safety Inspection', Workflow::CADENCE_DAILY, 'Check dock plates, lighting, and PPE availability.'],
            ['Weekly Cycle Count', Workflow::CADENCE_WEEKLY, 'Count one aisle per day and reconcile with system stock.'],
        ] as [$name, $cadence, $description]) {
            $workflows[$name] = Workflow::query()->firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'name' => $name],
                ['cadence' => $cadence, 'description' => $description]
            );
        }

        foreach ([
            ['Verify '.$po9921->po_number.' steel pipe receipt', 'Morning Receiving Check', $po9921->id, $staff->id, FulfillmentTask::STATUS_PENDING, now()->addDay()],
            ['Stage cartons for '.$po9925->po_number, 'Morning Receiving Check', $po9925->id, $staff->id, FulfillmentTask::STATUS_IN_PROGRESS, now()->addHours(12)],
            ['Reconcile Aisle 1 cycle count', 'Weekly Cycle Count', null, $staff->id, FulfillmentTask::STATUS_PENDING, now()->subDay()],
            ['Inspect Dock 2 safety plates', 'Dock Safety Inspection', null, null, FulfillmentTask::STATUS_PENDING, now()->addHours(5)],
            ['Receive PO-9918 safety gloves', 'Morning Receiving Check', null, $staff->id, FulfillmentTask::STATUS_COMPLETED, now()->subDays(5)],
        ] as [$title, $workflowName, $poId, $assigneeId, $status, $dueAt]) {
            FulfillmentTask::query()->firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'title' => $title],
                [
                    'workflow_id' => $workflows[$workflowName]->id,
                    'purchase_order_id' => $poId,
                    'assigned_to' => $assigneeId,
                    'status' => $status,
                    'due_at' => $dueAt,
                ]
            );
        }
    }

    /**
     * Feature 15: stock movements so the turnover report has data.
     * Quantities are signed: arrivals positive, issues and write-offs negative.
     *
     * @param  array<string, Item>  $items
     */
    private function seedStockMovements(Warehouse $central, Warehouse $port, array $items, User $actor): void
    {
        foreach ([
            ['SEED-TX-01', $central, 'SKU-1001', StockTransaction::TYPE_ARRIVAL, 50, 12, 'Supplier delivery'],
            ['SEED-TX-02', $central, 'SKU-1001', StockTransaction::TYPE_ISSUE, -40, 6, 'Outbound order picks'],
            ['SEED-TX-03', $central, 'SKU-1001', StockTransaction::TYPE_ISSUE, -20, 2, 'Outbound order picks'],
            ['SEED-TX-04', $central, 'SKU-1002', StockTransaction::TYPE_ARRIVAL, 20, 15, 'Supplier delivery'],
            ['SEED-TX-05', $central, 'SKU-1002', StockTransaction::TYPE_ISSUE, -35, 7, 'Outbound order picks'],
            ['SEED-TX-06', $central, 'SKU-1002', StockTransaction::TYPE_ISSUE, -15, 3, 'Outbound order picks'],
            ['SEED-TX-07', $central, 'SKU-1002', StockTransaction::TYPE_ADJUSTMENT, -2, 4, 'Damaged in handling'],
            ['SEED-TX-08', $central, 'SKU-1004', StockTransaction::TYPE_ARRIVAL, 100, 10, 'Supplier delivery'],
            ['SEED-TX-09', $central, 'SKU-1004', StockTransaction::TYPE_ISSUE, -30, 4, 'Outbound order picks'],
            ['SEED-TX-10', $port, 'SKU-1003', StockTransaction::TYPE_ISSUE, -2, 8, 'Outbound equipment loan'],
        ] as [$reference, $warehouse, $sku, $type, $quantity, $daysAgo, $reason]) {
            StockTransaction::query()->firstOrCreate(
                ['reference' => $reference],
                [
                    'warehouse_id' => $warehouse->id,
                    'item_id' => $items[$sku]->id,
                    'user_id' => $actor->id,
                    'type' => $type,
                    'quantity' => $quantity,
                    'reason' => $reason,
                    'occurred_at' => now()->subDays($daysAgo),
                ]
            );
        }
    }
}
