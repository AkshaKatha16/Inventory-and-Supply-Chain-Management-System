<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InventoryOperationController extends Controller
{
    /**
     * Display the stock arrival, adjustment, and sorting interface.
     */
    public function index()
    {
        // Mock data for recent warehouse arrivals and adjustments (frontend design state)
        $recentOperations = [
            [
                'id' => 501,
                'type' => 'Stock Arrival',
                'sku' => 'SKU-1001',
                'item_name' => 'Industrial Steel Pipe 2"',
                'quantity_changed' => '+50',
                'location' => 'Warehouse A - Aisle 3',
                'timestamp' => '2026-11-06 09:30 AM',
                'status' => 'Completed',
            ],
            [
                'id' => 502,
                'type' => 'Stock Adjustment',
                'sku' => 'SKU-1002',
                'item_name' => 'Cardboard Box (Large)',
                'quantity_changed' => '-2 (Damaged)',
                'location' => 'Warehouse A - Aisle 1',
                'timestamp' => '2026-11-06 10:15 AM',
                'status' => 'Logged',
            ],
        ];

        return view('inventory.operations', compact('recentOperations'));
    }

    /**
     * Handle incoming stock arrival form submission.
     */
    public function storeArrival(Request $request)
    {
        // Add backend validation & logic here later
        return redirect()->route('inventory.operations')->with('success', 'Stock arrival recorded successfully.');
    }

    /**
     * Handle stock adjustment form submission.
     */
    public function storeAdjustment(Request $request)
    {
        // Add backend validation & logic here later
        return redirect()->route('inventory.operations')->with('success', 'Stock adjustment recorded successfully.');
    }
}