<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    /**
     * Display shipments, delivery statuses, and manifests.
     */
    public function index()
    {
        // Mock data for shipments and vendor dispatch schedules
        $shipments = [
            [
                'tracking_no' => 'TRK-88210',
                'po_ref' => 'PO-9921',
                'vendor' => 'Global Steel Suppliers',
                'manifest_file' => 'manifest_9921.pdf',
                'status' => 'In Transit',
                'eta' => '2026-11-08',
            ],
            [
                'tracking_no' => 'TRK-88211',
                'po_ref' => 'PO-9925',
                'vendor' => 'Apex Packaging Ltd.',
                'manifest_file' => 'manifest_9925.pdf',
                'status' => 'Dispatched',
                'eta' => '2026-11-10',
            ],
            [
                'tracking_no' => 'TRK-88205',
                'po_ref' => 'PO-9918',
                'vendor' => 'SafetyFirst Gear Co.',
                'manifest_file' => 'manifest_9918.pdf',
                'status' => 'Delivered',
                'eta' => '2026-11-05',
            ],
        ];

        return view('logistics.shipments', compact('shipments'));
    }

    /**
     * Handle shipping manifest document and tracking upload.
     */
    public function storeManifest(Request $request)
    {
        // Add file validation & storage logic here later
        return back()->with('success', 'Shipping manifest and tracking data uploaded and linked successfully.');
    }
}