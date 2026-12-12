<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    public function index(Request $request)
    {
        $query = Produit::query()
            ->select(['id', 'reference', 'nom', 'description', 'unite', 'prix_unitaire', 'stock'])
            ->where('actif', true)
            ->orderBy('nom');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q
                ->where('nom', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('unite', 'like', "%{$search}%"));
        }

        return response()->json([
            'data' => $query->get()->map(fn (Produit $produit) => [
                'id' => $produit->id,
                'reference' => $produit->reference,
                'nom' => $produit->nom,
                'description' => $produit->description,
                'unite' => $produit->unite,
                'prix_unitaire' => $produit->prix_unitaire,
                'stock' => $produit->stock,
                'disponible' => $produit->stock > 0,
            ])->values(),
        ]);
    }
}
