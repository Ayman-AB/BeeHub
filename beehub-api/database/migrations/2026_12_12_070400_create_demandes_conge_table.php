<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demandes_conge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes')->cascadeOnDelete();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->text('motif');
            $table->string('statut', 20)->default('EN_ATTENTE');
            $table->timestamps();
            $table->index(['employe_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_conge');
    }
};
