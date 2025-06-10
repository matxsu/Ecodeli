<?php

namespace App\Twig;

use App\Entity\ANNONCES;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AnnonceExtension extends AbstractExtension
{
	public function getFilters(): array
	{
		return [
			new TwigFilter('getannoncentype', [$this, 'getAnnonceType']),
		];
	}

	public function getAnnonceType(ANNONCES $annonce): string
	{
		if ($annonce->getAnnonceLivraison()) {
			return 'livraison';
		}

		if ($annonce->getAnnoncePrestataire()) {
			return 'prestation';
		}

		if ($annonce->getAnnonceTrajet()) {
			return 'trajet';
		}

		return 'unknown';
	}
}
