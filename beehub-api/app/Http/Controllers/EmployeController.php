<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeController extends Controller
{
    private function format(Employe $e): array
    {
        $e->loadMissing('user');
        return [
            'id' => $e->id,
            'nom' => $e->user->nom,
            'prenom' => $e->user->prenom,
            'email' => $e->user->email,
            'actif' => $e->user->actif,
            'matricule' => $e->matricule,
            'poste' => $e->poste,
            'telephone' => $e->telephone,
            'date_embauche' => $e->date_embauche?->format('Y-m-d'),
        ];
    }

    // GET /api/employes?search=... (ADMIN) — UC05 / US03
    public function index(Request $request)
    {
        $q = Employe::with('user')->orderBy('id', 'desc');

        if ($s = $request->query('search')) {
            $q->where(fn ($w) => $w
                ->where('matricule', 'like', "%$s%")
                ->orWhere('poste', 'like', "%$s%")
                ->orWhereHas('user', fn ($u) => $u
                    ->where('nom', 'like', "%$s%")
                    ->orWhere('prenom', 'like', "%$s%")
                    ->orWhere('email', 'like', "%$s%")));
        }

        $page = $q->paginate(15);
        return response()->json([
            'data' => $page->getCollection()->map(fn ($e) => $this->format($e))->values(),
            'meta' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    // POST /api/employes (ADMIN) — UC02 / US02 : crée le compte + la fiche employé
    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'matricule' => 'required|string|max:50|unique:employes,matricule',
            'poste' => 'required|string|max:100',
            'telephone' => 'required|string|max:30',
            'date_embauche' => 'required|date_format:Y-m-d',
        ], $this->validationMessages());

        $employe = DB::transaction(function () use ($data) {
            $user = User::create([
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::EMPLOYE,
            ]);
            return $user->employe()->create(collect($data)->only(['matricule', 'poste', 'telephone', 'date_embauche'])->all());
        });

        return response()->json($this->format($employe), 201);
    }

    // GET /api/employes/{employe} (ADMIN)
    public function show(Employe $employe)
    {
        return response()->json($this->format($employe));
    }

    // PUT /api/employes/{employe} (ADMIN) — UC03 / US02
    public function update(Request $request, Employe $employe)
    {
        $data = $request->validate([
            'nom' => 'sometimes|required|string|max:100',
            'prenom' => 'sometimes|required|string|max:100',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($employe->user_id)],
            'password' => 'sometimes|nullable|string|min:8',
            'actif' => 'sometimes|boolean',
            'matricule' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('employes', 'matricule')->ignore($employe->id)],
            'poste' => 'sometimes|required|string|max:100',
            'telephone' => 'sometimes|required|string|max:30',
            'date_embauche' => 'sometimes|required|date_format:Y-m-d',
        ], $this->validationMessages());

        DB::transaction(function () use ($employe, $data) {
            $userData = collect($data)->only(['nom', 'prenom', 'email', 'actif'])->all();
            if (!empty($data['password'])) {
                $userData['password'] = $data['password'];
            }
            $employe->user->update($userData);
            $employe->update(collect($data)->only(['matricule', 'poste', 'telephone', 'date_embauche'])->all());

            // Revoquer tous les jetons si le compte vient d'etre desactive
            if (isset($data['actif']) && $data['actif'] === false) {
                $employe->user->tokens()->delete();
            }
        });

        return response()->json($this->format($employe->fresh('user')));
    }

    // DELETE /api/employes/{employe} (ADMIN) — UC04 / US02
    public function destroy(Employe $employe)
    {
        $employe->user->delete(); // cascade -> supprime aussi la fiche employé
        return response()->json(null, 204);
    }

    // GET /api/employes/me (EMPLOYE) — UC06 : consulter ses propres informations
    public function me(Request $request)
    {
        $employe = $request->user()->employe;
        abort_if(!$employe, 404, 'Fiche employé introuvable');
        return response()->json($this->format($employe));
    }

    private function validationMessages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'L’adresse e-mail doit être valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
            'matricule.required' => 'Le matricule est obligatoire.',
            'matricule.unique' => 'Ce matricule est déjà utilisé.',
            'poste.required' => 'Le poste est obligatoire.',
            'telephone.required' => 'Le téléphone est obligatoire.',
            'date_embauche.required' => 'La date d’embauche est obligatoire.',
            'date_embauche.date_format' => 'La date d’embauche doit respecter le format AAAA-MM-JJ.',
        ];
    }
}
