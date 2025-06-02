<?php

namespace App\Controller\Api;

use App\Entity\COMPTE;
use App\Entity\PARTICULIER;
use App\Entity\COMMERCANT;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;

#[Route('/api/auth')]
class JwtAuthController extends AbstractController
{
	private $jwtManager;
	private $entityManager;
	private $passwordHasher;
	private $tokenStorage;

	public function __construct(
		JWTTokenManagerInterface $jwtManager,
		EntityManagerInterface $entityManager,
		UserPasswordHasherInterface $passwordHasher,
		TokenStorageInterface $tokenStorage
	) {
		$this->jwtManager = $jwtManager;
		$this->entityManager = $entityManager;
		$this->passwordHasher = $passwordHasher;
		$this->tokenStorage = $tokenStorage;
	}

	#[Route('/register', name: 'api_jwt_register', methods: ['POST'])]
	public function register(Request $request): JsonResponse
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
		$existingCompte = $this->entityManager->getRepository(COMPTE::class)->findOneBy(['email' => $data['email']]);
		if ($existingCompte) {
			return $this->json([
				'message' => 'Cet email est déjà utilisé'
			], Response::HTTP_CONFLICT);
		}

		try {
			// Créer le compte
			$compte = new COMPTE();
			$compte->setEmail($data['email']);
			$compte->setNom($data['nom']);
			$compte->setPrenom($data['prenom']);
			$compte->setDateNaissance(new \DateTime($data['date_naissance']));
			$compte->setPassword($this->passwordHasher->hashPassword($compte, $data['password']));
			$compte->setDateCreationCompte(new \DateTimeImmutable());

			$this->entityManager->persist($compte);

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
					$this->entityManager->persist($particulier);
					break;

				case 'commercant':
					$commercant = new COMMERCANT();
					$commercant->setCompte($compte);
					$this->entityManager->persist($commercant);
					break;

				default:
					return $this->json([
						'message' => 'Type de compte invalide'
					], Response::HTTP_BAD_REQUEST);
			}

			$this->entityManager->flush();

			// Générer un token JWT pour l'utilisateur nouvellement créé
			$token = $this->jwtManager->create($compte);

			return $this->json([
				'message' => 'Compte créé avec succès',
				'id' => $compte->getId(),
				'token' => $token
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'message' => 'Erreur lors de la création du compte: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/me', name: 'api_jwt_me', methods: ['GET'])]
	public function me(): JsonResponse
	{
		// Récupérer l'utilisateur connecté
		/** @var COMPTE|null $user */
		$user = $this->getUser();

		if (!$user) {
			throw new AccessDeniedException('Vous devez être connecté pour accéder à cette ressource');
		}

		return $this->json([
			'id' => $user->getId(),
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'roles' => $user->getRoles(),
			'isAdmin' => $user->getAdmin() !== null,
			'isCommercant' => $user->getCommercant() !== null,
			'isLivreur' => $user->getLivreur() !== null,
			'isPrestataire' => $user->getPrestataire() !== null,
			'isParticulier' => $user->getParticulier() !== null,
		], Response::HTTP_OK);
	}
}
