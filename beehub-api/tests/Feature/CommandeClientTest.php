<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCommandeClient;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandeClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_employee_can_list_active_products(): void
    {
        $miel = $this->createProduit('PRD-001', 'Miel d’oranger', 95.00, true);
        $this->createProduit('PRD-002', 'Produit archivé', 50.00, false);

        $employee = $this->createUser(Role::EMPLOYE, 'employe@example.test');

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/produits')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $miel->id)
            ->assertJsonPath('data.0.nom', 'Miel d’oranger');
    }

    public function test_employee_can_create_client_order_with_calculated_totals(): void
    {
        $p1 = $this->createProduit('PRD-001', 'Miel de thym', 180.00, true);
        $p2 = $this->createProduit('PRD-002', 'Pollen séché', 85.50, true);
        $employee = $this->createUser(Role::EMPLOYE, 'employe@example.test');

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Nadia Benali',
                'client_telephone' => '0612345678',
                'client_email' => 'nadia@example.test',
                'client_adresse' => '14 Avenue Mohammed V',
                'client_ville' => 'Rabat',
                'notes' => 'Livrer avant 17h',
                'lignes' => [
                    ['produit_id' => $p1->id, 'quantite' => 2],
                    ['produit_id' => $p2->id, 'quantite' => 3],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('client_nom', 'Nadia Benali')
            ->assertJsonPath('statut', StatutCommandeClient::EN_ATTENTE->value)
            ->assertJsonPath('total', 616.5)
            ->assertJsonCount(2, 'lignes')
            ->assertJsonPath('lignes.0.sous_total', 360)
            ->assertJsonPath('lignes.1.sous_total', 256.5);

        $this->assertStringStartsWith('CMD-', $response->json('reference'));
        $this->assertDatabaseHas('commandes_client', [
            'id' => $response->json('id'),
            'client_nom' => 'Nadia Benali',
            'user_id' => $employee->id,
        ]);
    }

    public function test_missing_client_details_or_empty_products_return_french_422_errors(): void
    {
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => '',
                'client_telephone' => '',
                'client_adresse' => '',
                'lignes' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.client_nom.0', 'Le nom du client est obligatoire.')
            ->assertJsonPath('errors.client_telephone.0', 'Le téléphone du client est obligatoire.')
            ->assertJsonPath('errors.client_adresse.0', 'L’adresse de livraison est obligatoire.')
            ->assertJsonPath('errors.lignes.0', 'Veuillez sélectionner au moins un produit.');
    }

    public function test_inactive_or_duplicate_products_are_rejected(): void
    {
        $active = $this->createProduit('PRD-001', 'Miel actif', 100.00, true);
        $inactive = $this->createProduit('PRD-002', 'Miel inactif', 100.00, false);
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Client Test',
                'client_telephone' => '0600000001',
                'client_adresse' => 'Rue 1',
                'lignes' => [
                    ['produit_id' => $inactive->id, 'quantite' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lignes.0.produit_id']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Client Test',
                'client_telephone' => '0600000001',
                'client_adresse' => 'Rue 1',
                'lignes' => [
                    ['produit_id' => $active->id, 'quantite' => 1],
                    ['produit_id' => $active->id, 'quantite' => 2],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lignes.0.produit_id', 'lignes.1.produit_id']);
    }

    public function test_admin_and_employee_can_list_filter_view_and_update_order_status(): void
    {
        $produit = $this->createProduit('PRD-001', 'Miel de jujubier', 240.00, true);
        $employee = $this->createUser(Role::EMPLOYE, 'employe@example.test');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $created = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Karim Tazi',
                'client_telephone' => '0699887766',
                'client_adresse' => 'Quartier Gueliz',
                'client_ville' => 'Marrakech',
                'lignes' => [['produit_id' => $produit->id, 'quantite' => 2]],
            ])
            ->assertCreated();

        $orderId = $created->json('id');

        $produit->update(['prix_unitaire' => 999.00]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/commandes-client?search=Karim')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.client_nom', 'Karim Tazi')
            ->assertJsonPath('data.0.client_telephone', '0699887766')
            ->assertJsonPath('data.0.client_adresse', 'Quartier Gueliz')
            ->assertJsonPath('data.0.total', 480)
            ->assertJsonPath('data.0.statut', StatutCommandeClient::EN_ATTENTE->value);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/commandes-client/{$orderId}")
            ->assertOk()
            ->assertJsonPath('reference', $created->json('reference'))
            ->assertJsonPath('lignes.0.quantite', 2)
            ->assertJsonPath('lignes.0.prix_unitaire', 240);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/commandes-client/{$orderId}/statut", [
                'statut' => StatutCommandeClient::CONFIRMEE->value,
            ])
            ->assertOk()
            ->assertJsonPath('statut', StatutCommandeClient::CONFIRMEE->value);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/commandes-client?statut=CONFIRMEE')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.counts.CONFIRMEE', 1)
            ->assertJsonPath('meta.counts.EN_ATTENTE', 0);

        $this->actingAs($employee, 'sanctum')
            ->patchJson("/api/commandes-client/{$orderId}/statut", [
                'statut' => StatutCommandeClient::LIVREE->value,
            ])
            ->assertForbidden();
    }

    public function test_new_orders_are_first_and_status_filter_returns_only_matching_orders(): void
    {
        $produit = $this->createProduit('PRD-001', 'Miel de jujubier', 240.00, true);
        $employee = $this->createUser(Role::EMPLOYE, 'employe@example.test');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $this->actingAs($employee, 'sanctum')->postJson('/api/commandes-client', [
            'client_nom' => 'Client confirmé',
            'client_telephone' => '0600000001',
            'client_adresse' => 'Rue 1',
            'lignes' => [['produit_id' => $produit->id, 'quantite' => 1]],
        ])->assertCreated();

        $newOrder = $this->postJson('/api/commandes-client', [
            'client_nom' => 'Nouveau client',
            'client_telephone' => '0600000002',
            'client_adresse' => 'Rue 2',
            'lignes' => [['produit_id' => $produit->id, 'quantite' => 2]],
        ])->assertCreated();

        $allOrders = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/commandes-client')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame($newOrder->json('id'), $allOrders->json('data.0.id'));

        $this->getJson('/api/commandes-client?statut=EN_ATTENTE')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->patchJson("/api/commandes-client/{$newOrder->json('id')}/statut", [
            'statut' => StatutCommandeClient::CONFIRMEE->value,
        ])->assertOk();

        $this->getJson('/api/commandes-client?statut=CONFIRMEE')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $newOrder->json('id'));
    }

    public function test_employee_only_lists_and_opens_orders_they_recorded(): void
    {
        $produit = $this->createProduit('PRD-001', 'Miel de jujubier', 240.00, true);
        $creator = $this->createUser(Role::EMPLOYE, 'creator@example.test');
        $otherEmployee = $this->createUser(Role::EMPLOYE, 'other@example.test');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $order = $this->actingAs($creator, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Client privé',
                'client_telephone' => '0600000001',
                'client_adresse' => 'Adresse privée',
                'lignes' => [['produit_id' => $produit->id, 'quantite' => 1]],
            ])
            ->assertCreated();

        $this->actingAs($creator, 'sanctum')
            ->getJson('/api/commandes-client')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $order->json('id'));

        $this->getJson("/api/commandes-client/{$order->json('id')}")
            ->assertOk()
            ->assertJsonPath('client_adresse', 'Adresse privée');

        $this->actingAs($otherEmployee, 'sanctum')
            ->getJson('/api/commandes-client')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.counts.EN_ATTENTE', 0);

        $this->getJson("/api/commandes-client/{$order->json('id')}")
            ->assertNotFound();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/commandes-client')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client_adresse', 'Adresse privée');
    }

    public function test_supplier_and_guests_cannot_access_client_orders(): void
    {
        $this->getJson('/api/commandes-client')->assertUnauthorized();
        $this->getJson('/api/produits')->assertUnauthorized();

        $supplier = $this->createUser(Role::FOURNISSEUR, 'supplier@example.test');

        $this->actingAs($supplier, 'sanctum')
            ->getJson('/api/commandes-client')
            ->assertForbidden();

        $this->actingAs($supplier, 'sanctum')
            ->getJson('/api/produits')
            ->assertForbidden();
    }

    public function test_out_of_stock_product_cannot_be_ordered(): void
    {
        $rupture = $this->createProduit('PRD-009', 'Miel épuisé', 140.00, true, 0);
        $employee = $this->createUser(Role::EMPLOYE, 'employe@example.test');

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom' => 'Client Test',
                'client_telephone' => '0600000001',
                'client_adresse' => 'Rue 1',
                'lignes' => [
                    ['produit_id' => $rupture->id, 'quantite' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lignes.0.produit_id']);

        $this->assertSame(
            'Ce produit est indisponible et ne peut pas être commandé.',
            $response->json('errors')['lignes.0.produit_id'][0]
        );
    }

    private function createProduit(string $reference, string $nom, float $prix, bool $actif, int $stock = 20): Produit
    {
        return Produit::create([
            'reference' => $reference,
            'nom' => $nom,
            'unite' => 'Pot 500 g',
            'prix_unitaire' => $prix,
            'stock' => $stock,
            'actif' => $actif,
        ]);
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
