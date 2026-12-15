<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

abstract class SupplierController extends Controller
{
    /**
     * Resolve the supplier profile bound to the authenticated supplier user.
     */
    protected function authenticatedSupplier(Request $request): Supplier
    {
        $supplier = $request->user()?->supplier;

        abort_if($supplier === null, 403, 'Supplier profile not found for this account.');

        return $supplier;
    }
}
