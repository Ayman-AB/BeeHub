<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Table parente (classe abstraite Utilisateur du diagramme de classes)
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('nom');
            $t->string('prenom');
            $t->string('email')->unique();
            $t->string('password');                       // haché (bcrypt)
            $t->string('role')->default('EMPLOYE');      // ADMIN | EMPLOYE | FOURNISSEUR
            $t->boolean('actif')->default(true);
            $t->timestamps();
        });

        Schema::create('employes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('matricule')->unique();
            $t->string('poste');
            $t->string('telephone')->nullable();
            $t->date('date_embauche')->nullable();
            $t->timestamps();
        });

        Schema::create('fournisseurs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('raison_sociale');
            $t->string('telephone')->nullable();
            $t->string('adresse')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fournisseurs');
        Schema::dropIfExists('employes');
        Schema::dropIfExists('users');
    }
};
