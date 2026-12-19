<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    /**
     * Display the barcode generator and scan logs interface.
     */
    public function index()
    {
        // Mock data for recent barcode scan logs
        $scanLogs = [
            [
                'scan_id' => 'SCN-901',
                'sku' => 'SKU-1001',
                'item_name' => 'Industrial Steel Pipe 2"',
                'scanned_by' => 'Rahim Ahmed (Staff)',
                'action' => 'Stock Check / Outbound',
                'timestamp' => '2026-11-06 11:10 AM',
            ],
            [
                'scan_id' => 'SCN-902',
                'sku' => 'SKU-1004',
                'item_name' => 'Safety Gloves (L)',
                'scanned_by' => 'Karim Hossain (Staff)',
                'action' => 'Arrival Intake',
                'timestamp' => '2026-11-06 10:45 AM',
            ],
            [
                'scan_id' => 'SCN-903',
                'sku' => 'SKU-1002',
                'item_name' => 'Cardboard Box (Large)',
                'scanned_by' => 'Tanvir Islam (Manager)',
                'action' => 'Audit Inspection',
                'timestamp' => '2026-11-06 09:15 AM',
            ],
        ];

        return view('inventory.barcode', compact('scanLogs'));
    }

    /**
     * Handle barcode tag print generation action.
     */
    public function printTag(Request $request)
    {
        // Add printing/generation logic here later
        return back()->with('success', 'Barcode tag sent to printer successfully.');
    }
}