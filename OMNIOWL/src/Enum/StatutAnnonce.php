<?php

namespace App\Enum;

enum StatutAnnonce: string
{
	case ACTIVE = 'active';
	case SUPPRIMEE = 'supprimee';
	case ARCHIVEE = 'archivee';
	case EN_ATTENTE = 'en_attente';
	case ACCEPTEE = 'acceptee';
}
