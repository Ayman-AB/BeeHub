<?php

namespace App\Models;

use App\Enums\StatutDemandeConge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandeConge extends Model
{
    protected $table = 'demandes_conge';

    protected $fillable = ['employe_id', 'date_debut', 'date_fin', 'motif', 'statut'];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
            'statut' => StatutDemandeConge::class,
        ];
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }
}
