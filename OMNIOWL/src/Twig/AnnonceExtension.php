<?php

namespace App\Twig;

use App\Enum\StatutAnnonce;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AnnonceExtension extends AbstractExtension
{
	public function getFilters(): array
	{
		return [
			new TwigFilter('format_statut', [$this, 'formatStatut']),
			new TwigFilter('statut_badge_class', [$this, 'getStatutBadgeClass']),
		];
	}

	public function formatStatut(StatutAnnonce|string $statut): string
	{
		// Si c'est une string, la convertir en enum
		if (is_string($statut)) {
			$statut = StatutAnnonce::tryFrom($statut) ?? StatutAnnonce::ACTIVE;
		}

		return match ($statut) {
			StatutAnnonce::ACTIVE => 'En ligne',
			StatutAnnonce::ACCEPTEE => 'Acceptée',
			StatutAnnonce::ARCHIVEE => 'Archivée',
			StatutAnnonce::SUPPRIMEE => 'Supprimée',
			StatutAnnonce::EN_ATTENTE => 'En attente',
			default => $statut->value
		};
	}

	public function getStatutBadgeClass(StatutAnnonce|string $statut): string
	{
		// Si c'est une string, la convertir en enum
		if (is_string($statut)) {
			$statut = StatutAnnonce::tryFrom($statut) ?? StatutAnnonce::ACTIVE;
		}

		return match ($statut) {
			StatutAnnonce::ACTIVE => 'status-active',
			StatutAnnonce::ACCEPTEE => 'status-acceptee',
			StatutAnnonce::ARCHIVEE => 'status-archivee',
			StatutAnnonce::SUPPRIMEE => 'status-supprimee',
			StatutAnnonce::EN_ATTENTE => 'status-en-attente',
			default => 'status-default'
		};
	}
}
