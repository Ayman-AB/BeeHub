<?php

namespace App\Models;

use App\Enums\EvenementType;
use Illuminate\Database\Eloquent\Model;

class Evenement extends Model
{
    protected $table = 'evenements';

    protected $fillable = ['titre', 'description', 'type', 'date_debut', 'date_fin'];

    protected function casts(): array
    {
        return [
            'type' => EvenementType::class,
            'date_debut' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
        ];
    }
}
