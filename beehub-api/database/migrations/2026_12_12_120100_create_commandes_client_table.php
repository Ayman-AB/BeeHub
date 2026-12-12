<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('commandes_client', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_nom', 160);
            $table->string('client_telephone', 30);
            $table->string('client_email', 160)->nullable();
            $table->string('client_adresse', 255);
            $table->string('client_ville', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('statut', 20)->default('EN_ATTENTE');
            $table->decimal('total', 10, 2);
            $table->timestamps();
            $table->index(['statut', 'created_at']);
        });

        Schema::create('commande_client_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_client_id')->constrained('commandes_client')->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->string('produit_nom', 160);
            $table->string('produit_unite', 60);
            $table->unsignedInteger('quantite');
            $table->decimal('prix_unitaire', 10, 2);
            $table->decimal('sous_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_client_lignes');
        Schema::dropIfExists('commandes_client');
    }
};
