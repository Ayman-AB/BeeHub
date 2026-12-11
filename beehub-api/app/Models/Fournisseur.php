<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fournisseur extends Model
{
    protected $fillable = ['user_id', 'raison_sociale', 'telephone', 'adresse'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
