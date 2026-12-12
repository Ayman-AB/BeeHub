<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = Produit::query()->orderBy('nom');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q
                ->where('nom', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")
                ->orWhere('unite', 'like', "%{$search}%"));
        }

        return response()->json([
            'data' => $query->get()->map(fn (Produit $produit) => $this->format($produit))->values(),
        ]);
    }

    public function update(Request $request, Produit $produit)
    {
        if (!$request->exists('stock')) {
            return $this->invalidStock('La quantité en stock est obligatoire.');
        }

        $raw = $request->input('stock');

        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return $this->invalidStock('La quantité en stock est obligatoire.');
        }

        if (is_bool($raw) || is_array($raw) || is_object($raw) || is_float($raw)) {
            return $this->invalidStock('La quantité en stock doit être un nombre entier supérieur ou égal à 0.');
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if (filter_var($trimmed, FILTER_VALIDATE_INT) === false) {
                return $this->invalidStock('La quantité en stock doit être un nombre entier valide.');
            }
            $value = (int) $trimmed;
        } elseif (is_int($raw)) {
            $value = $raw;
        } else {
            return $this->invalidStock('La quantité en stock doit être un nombre entier valide.');
        }

        if ($value < 0) {
            return $this->invalidStock('La quantité en stock ne peut pas être négative.');
        }

        if ($value > 1000000) {
            return $this->invalidStock('La quantité en stock ne peut pas dépasser 1 000 000.');
        }

        $produit->update(['stock' => $value]);

        return response()->json($this->format($produit->fresh()));
    }

    private function invalidStock(string $message)
    {
        return response()->json([
            'message' => $message,
            'errors'  => ['stock' => [$message]],
        ], 422);
    }

    private function format(Produit $produit): array
    {
        return [
            'id' => $produit->id,
            'reference' => $produit->reference,
            'nom' => $produit->nom,
            'unite' => $produit->unite,
            'prix_unitaire' => $produit->prix_unitaire,
            'stock' => $produit->stock,
            'disponible' => $produit->stock > 0,
            'actif' => $produit->actif,
            'updated_at' => $produit->updated_at,
        ];
    }
}
