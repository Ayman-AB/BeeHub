<?php

namespace App\Enums;

enum StatutCommandeClient: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case CONFIRMEE = 'CONFIRMEE';
    case LIVREE = 'LIVREE';
    case ANNULEE = 'ANNULEE';
}
