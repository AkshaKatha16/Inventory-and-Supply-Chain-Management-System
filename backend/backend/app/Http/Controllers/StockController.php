<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
// Replace with your actual Item/Stock/Location model imports when ready
// use App\Models\Item; 

class StockController extends Controller
{
    /**
     * Display stock quantities and item availability across locations.
     */
    public function index(Request $request)
    {
        // Mock data for frontend design (Bypass database while XAMPP is offline)
        $stocks = [
            [
                'sku' => 'SKU-1001',
                'name' => 'Industrial Steel Pipe 2"',
                'category' => 'Hardware',
                'location' => 'Warehouse A - Aisle 3',
                'quantity' => 150,
                'min_threshold' => 20,
                'status' => 'In Stock',
            ],
            [
                'sku' => 'SKU-1002',
                'name' => 'Cardboard Box (Large)',
                'category' => 'Packaging',
                'location' => 'Warehouse A - Aisle 1',
                'quantity' => 8,
                'min_threshold' => 15,
                'status' => 'Low Stock',
            ],
            [
                'sku' => 'SKU-1003',
                'name' => 'Heavy Duty Pallet Jack',
                'category' => 'Equipment',
                'location' => 'Warehouse B - Zone C',
                'quantity' => 0,
                'min_threshold' => 2,
                'status' => 'Out of Stock',
            ],
            [
                'sku' => 'SKU-1004',
                'name' => 'Safety Gloves (L)',
                'category' => 'PPE',
                'location' => 'Warehouse A - Shelf 5B',
                'quantity' => 450,
                'min_threshold' => 50,
                'status' => 'In Stock',
            ],
        ];

        return view('stock.index', compact('stocks'));
    }
}