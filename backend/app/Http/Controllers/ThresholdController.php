<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inventory;

class ThresholdController extends Controller
{
    /**
     * Display a listing of stock items breaching thresholds.
     */
    public function index(Request $request)
    {
        // Fetch items where quantity_on_hand is low (e.g., 10 or fewer units)
        $lowStockItems = Inventory::with(['item', 'warehouse'])
            ->where('quantity_on_hand', '<=', 10)
            ->paginate(15);

        return view('stock.thresholds', compact('lowStockItems'));
    }

    /**
     * Update the low stock threshold for a specific inventory record.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'low_stock_threshold' => 'required|integer|min:0',
        ]);

        $inventory = Inventory::findOrFail($id);
        $inventory->save();

        return redirect()->back()->with('success', 'Stock threshold updated successfully.');
    }
}