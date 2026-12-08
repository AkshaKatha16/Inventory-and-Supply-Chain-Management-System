<?php

namespace App\Http\Requests\Manager;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

abstract class ManagerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->status === User::STATUS_ACTIVE
            && $user->role === UserRole::WarehouseManager;
    }
}
