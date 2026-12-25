<?php

namespace App\Http\Requests\Admin;

use App\Models\Attendance;
use Illuminate\Validation\Rule;

class RecordAttendanceRequest extends AdminRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in([Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_ABSENT])],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
        ];
    }
}
