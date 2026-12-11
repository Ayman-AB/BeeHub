<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_login_returns_the_role_and_never_exposes_the_password(): void
    {
        $user = $this->createUser(Role::ADMIN);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('role', Role::ADMIN->value);

        $this->assertSame('bcrypt', Hash::info($user->fresh()->password)['algoName']);
        $this->assertArrayNotHasKey('password', $response->json('utilisateur'));

        $meResponse = $this->withHeader('Authorization', 'Bearer '.$response->json('jeton'))
            ->getJson('/api/auth/me')
            ->assertOk();

        $this->assertArrayNotHasKey('password', $meResponse->json());
    }

    public function test_invalid_login_inputs_return_the_same_generic_401_message(): void
    {
        $user = $this->createUser(Role::ADMIN);
        $attempts = [
            ['email' => 'unknown@example.test', 'password' => 'incorrect-password'],
            ['email' => $user->email, 'password' => 'incorrect-password'],
            ['email' => 'not-an-email', 'password' => 'incorrect-password'],
            ['email' => $user->email],
            [],
        ];

        foreach ($attempts as $credentials) {
            $this->postJson('/api/auth/login', $credentials)
                ->assertUnauthorized()
                ->assertExactJson(['message' => 'Identifiants invalides']);
        }
    }

    public function test_api_protected_routes_require_login_and_reject_roles_without_access(): void
    {
        $this->getJson('/api/employes')->assertUnauthorized();

        $supplier = $this->createUser(Role::FOURNISSEUR);
        $this->actingAs($supplier, 'sanctum')
            ->getJson('/api/employes')
            ->assertForbidden()
            ->assertJsonPath('message', 'Accès interdit pour ce rôle');
    }

    private function createUser(Role $role): User
    {
        return User::create([
            'nom' => 'Test',
            'prenom' => $role->value,
            'email' => strtolower($role->value).'@example.test',
            'password' => 'correct-password',
            'role' => $role,
            'actif' => true,
        ]);
    }
}
