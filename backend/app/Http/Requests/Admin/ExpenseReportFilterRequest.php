<?php

namespace App\Http\Requests\Admin;

class ExpenseReportFilterRequest extends AdminRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'category' => ['nullable', 'string', 'max:50'],
        ];
    }
}
