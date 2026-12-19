<?php

namespace App\Http\Requests\Logistics;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([
                    Vehicle::STATUS_AVAILABLE,
                    Vehicle::STATUS_IN_TRANSIT,
                    Vehicle::STATUS_MAINTENANCE,
                ]),
            ],
            'current_location' => ['nullable', 'string', 'max:255'],
            'driver_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
