<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produit extends Model
{
    use SoftDeletes;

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
