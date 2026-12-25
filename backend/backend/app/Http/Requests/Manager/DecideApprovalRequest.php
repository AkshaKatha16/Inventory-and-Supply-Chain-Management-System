<?php

namespace App\Http\Requests\Manager;

use App\Services\ApprovalService;
use Illuminate\Validation\Rule;

class DecideApprovalRequest extends ManagerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([ApprovalService::DECISION_APPROVE, ApprovalService::DECISION_REJECT])],
        ];
    }
}
