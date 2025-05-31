<?php

namespace App\Controller;

use App\Entity\COMPTE;
use App\Entity\PARTICULIER;
use App\Entity\COMMERCANT;
use App\Entity\LIVREUR;
use App\Entity\PRESTATAIRE;
use App\Entity\ADMIN;
use App\Repository\COMPTERepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class AuthController extends AbstractController
{
	#[Route('/auth/login', name: 'api_login', methods: ['POST'])]
	public function login(Request $request, COMPTERepository $compteRepository, SessionInterface $session): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		if (!isset($data['email']) || !isset($data['password'])) {
			return $this->json([
				'message' => 'Email et mot de passe requis'
			], Response::HTTP_BAD_REQUEST);
		}

		$compte = $compteRepository->findOneBy(['email' => $data['email']]);

		if (!$compte) {
			return $this->json([
				'message' => 'Email ou mot de passe incorrect'
			], Response::HTTP_UNAUTHORIZED);
		}

		// Vérifier le mot de passe (simplifié pour l'exemple - idéalement utiliser password_verify)
		if (!password_verify($data['password'], $compte->getPasswdHash())) {
			return $this->json([
				'message' => 'Email ou mot de passe incorrect'
			], Response::HTTP_UNAUTHORIZED);
		}

		// Création de la session utilisateur
		$userData = [
			'id' => $compte->getId(),
			'email' => $compte->getEmail(),
			'nom' => $compte->getNom(),
			'prenom' => $compte->getPrenom(),
			'isAdmin' => $compte->getAdmin() !== null,
			'isCommercant' => $compte->getCommercant() !== null,
			'isLivreur' => $compte->getLivreur() !== null,
			'isPrestataire' => $compte->getPrestataire() !== null,
			'isParticulier' => $compte->getParticulier() !== null,
			'roles' => $this->getUserRoles($compte)
		];

		$session->set('user', $userData);

		return $this->json([
			'message' => 'Connexion réussie',
			'user' => $userData
		]);
	}

	#[Route('/auth/register', name: 'api_register', methods: ['POST'])]
	public function register(Request $request, EntityManagerInterface $entityManager): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Vérifier les champs requis
		if (
			!isset($data['email']) || !isset($data['password']) || !isset($data['nom']) ||
			!isset($data['prenom']) || !isset($data['date_naissance']) || !isset($data['account_type'])
		) {
			return $this->json([
				'message' => 'Tous les champs sont requis'
			], Response::HTTP_BAD_REQUEST);
		}

		// Vérifier si l'email existe déjà
		$existingCompte = $entityManager->getRepository(COMPTE::class)->findOneBy(['email' => $data['email']]);
		if ($existingCompte) {
			return $this->json([
				'message' => 'Cet email est déjà utilisé'
			], Response::HTTP_CONFLICT);
		}

		// Créer le compte
		$compte = new COMPTE();
		$compte->setEmail($data['email']);
		$compte->setNom($data['nom']);
		$compte->setPrenom($data['prenom']);
		$compte->setDateNaissance(new \DateTime($data['date_naissance']));
		$compte->setPasswdHash(password_hash($data['password'], PASSWORD_DEFAULT));
		$compte->setDateCreationCompte(new \DateTimeImmutable());

		$entityManager->persist($compte);

		// Créer le type de compte en fonction de account_type
		switch ($data['account_type']) {
			case 'particulier':
				$particulier = new PARTICULIER();
				$particulier->setCompte($compte);
				if (isset($data['ville_habituelle'])) {
					$particulier->setVilleHabituelle($data['ville_habituelle']);
				}
				if (isset($data['code_postal'])) {
					$particulier->setCodePostal($data['code_postal']);
				}
				$entityManager->persist($particulier);
				break;

			case 'commercant':
				$commercant = new COMMERCANT();
				$commercant->setCompte($compte);
				$entityManager->persist($commercant);
				break;

			default:
				return $this->json([
					'message' => 'Type de compte invalide'
				], Response::HTTP_BAD_REQUEST);
		}

		$entityManager->flush();

		return $this->json([
			'message' => 'Compte créé avec succès',
			'id' => $compte->getId()
		], Response::HTTP_CREATED);
	}

	#[Route('/auth/request-role', name: 'api_request_role', methods: ['POST'])]
	public function requestRole(Request $request, EntityManagerInterface $entityManager, SessionInterface $session): JsonResponse
	{
		// Vérifier si l'utilisateur est connecté
		if (!$session->has('user')) {
			return $this->json([
				'message' => 'Vous devez être connecté pour effectuer cette action'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userData = $session->get('user');
		$data = json_decode($request->getContent(), true);

		if (!isset($data['role'])) {
			return $this->json([
				'message' => 'Le rôle demandé est requis'
			], Response::HTTP_BAD_REQUEST);
		}

		$compte = $entityManager->getRepository(COMPTE::class)->find($userData['id']);

		if (!$compte) {
			return $this->json([
				'message' => 'Compte non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier les règles de compatibilité
		if ($data['role'] === 'prestataire') {
			// Un particulier peut devenir prestataire
			if ($compte->getParticulier() === null) {
				return $this->json([
					'message' => 'Vous devez être un particulier pour devenir prestataire'
				], Response::HTTP_FORBIDDEN);
			}

			// Créer la demande de prestataire
			$prestataire = new PRESTATAIRE();
			$prestataire->setCompte($compte);
			$entityManager->persist($prestataire);
			$entityManager->flush();

			// Mettre à jour la session
			$userData['isPrestataire'] = true;
			$userData['roles'][] = 'ROLE_PRESTATAIRE';
			$session->set('user', $userData);

			return $this->json([
				'message' => 'Vous êtes maintenant prestataire'
			]);
		} elseif ($data['role'] === 'livreur') {
			// Un particulier peut devenir livreur avec vérification de permis
			if ($compte->getParticulier() === null) {
				return $this->json([
					'message' => 'Vous devez être un particulier pour devenir livreur'
				], Response::HTTP_FORBIDDEN);
			}

			if (!isset($data['numero_permis'])) {
				return $this->json([
					'message' => 'Le numéro de permis est requis pour devenir livreur'
				], Response::HTTP_BAD_REQUEST);
			}

			// Créer la demande de livreur
			$livreur = new LIVREUR();
			$livreur->setCompte($compte);
			$livreur->setNumeroPermis($data['numero_permis']);
			$livreur->setNoteMoyenne(0);
			$entityManager->persist($livreur);
			$entityManager->flush();

			// Mettre à jour la session
			$userData['isLivreur'] = true;
			$userData['roles'][] = 'ROLE_LIVREUR';
			$session->set('user', $userData);

			return $this->json([
				'message' => 'Demande de livreur enregistrée. Votre permis sera vérifié.'
			]);
		} elseif ($data['role'] === 'commercant') {
			// Un particulier ne peut pas devenir commerçant
			if ($compte->getParticulier() !== null) {
				return $this->json([
					'message' => 'Un particulier ne peut pas devenir commerçant'
				], Response::HTTP_FORBIDDEN);
			}

			return $this->json([
				'message' => 'Conversion vers commerçant non autorisée'
			], Response::HTTP_FORBIDDEN);
		}

		return $this->json([
			'message' => 'Rôle non reconnu'
		], Response::HTTP_BAD_REQUEST);
	}

	private function getUserRoles(COMPTE $compte): array
	{
		$roles = ['ROLE_USER'];

		if ($compte->getAdmin() !== null) {
			$roles[] = 'ROLE_ADMIN';
		}

		if ($compte->getCommercant() !== null) {
			$roles[] = 'ROLE_COMMERCANT';
		}

		if ($compte->getLivreur() !== null) {
			$roles[] = 'ROLE_LIVREUR';
		}

		if ($compte->getPrestataire() !== null) {
			$roles[] = 'ROLE_PRESTATAIRE';
		}

		if ($compte->getParticulier() !== null) {
			$roles[] = 'ROLE_PARTICULIER';
		}

		return $roles;
	}
}
