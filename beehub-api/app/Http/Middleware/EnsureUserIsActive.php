<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Rejecte les requetes dont le compte utilisateur est desactive,
 * meme si le jeton Sanctum est encore valide.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && !$request->user()->actif) {
            // Revoquer tous les jetons du compte desactive
            $request->user()->tokens()->delete();

            return response()->json(['message' => 'Compte désactivé.'], 401);
        }

        return $next($request);
    }
}
