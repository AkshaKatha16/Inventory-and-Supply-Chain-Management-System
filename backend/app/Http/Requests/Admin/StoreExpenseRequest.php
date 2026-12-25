<?php

namespace App\Http\Requests\Admin;

use App\Models\Expense;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends AdminRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'description' => ['nullable', 'string', 'max:500'],
            'incurred_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
