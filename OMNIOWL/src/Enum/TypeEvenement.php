<?php

namespace App\Enum;

enum TypeEvenement: string
{
	case LIVRAISON = 'livraison';
	case PRESTATION = 'prestation';
	case TRAJET = 'trajet';
}
