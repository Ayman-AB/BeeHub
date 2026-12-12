<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatutDemandeConge;
use App\Models\DemandeConge;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemandeCongeController extends Controller
{
    public function index(Request $request)
    {
        $query = DemandeConge::query()
            ->with('employe.user')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->user()->role === Role::EMPLOYE) {
            $employe = $request->user()->employe;
            abort_if(!$employe, 404, 'Fiche employé introuvable.');
            $query->where('employe_id', $employe->id);
        }

        return response()->json([
            'data' => $query->get()->map(fn (DemandeConge $demande) => $this->format($demande)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date_debut' => 'required|date_format:Y-m-d',
            'date_fin' => 'required|date_format:Y-m-d|after_or_equal:date_debut',
            'motif' => 'required|string|max:2000',
        ], [
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date_format' => 'La date de début doit respecter le format AAAA-MM-JJ.',
            'date_fin.required' => 'La date de fin est obligatoire.',
            'date_fin.date_format' => 'La date de fin doit respecter le format AAAA-MM-JJ.',
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'motif.required' => 'Le motif est obligatoire.',
            'motif.max' => 'Le motif ne peut pas dépasser :max caractères.',
        ]);

        $employe = $request->user()->employe;
        abort_if(!$employe, 404, 'Fiche employé introuvable.');

        $demande = $employe->demandesConge()->create([
            ...$data,
            'statut' => StatutDemandeConge::EN_ATTENTE,
        ]);

        return response()->json($this->format($demande->load('employe.user')), 201);
    }

    public function decide(Request $request, DemandeConge $demandeConge)
    {
        $data = $request->validate([
            'statut' => [
                'required',
                Rule::in([
                    StatutDemandeConge::ACCEPTEE->value,
                    StatutDemandeConge::REFUSEE->value,
                ]),
            ],
        ], [
            'statut.required' => 'La décision est obligatoire.',
            'statut.in' => 'La décision doit être « acceptée » ou « refusée ».',
        ]);

        if ($demandeConge->statut !== StatutDemandeConge::EN_ATTENTE) {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée.',
            ], 409);
        }

        $updated = DemandeConge::query()
            ->whereKey($demandeConge->id)
            ->where('statut', StatutDemandeConge::EN_ATTENTE->value)
            ->update(['statut' => $data['statut']]);

        if (!$updated) {
            return response()->json([
                'message' => 'Cette demande a déjà été traitée.',
            ], 409);
        }

        return response()->json(
            $this->format($demandeConge->fresh()->load('employe.user'))
        );
    }

    private function format(DemandeConge $demande): array
    {
        $employe = $demande->employe;

        return [
            'id' => $demande->id,
            'date_debut' => $demande->date_debut->toDateString(),
            'date_fin' => $demande->date_fin->toDateString(),
            'motif' => $demande->motif,
            'statut' => $demande->statut->value,
            'created_at' => $demande->created_at,
            'employe' => [
                'id' => $employe->id,
                'nom' => $employe->user->nom,
                'prenom' => $employe->user->prenom,
                'matricule' => $employe->matricule,
            ],
        ];
    }
}
