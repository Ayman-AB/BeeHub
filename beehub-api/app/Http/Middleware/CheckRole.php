<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Usage : ->middleware('role:ADMIN') ou 'role:ADMIN,EMPLOYE'
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $role = $request->user()?->role?->value;

        if (!$role || !in_array($role, $roles, true)) {
            return response()->json(['message' => 'Accès interdit pour ce rôle'], 403);
        }
        return $next($request);
    }
}
