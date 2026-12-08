<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class ManagerController extends Controller
{
    /**
     * Warehouse the authenticated manager is responsible for.
     *
     * A manager without an assigned warehouse is refused, so a missing assignment can never
     * widen access to every warehouse.
     */
    protected function managerWarehouseId(Request $request): int
    {
        $warehouseId = $request->user()?->warehouse_id;

        abort_if($warehouseId === null, 403, 'Your account is not assigned to a warehouse.');

        return (int) $warehouseId;
    }
}
