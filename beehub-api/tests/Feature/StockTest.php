<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_and_update_product_stock_and_supplier_sees_new_quantity(): void
    {
        $produit = Produit::create([
            'reference'    => 'PRD-001',
            'nom'          => 'Miel de thym',
            'unite'        => 'Pot 500 g',
            'prix_unitaire' => 180.00,
            'stock'        => 10,
            'actif'        => true,
        ]);

        $admin    = $this->createUser(Role::ADMIN, 'admin@example.test');
        $supplier = $this->createUser(Role::FOURNISSEUR, 'supplier@example.test');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/stocks')
            ->assertOk()
            ->assertJsonPath('data.0.nom', 'Miel de thym')
            ->assertJsonPath('data.0.stock', 10);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/stocks/{$produit->id}", ['stock' => 42])
            ->assertOk()
            ->assertJsonPath('stock', 42)
            ->assertJsonPath('disponible', true);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/stocks/{$produit->id}", ['stock' => 0])
            ->assertOk()
            ->assertJsonPath('stock', 0)
            ->assertJsonPath('disponible', false);

        $this->actingAs($supplier, 'sanctum')
            ->getJson('/api/stocks')
            ->assertOk()
            ->assertJsonPath('data.0.stock', 0)
            ->assertJsonPath('data.0.disponible', false);
    }

    /**
     * Renomme depuis test_invalid_stock_quantities_are_rejected_with_400_and_explicit_message.
     * Correction A4 : le code de retour est desormais 422 (et non 400).
     */
    public function test_invalid_stock_quantities_are_rejected_with_422_and_explicit_message(): void
    {
        $produit = Produit::create([
            'reference'    => 'PRD-002',
            'nom'          => 'Miel d\'oranger',
            'unite'        => 'Pot 500 g',
            'prix_unitaire' => 95.00,
            'stock'        => 5,
            'actif'        => true,
        ]);

        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');
        $this->actingAs($admin, 'sanctum');

        foreach ([-1, '-5', 'abc', 12.5, '12.5', true, '', null] as $invalid) {
            $response = $this->patchJson("/api/stocks/{$produit->id}", ['stock' => $invalid])
                ->assertStatus(422);

            $this->assertNotEmpty($response->json('message'));
            $this->assertSame(5, $produit->fresh()->stock);
        }
    }

    public function test_supplier_cannot_update_stock_and_employee_cannot_access_stock_routes(): void
    {
        $produit = Produit::create([
            'reference'    => 'PRD-003',
            'nom'          => 'Pollen',
            'unite'        => 'Pot 250 g',
            'prix_unitaire' => 85.00,
            'stock'        => 12,
            'actif'        => true,
        ]);

        $supplier = $this->createUser(Role::FOURNISSEUR, 'supplier@example.test');
        $employee = $this->createUser(Role::EMPLOYE, 'employee@example.test');

        $this->getJson('/api/stocks')->assertUnauthorized();

        $this->actingAs($supplier, 'sanctum')
            ->patchJson("/api/stocks/{$produit->id}", ['stock' => 20])
            ->assertForbidden();

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/stocks')
            ->assertForbidden();
    }

    private function createUser(Role $role, string $email): User
    {
        return User::create([
            'nom'      => 'Test',
            'prenom'   => $role->value,
            'email'    => $email,
            'password' => 'password123',
            'role'     => $role,
            'actif'    => true,
        ]);
    }
}
