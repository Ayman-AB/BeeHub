<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduitAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_a_product_and_it_appears_in_stocks_and_catalogue(): void
    {
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/produits', [
                'nom' => 'Miel de lavande',
                'description' => 'Récolte d’été des plateaux.',
                'unite' => 'Pot 500 g',
                'prix_unitaire' => 145.50,
                'stock' => 25,
            ])
            ->assertCreated()
            ->assertJsonPath('nom', 'Miel de lavande')
            ->assertJsonPath('prix_unitaire', 145.5)
            ->assertJsonPath('stock', 25);

        $this->assertStringStartsWith('PRD-', $response->json('reference'));

        $this->getJson('/api/catalogue')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nom', 'Miel de lavande');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/stocks')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_product_creation_validates_required_fields_and_duplicate_reference(): void
    {
        Produit::create([
            'reference' => 'PRD-100',
            'nom' => 'Existant',
            'unite' => 'Pot 500 g',
            'prix_unitaire' => 90,
            'stock' => 5,
            'actif' => true,
        ]);

        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');
        $this->actingAs($admin, 'sanctum');

        $this->postJson('/api/produits', [
            'reference' => 'PRD-100',
            'nom' => '',
            'unite' => '',
            'prix_unitaire' => 0,
            'stock' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reference', 'nom', 'unite', 'prix_unitaire', 'stock']);
    }

    public function test_admin_can_delete_product_even_when_already_ordered_and_it_is_hidden_everywhere(): void
    {
        $produit = Produit::create([
            'reference' => 'PRD-200',
            'nom' => 'Miel à supprimer',
            'unite' => 'Pot 250 g',
            'prix_unitaire' => 70.00,
            'stock' => 10,
            'actif' => true,
        ]);

        $employee = $this->createUser(Role::EMPLOYE, 'employe@example.test');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Client Historique',
                'client_telephone' => '0600000001',
                'client_adresse' => 'Adresse 1',
                'lignes' => [['produit_id' => $produit->id, 'quantite' => 2]],
            ])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/produits/{$produit->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('produits', ['id' => $produit->id]);

        $this->getJson('/api/catalogue')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/stocks')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Nouveau Client',
                'client_telephone' => '0600000002',
                'client_adresse' => 'Adresse 2',
                'lignes' => [['produit_id' => $produit->id, 'quantite' => 1]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lignes.0.produit_id']);
    }

    public function test_employee_and_supplier_cannot_add_or_delete_products(): void
    {
        $produit = Produit::create([
            'reference' => 'PRD-300',
            'nom' => 'Miel protégé',
            'unite' => 'Pot 500 g',
            'prix_unitaire' => 100,
            'stock' => 10,
            'actif' => true,
        ]);

        foreach ([Role::EMPLOYE, Role::FOURNISSEUR] as $role) {
            $user = $this->createUser($role, strtolower($role->value).'@example.test');

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/produits', [
                    'nom' => 'Test',
                    'unite' => 'Pot',
                    'prix_unitaire' => 50,
                    'stock' => 5,
                ])
                ->assertForbidden();

            $this->actingAs($user, 'sanctum')
                ->deleteJson("/api/produits/{$produit->id}")
                ->assertForbidden();
        }
    }

    private function createUser(Role $role, string $email): User
    {
        return User::create([
            'nom' => 'Test',
            'prenom' => $role->value,
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
            'actif' => true,
        ]);
    }
}
