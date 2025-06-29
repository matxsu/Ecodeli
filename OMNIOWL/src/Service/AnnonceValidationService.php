<?php

namespace App\Service;

use App\Entity\LIEUXCONNU;
use App\Entity\COLIS;
use App\Entity\TYPESPRESTATION;
use App\Entity\COMPTE;
use Doctrine\ORM\EntityManagerInterface;

class AnnonceValidationService
{
	private EntityManagerInterface $entityManager;

	public function __construct(EntityManagerInterface $entityManager)
	{
		$this->entityManager = $entityManager;
	}

	/**
	 * Valide les données d'une annonce de livraison
	 */
	public function validateLivraisonData(array $data): array
	{
		$errors = [];

		// Validation des champs requis
		$requiredFields = ['titre', 'description', 'prix', 'date_heure_debut', 'auteur_id', 'lieu_depart_id', 'lieu_arrivee_id', 'colis_id'];
		foreach ($requiredFields as $field) {
			if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
				$errors[] = "Le champ '$field' est requis";
			}
		}

		if (!empty($errors)) {
			return $errors;
		}

		// Validation des types
		if (!is_numeric($data['prix']) || $data['prix'] <= 0) {
			$errors[] = "Le prix doit être un nombre positif";
		}

		if (!is_numeric($data['auteur_id']) || $data['auteur_id'] <= 0) {
			$errors[] = "L'auteur_id doit être un nombre positif";
		}

		if (!is_numeric($data['lieu_depart_id']) || $data['lieu_depart_id'] <= 0) {
			$errors[] = "Le lieu_depart_id doit être un nombre positif";
		}

		if (!is_numeric($data['lieu_arrivee_id']) || $data['lieu_arrivee_id'] <= 0) {
			$errors[] = "Le lieu_arrivee_id doit être un nombre positif";
		}

		if (!is_numeric($data['colis_id']) || $data['colis_id'] <= 0) {
			$errors[] = "Le colis_id doit être un nombre positif";
		}

		// Validation des dates
		try {
			$dateDebut = new \DateTime($data['date_heure_debut']);
			$now = new \DateTime();

			if ($dateDebut <= $now) {
				$errors[] = "La date de début doit être dans le futur";
			}

			if (isset($data['date_heure_fin']) && !empty($data['date_heure_fin'])) {
				$dateFin = new \DateTime($data['date_heure_fin']);
				if ($dateFin <= $dateDebut) {
					$errors[] = "La date de fin doit être postérieure à la date de début";
				}
			}
		} catch (\Exception $e) {
			$errors[] = "Format de date invalide";
		}

		// Validation de la cohérence des lieux
		if ($data['lieu_depart_id'] == $data['lieu_arrivee_id']) {
			$errors[] = "Le lieu de départ et le lieu d'arrivée ne peuvent pas être identiques";
		}

		// Vérification de l'existence des entités
		$auteur = $this->entityManager->getRepository(COMPTE::class)->find($data['auteur_id']);
		if (!$auteur) {
			$errors[] = "Auteur non trouvé";
		}

		$lieuDepart = $this->entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
		if (!$lieuDepart) {
			$errors[] = "Lieu de départ non trouvé";
		}

		$lieuArrivee = $this->entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_arrivee_id']);
		if (!$lieuArrivee) {
			$errors[] = "Lieu d'arrivée non trouvé";
		}

		$colis = $this->entityManager->getRepository(COLIS::class)->find($data['colis_id']);
		if (!$colis) {
			$errors[] = "Colis non trouvé";
		}

		// Vérification des permissions (l'utilisateur doit être propriétaire du colis)
		if ($colis && $auteur && $colis->getCompteSubmit()->getId() !== $auteur->getId()) {
			$errors[] = "Vous ne pouvez utiliser que vos propres colis";
		}

