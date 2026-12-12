<?php

namespace App\Models;

use App\Enums\StatutCommandeClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommandeClient extends Model
{
    protected $table = 'commandes_client';

    protected $fillable = [
        'reference',
        'user_id',
        'client_nom',
        'client_telephone',
        'client_email',
        'client_adresse',
        'client_ville',
        'notes',
        'statut',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutCommandeClient::class,
            'total' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(CommandeClientLigne::class);
    }
}
