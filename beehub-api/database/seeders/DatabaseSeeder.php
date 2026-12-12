<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nom' => 'Admin', 'prenom' => 'BeeHub',
            'email' => 'admin@beehub.ma', 'password' => 'password123', 'role' => Role::ADMIN,
        ]);

        $emp = User::create([
            'nom' => 'Alami', 'prenom' => 'Samir',
            'email' => 'samir@beehub.ma', 'password' => 'password123', 'role' => Role::EMPLOYE,
        ]);
        $emp->employe()->create(['matricule' => 'EMP001', 'poste' => 'Apiculteur', 'telephone' => '0600000000', 'date_embauche' => '2026-01-15']);

        $f = User::create([
            'nom' => 'Fournisseur', 'prenom' => 'Test',
            'email' => 'fournisseur@beehub.ma', 'password' => 'password123', 'role' => Role::FOURNISSEUR,
        ]);
        $f->fournisseur()->create(['raison_sociale' => 'Cire & Pots SARL', 'telephone' => '0611111111', 'adresse' => 'Agadir']);

        $this->call(ProduitSeeder::class);
    }
}
