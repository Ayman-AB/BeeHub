<?php

namespace App\Http\Controllers;

use App\Enums\EvenementType;
use App\Models\Evenement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EvenementController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->validate([
            'from' => 'sometimes|required_with:to|date_format:Y-m-d',
            'to' => 'sometimes|required_with:from|date_format:Y-m-d|after_or_equal:from',
        ]);

        $query = Evenement::query()
            ->orderBy('date_debut')
            ->orderBy('titre');

        if (isset($period['from'], $period['to'])) {
            $query
                ->whereDate('date_debut', '<=', $period['to'])
                ->whereDate('date_fin', '>=', $period['from']);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'titre' => 'required|string|max:160',
            'description' => 'nullable|string|max:5000',
            'type' => ['required', Rule::enum(EvenementType::class)],
            'date_debut' => 'required|date_format:Y-m-d',
            'date_fin' => 'required|date_format:Y-m-d|after_or_equal:date_debut',
        ], $this->validationMessages(), $this->validationAttributes());

        return response()->json(Evenement::create($data), 201);
    }

    public function show(Evenement $evenement)
    {
        return response()->json($evenement);
    }

    public function update(Request $request, Evenement $evenement)
    {
        $data = $request->validate([
            'titre' => 'sometimes|required|string|max:160',
            'description' => 'sometimes|nullable|string|max:5000',
            'type' => ['sometimes', 'required', Rule::enum(EvenementType::class)],
            'date_debut' => 'sometimes|required|date_format:Y-m-d',
            'date_fin' => 'sometimes|required|date_format:Y-m-d',
        ], $this->validationMessages(), $this->validationAttributes());

        $start = $data['date_debut'] ?? $evenement->date_debut->toDateString();
        $end = $data['date_fin'] ?? $evenement->date_fin->toDateString();

        if ($end < $start) {
            throw ValidationException::withMessages([
                'date_fin' => ['La date de fin doit être égale ou postérieure à la date de début.'],
            ]);
        }

        $evenement->update($data);

        return response()->json($evenement->fresh());
    }

    public function destroy(Evenement $evenement)
    {
        $evenement->delete();

        return response()->json(null, 204);
    }

    private function validationMessages(): array
    {
        return [
            'titre.required' => 'Le titre est obligatoire.',
            'type.required' => 'Le type est obligatoire.',
            'type.enum' => 'Le type doit être un événement ou un jour férié.',
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date_format' => 'La date de début doit respecter le format AAAA-MM-JJ.',
            'date_fin.required' => 'La date de fin est obligatoire.',
            'date_fin.date_format' => 'La date de fin doit respecter le format AAAA-MM-JJ.',
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ];
    }

    private function validationAttributes(): array
    {
        return [
            'titre' => 'titre',
            'type' => 'type',
            'date_debut' => 'date de début',
            'date_fin' => 'date de fin',
        ];
    }
}
