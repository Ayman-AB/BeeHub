<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employe extends Model
{
    protected $fillable = ['user_id', 'matricule', 'poste', 'telephone', 'date_embauche'];

    protected function casts(): array
    {
        return ['date_embauche' => 'date:Y-m-d'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function demandesConge(): HasMany
    {
        return $this->hasMany(DemandeConge::class);
    }
}
