<?php

namespace App\Http\Requests\Manager;

use App\Models\FulfillmentTask;
use Illuminate\Validation\Rule;

class UpdateFulfillmentTaskRequest extends ManagerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                FulfillmentTask::STATUS_PENDING,
                FulfillmentTask::STATUS_IN_PROGRESS,
                FulfillmentTask::STATUS_COMPLETED,
                FulfillmentTask::STATUS_CANCELLED,
            ])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
