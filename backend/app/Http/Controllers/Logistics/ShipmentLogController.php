<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Services\ShipmentLogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentLogController extends Controller
{
    public function __construct(
        private readonly ShipmentLogService $shipmentLogService
    ) {}

    /**
     * Display formatted shipment logs and delivery performance metrics.
     */
    public function index(Request $request): View
    {
        $shipmentLogs = $this->shipmentLogService->getPerformanceLogs(
            $request->only(['search', 'scope', 'status'])
        );

        return view('logistics.logs', compact('shipmentLogs'));
    }
}
