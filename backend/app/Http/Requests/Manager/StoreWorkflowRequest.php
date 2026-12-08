<?php

namespace App\Http\Requests\Manager;

use App\Models\Workflow;
use Illuminate\Validation\Rule;

class StoreWorkflowRequest extends ManagerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cadence' => ['required', Rule::in([Workflow::CADENCE_DAILY, Workflow::CADENCE_WEEKLY])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
