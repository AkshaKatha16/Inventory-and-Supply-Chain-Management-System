<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\Broadcast;
use Illuminate\Validation\Rule;

class StoreBroadcastRequest extends AdminRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $audiences = array_merge([Broadcast::AUDIENCE_ALL], array_map(fn (UserRole $r) => $r->value, UserRole::cases()));

        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'severity' => ['required', Rule::in(Broadcast::SEVERITIES)],
            'audience' => ['required', Rule::in($audiences)],
        ];
    }
}
