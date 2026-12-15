<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): Response  $next
     * @param  string  ...$roles  Role values, for example warehouse_staff
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $role = $user?->role;
        $value = $role instanceof UserRole ? $role->value : (string) $role;

        if ($user === null || $user->status !== User::STATUS_ACTIVE || ! in_array($value, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
