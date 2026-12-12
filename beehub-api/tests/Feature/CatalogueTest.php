<?php

namespace Tests\Feature;

use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalogue_lists_active_products_without_authentication(): void
    {
        Produit::create([
            'reference' => 'PRD-001',
            'nom' => 'Miel d’oranger',
            'description' => 'Miel doux et parfumé.',
            'unite' => 'Pot 500 g',
            'prix_unitaire' => 95.00,
            'stock' => 15,
            'actif' => true,
        ]);

        Produit::create([
            'reference' => 'PRD-002',
            'nom' => 'Miel de jujubier',
            'description' => 'Grand cru en rupture.',
            'unite' => 'Pot 500 g',
            'prix_unitaire' => 240.00,
            'stock' => 0,
            'actif' => true,
        ]);

        Produit::create([
            'reference' => 'PRD-003',
            'nom' => 'Produit archivé',
            'description' => 'Non visible.',
            'unite' => 'Pot 500 g',
            'prix_unitaire' => 50.00,
            'stock' => 10,
            'actif' => false,
        ]);

        $this->getJson('/api/catalogue')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nom', 'Miel de jujubier')
            ->assertJsonPath('data.0.description', 'Grand cru en rupture.')
            ->assertJsonPath('data.0.prix_unitaire', 240)
            ->assertJsonPath('data.0.disponible', false)
            ->assertJsonPath('data.1.nom', 'Miel d’oranger')
            ->assertJsonPath('data.1.disponible', true);
    }
}
