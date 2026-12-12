<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    protected $table = 'produits';

    protected $fillable = ['reference', 'nom', 'description', 'unite', 'prix_unitaire', 'stock', 'actif'];

    protected function casts(): array
    {
        return [
            'prix_unitaire' => 'float',
            'stock' => 'integer',
            'actif' => 'boolean',
        ];
    }
}
