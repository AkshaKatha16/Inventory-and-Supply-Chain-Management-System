<?php

namespace App\Http\Requests\Logistics;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->status === User::STATUS_ACTIVE
            && in_array($user->role, [
                UserRole::LogisticsCoordinator,
                UserRole::Administrator,
            ], true);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tracking_number' => ['required', 'string', 'max:100'],
            'po_number' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::in(['dispatched', 'delayed'])],
            'audience' => [
                'required',
                'string',
                Rule::in([
                    'Logistics Coordinator & Warehouse Staff',
                    'Warehouse Staff',
                    'Logistics Coordinator',
                ]),
            ],
            'eta' => ['required', 'date'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }
}
