<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'ADMIN';
    case EMPLOYE = 'EMPLOYE';
    case FOURNISSEUR = 'FOURNISSEUR';
}
