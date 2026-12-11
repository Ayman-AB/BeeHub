<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = ['nom', 'prenom', 'email', 'password', 'role', 'actif'];
    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',   // bcrypt automatique
            'actif' => 'boolean',
            'role' => Role::class,
        ];
    }

    public function employe(): HasOne { return $this->hasOne(Employe::class); }
    public function fournisseur(): HasOne { return $this->hasOne(Fournisseur::class); }
}
