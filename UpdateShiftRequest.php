<?php

namespace App\Http\Requests\Manager;

class UpdateShiftRequest extends ManagerRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'workstation_id' => ['nullable', 'integer', 'exists:workstations,id'],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
        ];
    }
}
