<?php

namespace App\Enums;

enum UserRole: string
{
    case WarehouseStaff = 'warehouse_staff';
    case LogisticsCoordinator = 'logistics_coordinator';
    case Supplier = 'supplier';
    case WarehouseManager = 'warehouse_manager';
    case Administrator = 'administrator';

    public function label(): string
    {
        return match ($this) {
            self::WarehouseStaff => 'Warehouse Staff',
            self::LogisticsCoordinator => 'Logistics Coordinator',
            self::Supplier => 'Supplier',
            self::WarehouseManager => 'Warehouse Manager',
            self::Administrator => 'Administrator',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::WarehouseStaff => 'dashboard.staff',
            self::LogisticsCoordinator => 'dashboard.logistics',
            self::Supplier => 'dashboard.supplier',
            self::WarehouseManager => 'dashboard.manager',
            self::Administrator => 'dashboard.admin',
        };
    }
}
