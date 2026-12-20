<?php

namespace App\Http\Requests\Admin;

use App\Services\AccountManagementService;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends AdminRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(AccountManagementService::manageableRoleValues())],
            'password' => ['nullable', 'string', 'min:8'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id', 'required_if:role,warehouse_staff,logistics_coordinator,warehouse_manager'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
