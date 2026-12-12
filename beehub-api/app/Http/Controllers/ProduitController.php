<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProduitController extends Controller
{
    public function index(Request $request)
    {
        $query = Produit::query()
            ->where('actif', true)
            ->orderBy('nom');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q
                ->where('nom', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")
                ->orWhere('unite', 'like', "%{$search}%"));
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:40', Rule::unique('produits', 'reference')],
            'nom' => 'required|string|max:160',
            'description' => 'nullable|string|max:5000',
            'unite' => 'required|string|max:60',
            'prix_unitaire' => 'required|numeric|min:0.01|max:999999.99',
            'stock' => 'required|integer|min:0|max:1000000',
            'actif' => 'sometimes|boolean',
        ], [
            'reference.unique' => 'Cette référence produit est déjà utilisée.',
            'reference.max' => 'La référence ne peut pas dépasser :max caractères.',
            'nom.required' => 'Le nom du produit est obligatoire.',
            'nom.max' => 'Le nom du produit ne peut pas dépasser :max caractères.',
            'unite.required' => 'Le format / unité est obligatoire.',
            'unite.max' => 'Le format / unité ne peut pas dépasser :max caractères.',
            'prix_unitaire.required' => 'Le prix unitaire est obligatoire.',
            'prix_unitaire.numeric' => 'Le prix unitaire doit être un nombre valide.',
            'prix_unitaire.min' => 'Le prix unitaire doit être supérieur à 0.',
            'stock.required' => 'La quantité en stock est obligatoire.',
            'stock.integer' => 'La quantité en stock doit être un entier.',
            'stock.min' => 'La quantité en stock doit être supérieure ou égale à 0.',
        ]);

        $reference = trim((string) ($data['reference'] ?? ''));
        if ($reference === '') {
            $reference = $this->generateReference();
        }

        $produit = Produit::create([
            'reference' => $reference,
            'nom' => trim($data['nom']),
            'description' => isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            'unite' => trim($data['unite']),
            'prix_unitaire' => round((float) $data['prix_unitaire'], 2),
            'stock' => (int) $data['stock'],
            'actif' => $data['actif'] ?? true,
        ]);

        return response()->json($produit, 201);
    }

    public function destroy(Produit $produit)
    {
        $produit->delete();

        return response()->json(null, 204);
    }

    private function generateReference(): string
    {
        $next = (int) (Produit::withTrashed()->max('id') ?? 0) + 1;
        $candidate = sprintf('PRD-%03d', $next);

        while (Produit::withTrashed()->where('reference', $candidate)->exists()) {
            $next++;
            $candidate = sprintf('PRD-%03d', $next);
        }

        return $candidate;
    }
}
