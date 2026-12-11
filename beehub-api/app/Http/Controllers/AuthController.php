<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // POST /api/auth/login  (UC01 / US01)
    public function login(Request $request)
    {
        $validator = Validator::make($request->only(['email', 'password']), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->invalidCredentials();
        }

        $data = $validator->validated();
        $user = User::where('email', $data['email'])->first();

        // Même message si email inconnu, mot de passe faux ou compte désactivé (CA2)
        if (!$user || !$user->actif || !Hash::check($data['password'], $user->password)) {
            return $this->invalidCredentials();
        }

        return response()->json([
            'jeton' => $user->createToken('beehub')->plainTextToken,
            'role' => $user->role->value,
            'utilisateur' => $user->only(['id', 'nom', 'prenom', 'email']),
        ]);
    }

    private function invalidCredentials()
    {
        return response()->json(['message' => 'Identifiants invalides'], 401);
    }

    // POST /api/auth/logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Déconnecté']);
    }

    // GET /api/auth/me  (le front l'appelle au chargement pour restaurer la session)
    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'id' => $user->id,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'email' => $user->email,
            'role' => $user->role->value,
        ]);
    }
}
