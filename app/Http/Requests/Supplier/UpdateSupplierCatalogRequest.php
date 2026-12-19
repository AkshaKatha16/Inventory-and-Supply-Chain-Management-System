<?php

namespace App\Http\Requests\Supplier;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->status === User::STATUS_ACTIVE
            && $user->role === UserRole::Supplier
            && $user->supplier !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'catalog_id' => ['required', 'integer', 'exists:supplier_catalogs,id'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'available_quantity' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
