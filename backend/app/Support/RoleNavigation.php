<?php

namespace App\Support;

use App\Enums\UserRole;

class RoleNavigation
{
    /**
     * Sidebar and dashboard sections for one role.
     * These are templates for later sprints. They do not implement the features.
     *
     * @return array{heading: string, summary: string, sections: array<int, array{id: string, label: string, text: string}>}
     */
    public static function for(UserRole $role): array
    {
        return match ($role) {
            UserRole::WarehouseStaff => [
                'heading' => 'Warehouse Staff',
                'summary' => 'Monitor stock, record arrivals, and prepare barcode labels.',
                'sections' => [
                    ['id' => 'stock', 'label' => 'Stock levels', 'text' => 'Real-time quantities across warehouses (F1).', 'route' => 'stock.index'],
                    ['id' => 'movements', 'label' => 'Arrivals and adjustments', 'text' => 'Record inbound stock, corrections, and categories (F2).', 'route' => 'inventory.operations'],
                    ['id' => 'thresholds', 'label' => 'Thresholds and alerts', 'text' => 'Reorder points and low-stock alerts (F3).', 'route' => 'inventory.thresholds'],
                    ['id' => 'barcodes', 'label' => 'Barcode labels', 'text' => 'Generate labels and review scan logs (F4).', 'route' => 'inventory.barcode'],
                    ['id' => 'notifications', 'label' => 'Dispatch notices', 'text' => 'Inbound shipment dispatch and delay alerts (F6).', 'route' => 'logistics.notifications'],
                ],
            ],
            UserRole::LogisticsCoordinator => [
                'heading' => 'Logistics Coordinator',
                'summary' => 'Move purchase orders from the warehouse to delivery.',
                'sections' => [
                    ['id' => 'manifests', 'label' => 'Manifests', 'text' => 'Shipping manifests and tracking numbers linked to purchase orders (F5).', 'route' => 'logistics.shipments'],
                    ['id' => 'notifications', 'label' => 'Dispatch notices', 'text' => 'Dispatch and delay notifications (F6).', 'route' => 'logistics.notifications'],
                    ['id' => 'logs', 'label' => 'Shipment logs', 'text' => 'Status history for performance review (F7).', 'route' => 'logistics.logs'],
                    ['id' => 'vehicles', 'label' => 'Vehicles', 'text' => 'Vehicle and transport equipment status (F8).', 'route' => 'logistics.vehicles'],
                ],
            ],
            UserRole::Supplier => [
                'heading' => 'Supplier',
                'summary' => 'Your catalog, purchase orders, and documents. Other suppliers stay hidden.',
                'sections' => [
                    ['id' => 'orders', 'label' => 'Purchase orders', 'text' => 'Active orders and line specifications (F9).', 'route' => 'supplier.orders'],
                    ['id' => 'catalog', 'label' => 'Catalog', 'text' => 'Pricing, lead times, and availability (F10).', 'route' => 'supplier.catalog'],
                    ['id' => 'documents', 'label' => 'Documents', 'text' => 'Shipping invoices and compliance files (F11).', 'route' => 'supplier.documents'],
                    ['id' => 'access', 'label' => 'Your data', 'text' => 'Restricted access to your own supplier records (F12).', 'route' => 'supplier.profile'],
                ],
            ],
            UserRole::WarehouseManager => [
                'heading' => 'Warehouse Manager',
                'summary' => 'Schedules, daily work, reports, and approvals.',
                'sections' => [
                    ['id' => 'schedules', 'label' => 'Schedules', 'text' => 'Shift schedules and workstation assignments (F13).', 'route' => 'manager.schedules'],
                    ['id' => 'workflows', 'label' => 'Workflows', 'text' => 'Daily and weekly workflows and pending fulfillment (F14).', 'route' => 'manager.workflows'],
                    ['id' => 'reports', 'label' => 'Reports', 'text' => 'Inventory turnover and supplier performance (F15).', 'route' => 'manager.reports'],
                    ['id' => 'approvals', 'label' => 'Approvals', 'text' => 'Purchase requisitions and write-offs (F16).'],
                ],
            ],
            UserRole::Administrator => [
                'heading' => 'Administrator',
                'summary' => 'Accounts, activity, expenses, and system-wide notices.',
                'sections' => [
                    ['id' => 'accounts', 'label' => 'Accounts', 'text' => 'Staff, supplier, and management accounts (F17).'],
                    ['id' => 'activity', 'label' => 'Activity', 'text' => 'Attendance, task completion, and activity logs (F18).'],
                    ['id' => 'expenses', 'label' => 'Expenses', 'text' => 'Itemized financial expense reports (F19).'],
                    ['id' => 'broadcasts', 'label' => 'Broadcasts', 'text' => 'System-wide and emergency notifications (F20).'],
                ],
            ],
        };
    }
}
