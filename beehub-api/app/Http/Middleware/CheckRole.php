<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Usage : ->middleware('role:ADMIN') ou 'role:ADMIN,EMPLOYE'
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        // Verifier que le compte est actif a chaque requete authentifiee
        if (!$user || !$user->actif) {
            return response()->json(['message' => 'Compte désactivé ou non authentifié.'], 401);
        }

        $role = $user->role?->value;

        if (!$role || !in_array($role, $roles, true)) {
            return response()->json(['message' => 'Accès interdit pour ce rôle'], 403);
        }

        return $next($request);
    }
}
