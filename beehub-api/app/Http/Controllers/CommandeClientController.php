<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatutCommandeClient;
use App\Models\CommandeClient;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommandeClientController extends Controller
{
    /**
     * Matrice de transitions autorisees.
     * ANNULEE et LIVREE sont des etats finaux (tableau vide = aucune transition permise).
     */
    private const TRANSITIONS = [
        'EN_ATTENTE' => ['CONFIRMEE', 'ANNULEE'],
        'CONFIRMEE'  => ['LIVREE',    'ANNULEE'],
        'LIVREE'     => [],
        'ANNULEE'    => [],
    ];

    public function index(Request $request)
    {
        $query = CommandeClient::query()
            ->with(['lignes', 'user'])
            ->orderByRaw('CASE WHEN statut = ? THEN 0 ELSE 1 END', [StatutCommandeClient::EN_ATTENTE->value])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->user()->role === Role::EMPLOYE) {
            $query->where('user_id', $request->user()->id);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q
                ->where('reference', 'like', "%{$search}%")
                ->orWhere('client_nom', 'like', "%{$search}%")
                ->orWhere('client_telephone', 'like', "%{$search}%")
                ->orWhere('client_email', 'like', "%{$search}%")
                ->orWhere('client_ville', 'like', "%{$search}%"));
        }

        if ($statut = $request->query('statut')) {
            if (StatutCommandeClient::tryFrom($statut)) {
                $query->where('statut', $statut);
            }
        }

        $page = $query->paginate(15);

        $countQuery = CommandeClient::query();
        if ($request->user()->role === Role::EMPLOYE) {
            $countQuery->where('user_id', $request->user()->id);
        }

        $rawCounts = $countQuery
            ->selectRaw('statut, COUNT(*) as aggregate')
            ->groupBy('statut')
            ->pluck('aggregate', 'statut');

        $counts = collect(StatutCommandeClient::cases())
            ->mapWithKeys(fn (StatutCommandeClient $s) => [$s->value => (int) ($rawCounts[$s->value] ?? 0)])
            ->all();

        return response()->json([
            'data' => $page->getCollection()->map(fn (CommandeClient $commande) => $this->format($commande))->values(),
            'meta' => [
                'page'      => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total'     => $page->total(),
                'counts'    => $counts,
            ],
        ]);
    }

    public function show(Request $request, CommandeClient $commandeClient)
    {
        abort_if(
            $request->user()->role === Role::EMPLOYE && $commandeClient->user_id !== $request->user()->id,
            404
        );

        return response()->json($this->format($commandeClient->load(['lignes', 'user'])));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_nom'          => 'required|string|max:160',
            'client_telephone'    => 'required|string|max:30',
            'client_email'        => 'nullable|email|max:160',
            'client_adresse'      => 'required|string|max:255',
            'client_ville'        => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:2000',
            'lignes'              => 'required|array|min:1',
            'lignes.*.produit_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('produits', 'id')->whereNull('deleted_at'),
            ],
            'lignes.*.quantite'   => 'required|integer|min:1|max:10000',
        ], $this->validationMessages());

        // Pre-validation hors transaction : produits actifs et stock suffisant
        $produitIds = collect($data['lignes'])->pluck('produit_id')->all();
        $produits   = Produit::query()
            ->whereIn('id', $produitIds)
            ->where('actif', true)
            ->get()
            ->keyBy('id');

        $lignesPreparees = [];
        $total           = 0.0;

        foreach ($data['lignes'] as $index => $ligne) {
            $produit = $produits->get($ligne['produit_id']);
            if (!$produit) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.produit_id" => ['Ce produit n\'est pas disponible pour la commande.'],
                ]);
            }

            if ($produit->stock <= 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.produit_id" => ['Ce produit est indisponible et ne peut pas être commandé.'],
                ]);
            }

            $quantite = (int) $ligne['quantite'];
            if ($quantite > $produit->stock) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.quantite" => ["La quantité demandée dépasse le stock disponible ({$produit->stock})."],
                ]);
            }

            $prixUnitaire    = round((float) $produit->prix_unitaire, 2);
            $sousTotal       = round($prixUnitaire * $quantite, 2);
            $total           = round($total + $sousTotal, 2);

            $lignesPreparees[] = [
                'produit_id'    => $produit->id,
                'produit_nom'   => $produit->nom,
                'produit_unite' => $produit->unite,
                'quantite'      => $quantite,
                'prix_unitaire' => $prixUnitaire,
                'sous_total'    => $sousTotal,
            ];
        }

        $commande = DB::transaction(function () use ($request, $data, $lignesPreparees, $total) {
            // Re-verification + decrementation atomique dans la transaction
            // pour eviter que deux commandes simultanees passent sur le meme stock.
            foreach ($lignesPreparees as $index => $ligne) {
                $affected = Produit::query()
                    ->where('id', $ligne['produit_id'])
                    ->where('actif', true)
                    ->where('stock', '>=', $ligne['quantite'])
                    ->update(['stock' => DB::raw("stock - {$ligne['quantite']}")]);

                if (!$affected) {
                    throw ValidationException::withMessages([
                        "lignes.{$index}.quantite" => ['Stock insuffisant au moment de la validation finale.'],
                    ]);
                }
            }

            $commande = CommandeClient::create([
                'reference'        => 'TMP-' . Str::uuid(),
                'user_id'          => $request->user()?->id,
                'client_nom'       => $data['client_nom'],
                'client_telephone' => $data['client_telephone'],
                'client_email'     => $data['client_email'] ?? null,
                'client_adresse'   => $data['client_adresse'],
                'client_ville'     => $data['client_ville'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'statut'           => StatutCommandeClient::EN_ATTENTE,
                'total'            => $total,
            ]);

            $commande->update([
                'reference' => sprintf('CMD-%s-%04d', now()->format('Ymd'), $commande->id),
            ]);

            $commande->lignes()->createMany($lignesPreparees);

            return $commande;
        });

        return response()->json($this->format($commande->load(['lignes', 'user'])), 201);
    }

    public function updateStatut(Request $request, CommandeClient $commandeClient)
    {
        $data = $request->validate([
            'statut' => ['required', Rule::enum(StatutCommandeClient::class)],
        ], [
            'statut.required' => 'Le statut est obligatoire.',
            'statut.enum'     => 'Le statut sélectionné est invalide.',
        ]);

        $statutActuel = $commandeClient->statut->value;
        $statutCible  = $data['statut'];

        $autorisees = self::TRANSITIONS[$statutActuel] ?? [];

        if (!in_array($statutCible, $autorisees, true)) {
            return response()->json([
                'message' => "Transition interdite : {$statutActuel} vers {$statutCible}.",
            ], 409);
        }

        DB::transaction(function () use ($commandeClient, $statutCible) {
            $commandeClient->update(['statut' => $statutCible]);

            // Reintegration du stock si la commande passe a ANNULEE
            if ($statutCible === StatutCommandeClient::ANNULEE->value) {
                foreach ($commandeClient->lignes as $ligne) {
                    Produit::where('id', $ligne->produit_id)
                        ->update(['stock' => DB::raw("stock + {$ligne->quantite}")]);
                }
            }
        });

        return response()->json($this->format($commandeClient->fresh(['lignes', 'user'])));
    }

    private function format(CommandeClient $commande): array
    {
        return [
            'id'               => $commande->id,
            'reference'        => $commande->reference,
            'client_nom'       => $commande->client_nom,
            'client_telephone' => $commande->client_telephone,
            'client_email'     => $commande->client_email,
            'client_adresse'   => $commande->client_adresse,
            'client_ville'     => $commande->client_ville,
            'notes'            => $commande->notes,
            'statut'           => $commande->statut->value,
            'total'            => $commande->total,
            'created_at'       => $commande->created_at,
            'enregistree_par'  => $commande->user ? [
                'id'     => $commande->user->id,
                'nom'    => $commande->user->nom,
                'prenom' => $commande->user->prenom,
            ] : null,
            'lignes' => $commande->lignes->map(fn ($ligne) => [
                'id'            => $ligne->id,
                'produit_id'    => $ligne->produit_id,
                'produit_nom'   => $ligne->produit_nom,
                'produit_unite' => $ligne->produit_unite,
                'quantite'      => $ligne->quantite,
                'prix_unitaire' => $ligne->prix_unitaire,
                'sous_total'    => $ligne->sous_total,
            ])->values(),
        ];
    }

    private function validationMessages(): array
    {
        return [
            'client_nom.required'           => 'Le nom du client est obligatoire.',
            'client_nom.max'                => 'Le nom du client ne peut pas dépasser :max caractères.',
            'client_telephone.required'     => 'Le téléphone du client est obligatoire.',
            'client_telephone.max'          => 'Le téléphone ne peut pas dépasser :max caractères.',
            'client_email.email'            => 'L’adresse e-mail du client doit être valide.',
            'client_adresse.required'       => 'L’adresse de livraison est obligatoire.',
            'client_adresse.max'            => 'L’adresse ne peut pas dépasser :max caractères.',
            'lignes.required'               => 'Veuillez sélectionner au moins un produit.',
            'lignes.min'                    => 'Veuillez sélectionner au moins un produit.',
            'lignes.*.produit_id.required'  => 'Chaque ligne doit contenir un produit.',
            'lignes.*.produit_id.distinct'  => 'Chaque produit ne peut être sélectionné qu’une seule fois par commande.',
            'lignes.*.produit_id.exists'    => 'Le produit sélectionné est introuvable.',
            'lignes.*.quantite.required'    => 'La quantité est obligatoire.',
            'lignes.*.quantite.integer'     => 'La quantité doit être un nombre entier.',
            'lignes.*.quantite.min'         => 'La quantité doit être d’au moins :min.',
            'lignes.*.quantite.max'         => 'La quantité ne peut pas dépasser :max.',
        ];
    }
}
