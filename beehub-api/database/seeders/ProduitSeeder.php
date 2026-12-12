<?php

namespace Database\Seeders;

use App\Models\Produit;
use Illuminate\Database\Seeder;

class ProduitSeeder extends Seeder
{
    public function run(): void
    {
        $produits = [
            [
                'reference' => 'PRD-001',
                'nom' => 'Miel de fleurs d’oranger',
                'description' => 'Miel doux et parfumé récolté dans les vergers d’agrumes.',
                'unite' => 'Pot 500 g',
                'prix_unitaire' => 95.00,
                'stock' => 35,
            ],
            [
                'reference' => 'PRD-002',
                'nom' => 'Miel d’eucalyptus',
                'description' => 'Miel ambré aux notes boisées et balsamiques.',
                'unite' => 'Pot 500 g',
                'prix_unitaire' => 110.00,
                'stock' => 24,
            ],
            [
                'reference' => 'PRD-003',
                'nom' => 'Miel de thym (Zaâtar)',
                'description' => 'Miel aromatique de montagne récolté en saison estivale.',
                'unite' => 'Pot 500 g',
                'prix_unitaire' => 180.00,
                'stock' => 18,
            ],
            [
                'reference' => 'PRD-004',
                'nom' => 'Miel de daghmous',
                'description' => 'Miel intense d’euphorbe du sud marocain.',
                'unite' => 'Pot 250 g',
                'prix_unitaire' => 160.00,
                'stock' => 12,
            ],
            [
                'reference' => 'PRD-005',
                'nom' => 'Miel de jujubier (Sidr)',
                'description' => 'Grand cru apicole à la texture onctueuse.',
                'unite' => 'Pot 500 g',
                'prix_unitaire' => 240.00,
                'stock' => 0,
            ],
            [
                'reference' => 'PRD-006',
                'nom' => 'Pollen d’abeille séché',
                'description' => 'Pollen multifloral trié et séché à basse température.',
                'unite' => 'Pot 250 g',
                'prix_unitaire' => 85.00,
                'stock' => 40,
            ],
            [
                'reference' => 'PRD-007',
                'nom' => 'Gelée royale pure',
                'description' => 'Gelée royale fraîche conservée au froid.',
                'unite' => 'Flacon 30 g',
                'prix_unitaire' => 220.00,
                'stock' => 10,
            ],
            [
                'reference' => 'PRD-008',
                'nom' => 'Propolis brute',
                'description' => 'Propolis récoltée sur grilles de ruche, prête à transformer.',
                'unite' => 'Sachet 50 g',
                'prix_unitaire' => 120.00,
                'stock' => 15,
            ],
            [
                'reference' => 'PRD-009',
                'nom' => 'Cire d’abeille naturelle',
                'description' => 'Cire d’opercule filtrée pour cosmétique ou apiculture.',
                'unite' => 'Pain 500 g',
                'prix_unitaire' => 75.00,
                'stock' => 28,
            ],
        ];

        foreach ($produits as $produit) {
            $record = Produit::updateOrCreate(
                ['reference' => $produit['reference']],
                [...$produit, 'actif' => true]
            );
        }
    }
}
