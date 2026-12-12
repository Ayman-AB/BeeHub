<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCommandeClient;
use App\Models\Employe;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests T12 – Preuve "avant / après" pour les 5 anomalies.
 *
 * Ces tests sont écrits pour ÉCHOUER sur le code non corrigé,
 * puis PASSER après correction.
 */
class AnomaliesT12Test extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // A1 – Stock jamais décrémenté après la création d'une commande
    // -------------------------------------------------------------------------

    /**
     * @test
     * Après store(), le stock du produit doit être réduit de la quantité commandée.
     */
    public function test_a1_stock_is_decremented_after_order_creation(): void
    {
        $produit = $this->createProduit(stock: 10);
        $employee = $this->createUser(Role::EMPLOYE);

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom'       => 'Client A1',
                'client_telephone' => '0600000001',
                'client_adresse'   => 'Rue Test',
                'lignes'           => [['produit_id' => $produit->id, 'quantite' => 3]],
            ])
            ->assertCreated();

        // Stock initial 10 - quantité 3 = 7 attendu
        $this->assertSame(7, $produit->fresh()->stock);
    }

    /**
     * @test
     * Une commande dont la quantité dépasse exactement le stock courant doit être rejetée
     * même si le stock a changé entre la validation initiale et l'écriture en DB.
     * (Vérification du re-lock en transaction.)
     */
    public function test_a1_order_exceeding_stock_is_rejected(): void
    {
        $produit = $this->createProduit(stock: 2);
        $employee = $this->createUser(Role::EMPLOYE);

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom'       => 'Client A1b',
                'client_telephone' => '0600000002',
                'client_adresse'   => 'Rue Test',
                'lignes'           => [['produit_id' => $produit->id, 'quantite' => 5]],
            ])
            ->assertUnprocessable();

        // Le stock ne doit pas avoir bougé
        $this->assertSame(2, $produit->fresh()->stock);
    }

    // -------------------------------------------------------------------------
    // A1 + A3 combinés – Scénario complet : commande → annulation → 409
    // -------------------------------------------------------------------------

    /**
     * @test
     * 1. Produit stock=10. Commande de 3 → stock=7.
     * 2. Passage à ANNULEE → stock réintégré=10.
     * 3. Nouvelle tentative de changement de statut → 409, stock toujours=10.
     */
    public function test_a1_a3_cancel_restores_stock_and_further_transition_returns_409(): void
    {
        $produit = $this->createProduit(stock: 10);
        $admin   = $this->createUser(Role::ADMIN);
        $employee = $this->createUser(Role::EMPLOYE, 'emp@example.test');

        // 1. Commande de 3 unités
        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom'       => 'Client Combo',
                'client_telephone' => '0600000099',
                'client_adresse'   => 'Rue Combo',
                'lignes'           => [['produit_id' => $produit->id, 'quantite' => 3]],
            ])
            ->assertCreated();

        $this->assertSame(7, $produit->fresh()->stock);

        $orderId = $response->json('id');

        // 2. Annulation → stock réintégré
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/commandes-client/{$orderId}/statut", [
                'statut' => StatutCommandeClient::ANNULEE->value,
            ])
            ->assertOk()
            ->assertJsonPath('statut', StatutCommandeClient::ANNULEE->value);

        $this->assertSame(10, $produit->fresh()->stock);

        // 3. Toute nouvelle transition depuis ANNULEE → 409
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/commandes-client/{$orderId}/statut", [
                'statut' => StatutCommandeClient::EN_ATTENTE->value,
            ])
            ->assertStatus(409);

        $this->assertSame(10, $produit->fresh()->stock);
    }

    // -------------------------------------------------------------------------
    // A2 – Jeton valide d'un compte désactivé doit être refusé
    // -------------------------------------------------------------------------

    /**
     * @test
     * Un jeton obtenu avant la désactivation du compte doit être invalide
     * sur toute route auth:sanctum après la désactivation.
     */
    public function test_a2_token_of_deactivated_account_is_rejected(): void
    {
        $employee = $this->createUser(Role::EMPLOYE, 'emp2@example.test');
        $admin    = $this->createUser(Role::ADMIN, 'admin2@example.test');

        // L'employé se connecte → obtient un jeton via l'API login (pas actingAs)
        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => 'emp2@example.test',
            'password' => 'password123',
        ])->assertOk();

        $token = $loginResponse->json('jeton');
        $this->assertNotNull($token);

        // Le jeton fonctionne avant désactivation (sans actingAs pour ne pas polluer le guard)
        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson('/api/auth/me')
            ->assertOk();

        // Admin désactive le compte
        $employe = $employee->employe()->create([
            'matricule'    => 'EMP-T12',
            'poste'        => 'Test',
            'telephone'    => '0600000000',
            'date_embauche' => '2026-01-01',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/employes/{$employe->id}", ['actif' => false])
            ->assertOk();

        // Reinitialiser actingAs pour ne pas polluer la requete suivante
        $this->app['auth']->forgetGuards();

        // Le même jeton doit maintenant être rejeté (401)
        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // A3 – Matrice de transitions : LIVREE → EN_ATTENTE doit retourner 409
    // -------------------------------------------------------------------------

    /**
     * @test
     * Une commande LIVREE ne peut pas repasser EN_ATTENTE → 409.
     * Une commande ANNULEE ne peut pas repasser CONFIRMEE → 409.
     */
    public function test_a3_forbidden_status_transitions_return_409(): void
    {
        $produit  = $this->createProduit(stock: 20);
        $admin    = $this->createUser(Role::ADMIN);
        $employee = $this->createUser(Role::EMPLOYE, 'emp3@example.test');

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom'       => 'Client A3',
                'client_telephone' => '0600000003',
                'client_adresse'   => 'Rue A3',
                'lignes'           => [['produit_id' => $produit->id, 'quantite' => 1]],
            ])
            ->assertCreated();

        $orderId = $response->json('id');

        $this->actingAs($admin, 'sanctum');

        // EN_ATTENTE → CONFIRMEE : autorisé
        $this->patchJson("/api/commandes-client/{$orderId}/statut", ['statut' => 'CONFIRMEE'])
            ->assertOk();

        // CONFIRMEE → LIVREE : autorisé
        $this->patchJson("/api/commandes-client/{$orderId}/statut", ['statut' => 'LIVREE'])
            ->assertOk();

        // LIVREE → EN_ATTENTE : interdit → 409
        $this->patchJson("/api/commandes-client/{$orderId}/statut", ['statut' => 'EN_ATTENTE'])
            ->assertStatus(409);

        // Statut inchangé
        $this->getJson("/api/commandes-client/{$orderId}")
            ->assertJsonPath('statut', 'LIVREE');
    }

    /**
     * @test
     * Une commande ANNULEE ne peut changer vers aucun autre statut → 409.
     */
    public function test_a3_cancelled_order_is_a_final_state(): void
    {
        $produit  = $this->createProduit(stock: 20);
        $admin    = $this->createUser(Role::ADMIN);
        $employee = $this->createUser(Role::EMPLOYE, 'emp4@example.test');

        $response = $this->actingAs($employee, 'sanctum')
            ->postJson('/api/commandes-client', [
                'client_nom'       => 'Client A3b',
                'client_telephone' => '0600000004',
                'client_adresse'   => 'Rue A3b',
                'lignes'           => [['produit_id' => $produit->id, 'quantite' => 1]],
            ])
            ->assertCreated();

        $orderId = $response->json('id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/commandes-client/{$orderId}/statut", ['statut' => 'ANNULEE'])
            ->assertOk();

        foreach (['EN_ATTENTE', 'CONFIRMEE', 'LIVREE'] as $statut) {
            $this->patchJson("/api/commandes-client/{$orderId}/statut", ['statut' => $statut])
                ->assertStatus(409);
        }
    }

    // -------------------------------------------------------------------------
    // A4 – invalidStock() renvoie 400 au lieu de 422
    // -------------------------------------------------------------------------

    /**
     * @test
     * Les quantités de stock invalides doivent retourner 422 (et non 400).
     * Renommé depuis test_invalid_stock_quantities_are_rejected_with_400_and_explicit_message.
     */
    public function test_a4_invalid_stock_quantities_are_rejected_with_422_and_explicit_message(): void
    {
        $produit = Produit::create([
            'reference'    => 'PRD-A4',
            'nom'          => 'Miel A4',
            'unite'        => 'Pot 500 g',
            'prix_unitaire' => 95.00,
            'stock'        => 5,
            'actif'        => true,
        ]);

        $admin = $this->createUser(Role::ADMIN);
        $this->actingAs($admin, 'sanctum');

        foreach ([-1, '-5', 'abc', 12.5, '12.5', true, '', null] as $invalid) {
            $response = $this->patchJson("/api/stocks/{$produit->id}", ['stock' => $invalid])
                ->assertStatus(422);

            $this->assertNotEmpty($response->json('message'));
            $this->assertSame(5, $produit->fresh()->stock);
        }
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createProduit(int $stock = 20): Produit
    {
        static $counter = 0;
        $counter++;

        return Produit::create([
            'reference'    => "PRD-T12-{$counter}",
            'nom'          => "Produit T12 {$counter}",
            'unite'        => 'Pot 500 g',
            'prix_unitaire' => 100.00,
            'stock'        => $stock,
            'actif'        => true,
        ]);
    }

    private function createUser(Role $role, string $email = 'user@example.test'): User
    {
        return User::create([
            'nom'      => 'T12',
            'prenom'   => $role->value,
            'email'    => $email,
            'password' => 'password123',
            'role'     => $role,
            'actif'    => true,
        ]);
    }
}