		return $errors;
	}

	/**
	 * Valide les données d'une annonce de prestation
	 */
	public function validatePrestationData(array $data): array
	{
		$errors = [];

		// Validation des champs requis
		$requiredFields = ['titre', 'description', 'prix', 'date_heure_debut', 'auteur_id', 'lieu_depart_id', 'type_prestation_id'];
		foreach ($requiredFields as $field) {
			if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
				$errors[] = "Le champ '$field' est requis";
			}
		}

		if (!empty($errors)) {
			return $errors;
		}

		// Validation des types
		if (!is_numeric($data['prix']) || $data['prix'] <= 0) {
			$errors[] = "Le prix doit être un nombre positif";
		}

		if (!is_numeric($data['auteur_id']) || $data['auteur_id'] <= 0) {
			$errors[] = "L'auteur_id doit être un nombre positif";
		}

		if (!is_numeric($data['lieu_depart_id']) || $data['lieu_depart_id'] <= 0) {
			$errors[] = "Le lieu_depart_id doit être un nombre positif";
		}

		if (!is_numeric($data['type_prestation_id']) || $data['type_prestation_id'] <= 0) {
			$errors[] = "Le type_prestation_id doit être un nombre positif";
		}

		// Validation des dates
		try {
			$dateDebut = new \DateTime($data['date_heure_debut']);
			$now = new \DateTime();

			if ($dateDebut <= $now) {
				$errors[] = "La date de début doit être dans le futur";
			}

			if (isset($data['date_heure_fin']) && !empty($data['date_heure_fin'])) {
				$dateFin = new \DateTime($data['date_heure_fin']);
				if ($dateFin <= $dateDebut) {
					$errors[] = "La date de fin doit être postérieure à la date de début";
				}
			}
		} catch (\Exception $e) {
			$errors[] = "Format de date invalide";
		}

		// Vérification de l'existence des entités
		$auteur = $this->entityManager->getRepository(COMPTE::class)->find($data['auteur_id']);
		if (!$auteur) {
			$errors[] = "Auteur non trouvé";
		}

		$lieuDepart = $this->entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
		if (!$lieuDepart) {
			$errors[] = "Lieu de départ non trouvé";
		}

		$typePrestation = $this->entityManager->getRepository(TYPESPRESTATION::class)->find($data['type_prestation_id']);
		if (!$typePrestation) {
			$errors[] = "Type de prestation non trouvé";
		}

		return $errors;
	}

	/**
	 * Valide les données d'une annonce de trajet
	 */
	public function validateTrajetData(array $data): array
	{
		$errors = [];

		// Validation des champs requis
		$requiredFields = ['titre', 'description', 'prix', 'date_heure_debut', 'auteur_id', 'lieu_depart_id', 'lieu_destination_id', 'nombre_passager'];
		foreach ($requiredFields as $field) {
			if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
				$errors[] = "Le champ '$field' est requis";
			}
		}

		if (!empty($errors)) {
			return $errors;
		}

		// Validation des types
		if (!is_numeric($data['prix']) || $data['prix'] <= 0) {
			$errors[] = "Le prix doit être un nombre positif";
		}

		if (!is_numeric($data['auteur_id']) || $data['auteur_id'] <= 0) {
			$errors[] = "L'auteur_id doit être un nombre positif";
		}

		if (!is_numeric($data['lieu_depart_id']) || $data['lieu_depart_id'] <= 0) {
			$errors[] = "Le lieu_depart_id doit être un nombre positif";
		}

		if (!is_numeric($data['lieu_destination_id']) || $data['lieu_destination_id'] <= 0) {
			$errors[] = "Le lieu_destination_id doit être un nombre positif";
		}

		if (!is_numeric($data['nombre_passager']) || $data['nombre_passager'] <= 0 || $data['nombre_passager'] > 8) {
			$errors[] = "Le nombre de passagers doit être entre 1 et 8";
		}

		// Validation des dates
		try {
			$dateDebut = new \DateTime($data['date_heure_debut']);
			$now = new \DateTime();

			if ($dateDebut <= $now) {
				$errors[] = "La date de début doit être dans le futur";
			}

			if (isset($data['date_heure_fin']) && !empty($data['date_heure_fin'])) {
				$dateFin = new \DateTime($data['date_heure_fin']);
				if ($dateFin <= $dateDebut) {
					$errors[] = "La date de fin doit être postérieure à la date de début";
				}
			}
		} catch (\Exception $e) {
			$errors[] = "Format de date invalide";
		}

		// Validation de la cohérence des lieux
		if ($data['lieu_depart_id'] == $data['lieu_destination_id']) {
			$errors[] = "Le lieu de départ et le lieu de destination ne peuvent pas être identiques";
		}

		// Vérification de l'existence des entités
		$auteur = $this->entityManager->getRepository(COMPTE::class)->find($data['auteur_id']);
		if (!$auteur) {
			$errors[] = "Auteur non trouvé";
		}

		$lieuDepart = $this->entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
		if (!$lieuDepart) {
			$errors[] = "Lieu de départ non trouvé";
		}

		$lieuDestination = $this->entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_destination_id']);
		if (!$lieuDestination) {
			$errors[] = "Lieu de destination non trouvé";
		}

		return $errors;
	}
}
