<?php

namespace App\Controller\Api;

use App\Entity\COMPTE;
use App\Entity\PARTICULIER;
use App\Repository\COMPTERepository;
use App\Service\ApiLoggerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/users')]
class UserApiController extends AbstractController
{
	private $serializer;
	private $entityManager;
	private $compteRepository;
	private $apiLogger;

	public function __construct(
		SerializerInterface $serializer,
		EntityManagerInterface $entityManager,
		COMPTERepository $compteRepository,
		ApiLoggerService $apiLogger
	) {
		$this->serializer = $serializer;
		$this->entityManager = $entityManager;
		$this->compteRepository = $compteRepository;
		$this->apiLogger = $apiLogger;
	}

	#[Route('', name: 'api_users_index', methods: ['GET'])]
	public function index(): JsonResponse
	{
		$users = $this->compteRepository->findAll();

		// Formater les données pour l'administration
		$usersData = [];
		foreach ($users as $user) {
			$userData = [
				'id' => $user->getId(),
				'email' => $user->getEmail(),
				'nom' => $user->getNom(),
				'prenom' => $user->getPrenom(),
				'date_creation' => $user->getDateCreationCompte()?->format('Y-m-d H:i:s'),
			];

			// Ajouter les informations de rôles si elles existent ET sont actives (ou NULL status = legacy active)
			if ($user->getParticulier() && ($user->getParticulier()->getStatus() === 'active' || $user->getParticulier()->getStatus() === null)) {
				$userData['particulier'] = [
					'ville_habituelle' => $user->getParticulier()->getVilleHabituelle(),
					'code_postal' => $user->getParticulier()->getCodePostal()
				];
			}

			if ($user->getLivreur() && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null)) {
				$userData['livreur'] = [
					'note_moyenne' => $user->getLivreur()->getNoteMoyenne(),
					'numero_permis' => $user->getLivreur()->getNumeroPermis()
				];
			}

			if ($user->getPrestataire() && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null)) {
				$userData['prestataire'] = [
					'note_moyenne' => $user->getPrestataire()->getNoteMoyenne()
				];
			}

			if ($user->getCommercant() && ($user->getCommercant()->getStatus() === 'active' || $user->getCommercant()->getStatus() === null)) {
				$userData['commercant'] = [
					'nom_societe' => $user->getCommercant()->getNomSociete(),
					'siren' => $user->getCommercant()->getSIREN()
				];
			}

			if ($user->getAdmin()) {
				$userData['admin'] = [
					'niveau_acces' => 'administrateur'
				];
			}

			$usersData[] = $userData;
		}

		return $this->json([
			'status' => 'success',
			'data' => $usersData,
		], Response::HTTP_OK);
	}

	#[Route('/{id}', name: 'api_users_show', methods: ['GET'])]
	public function show(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Determine available dashboard types based on database entities AND active status
		$availableDashboards = [
			'particulier' => $user->getParticulier() !== null && ($user->getParticulier()->getStatus() === 'active' || $user->getParticulier()->getStatus() === null),
			'livreur' => $user->getLivreur() !== null && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null),
			'prestataire' => $user->getPrestataire() !== null && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null),
			'commercant' => $user->getCommercant() !== null && ($user->getCommercant()->getStatus() === 'active' || $user->getCommercant()->getStatus() === null),
			'admin' => $user->getAdmin() !== null && ($user->getAdmin()->getStatus() === 'active' || $user->getAdmin()->getStatus() === null)
		];

		// If no specific types found, default to particulier
		if (!array_filter($availableDashboards)) {
			$availableDashboards['particulier'] = true;
		}

		// Auto-create PRESTATAIRE if user tries to access prestataire dashboard but doesn't have the entity
		$createPrestataire = $request->query->get('create_prestataire');
		if ($createPrestataire === 'true' && !$user->getPrestataire()) {
			$prestataire = new \App\Entity\PRESTATAIRE();
			$prestataire->setCompte($user);
			$user->setPrestataire($prestataire);
			$this->entityManager->persist($prestataire);
			$availableDashboards['prestataire'] = true;
		}

		// Create enhanced user data
		$userData = [
			'id' => $user->getId(),
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
			'date_creation_compte' => $user->getDateCreationCompte()?->format('Y-m-d H:i:s'),
			'id_stripe' => $user->getIdStripe(),
			'available_dashboards' => $availableDashboards,
			'available_types' => array_keys(array_filter($availableDashboards))
		];

		// Add specific type information if available AND active (or NULL status = legacy active)
		if ($user->getParticulier() && ($user->getParticulier()->getStatus() === 'active' || $user->getParticulier()->getStatus() === null)) {
			$userData['particulier'] = [
				'ville_habituelle' => $user->getParticulier()->getVilleHabituelle(),
				'code_postal' => $user->getParticulier()->getCodePostal()
			];
		}

		if ($user->getLivreur() && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null)) {
			$userData['livreur'] = [
				'note_moyenne' => $user->getLivreur()->getNoteMoyenne(),
				'numero_permis' => $user->getLivreur()->getNumeroPermis()
			];
		}

		if ($user->getPrestataire() && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null)) {
			$userData['prestataire'] = [
				'note_moyenne' => $user->getPrestataire()->getNoteMoyenne()
			];
		}

		if ($user->getCommercant() && ($user->getCommercant()->getStatus() === 'active' || $user->getCommercant()->getStatus() === null)) {
			$userData['commercant'] = [
				'nom_societe' => $user->getCommercant()->getNomSociete(),
				'siren' => $user->getCommercant()->getSIREN()
			];
		}

		if ($user->getAdmin() && ($user->getAdmin()->getStatus() === 'active' || $user->getAdmin()->getStatus() === null)) {
			$userData['admin'] = [
				'niveau_acces' => 'administrateur'
			];
		}

		return $this->json([
			'status' => 'success',
			'data' => $userData,
		], Response::HTTP_OK);
	}

	#[Route('/{id}/profile', name: 'api_users_profile', methods: ['GET'])]
	public function getProfile(int $id): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Ensure user has a PARTICULIER entity (create if doesn't exist)
		if (!$user->getParticulier()) {
			$particulier = new PARTICULIER();
			$particulier->setCompte($user);
			$user->setParticulier($particulier);
			$this->entityManager->persist($particulier);
			$this->entityManager->flush();
		}

		// Profile-specific data (more detailed than the basic show endpoint)
		$profileData = [
			'id' => $user->getId(),
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
			'date_creation_compte' => $user->getDateCreationCompte()?->format('d/m/Y à H:i'),
			'id_stripe' => $user->getIdStripe(),
			'membre_depuis' => $user->getDateCreationCompte() ?
				$user->getDateCreationCompte()->diff(new \DateTime())->days . ' jours' : 'N/A'
		];

		// Add particulier specific data (now guaranteed to exist)
		$profileData['particulier'] = [
			'ville_habituelle' => $user->getParticulier()->getVilleHabituelle() ?? '',
			'code_postal' => $user->getParticulier()->getCodePostal() ?? ''
		];

		return $this->json([
			'status' => 'success',
			'data' => $profileData,
		], Response::HTTP_OK);
	}

	#[Route('', name: 'api_users_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Validate required fields
		if (
			!isset($data['email']) || !isset($data['nom']) || !isset($data['prenom']) ||
			!isset($data['date_naissance']) || !isset($data['passwd'])
		) {
			return $this->json([
				'status' => 'error',
				'message' => 'Missing required fields',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$user = new COMPTE();
			$user->setEmail($data['email']);
			$user->setNom($data['nom']);
			$user->setPrenom($data['prenom']);
			$user->setDateNaissance(new \DateTime($data['date_naissance']));
			$user->setPasswdHash(password_hash($data['passwd'], PASSWORD_DEFAULT));
			$user->setDateCreationCompte(new \DateTimeImmutable());

			$this->entityManager->persist($user);
			$this->entityManager->flush();

			// Log the creation
			$this->apiLogger->logCreate('USERS', $user->getId(), $user, [
				'email' => $data['email'],
				'nom' => $data['nom'],
				'prenom' => $data['prenom'],
				'date_naissance' => $data['date_naissance']
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'User created successfully',
				'data' => $user,
			], Response::HTTP_CREATED, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error creating user: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_users_update', methods: ['PUT'])]
	public function update(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		$data = json_decode($request->getContent(), true);

		// Store old data for logging
		$oldData = [
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'date_naissance' => $user->getDateNaissance()?->format('Y-m-d')
		];

		try {
			$hasChanges = false;

			// Update only provided fields
			if (isset($data['email']) && $data['email'] !== $user->getEmail()) {
				$user->setEmail($data['email']);
				$hasChanges = true;
			}

			if (isset($data['nom']) && $data['nom'] !== $user->getNom()) {
				$user->setNom($data['nom']);
				$hasChanges = true;
			}

			if (isset($data['prenom']) && $data['prenom'] !== $user->getPrenom()) {
				$user->setPrenom($data['prenom']);
				$hasChanges = true;
			}

			if (isset($data['date_naissance'])) {
				$newDate = new \DateTime($data['date_naissance']);
				if ($newDate != $user->getDateNaissance()) {
					$user->setDateNaissance($newDate);
					$hasChanges = true;
				}
			}

			if (isset($data['passwd'])) {
				$user->setPasswdHash(password_hash($data['passwd'], PASSWORD_DEFAULT));
				$hasChanges = true;
			}

			// ==================== DÉBUGAGE RÔLES - DÉBUT ====================
			error_log("=== [ROLE DEBUG API] Début gestion des rôles pour utilisateur ID: {$user->getId()} ===");
			error_log("[ROLE DEBUG API] Données reçues: " . json_encode($data));

			// État actuel des rôles avant modification
			$currentRoles = [
				'particulier' => $user->getParticulier() !== null,
				'prestataire' => $user->getPrestataire() !== null,
				'livreur' => $user->getLivreur() !== null,
				'commercant' => $user->getCommercant() !== null,
				'admin' => $user->getAdmin() !== null
			];
			error_log("[ROLE DEBUG API] État actuel des rôles: " . json_encode($currentRoles));

			// Handle role management (admin functionality)
			if (isset($data['create_prestataire']) && $data['create_prestataire']) {
				error_log("[ROLE DEBUG API] Tentative de création du rôle PRESTATAIRE");
				if (!$user->getPrestataire()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur n'a pas le rôle prestataire, création...");
					$prestataire = new \App\Entity\PRESTATAIRE();
					$prestataire->setCompte($user);
					$user->setPrestataire($prestataire);
					$this->entityManager->persist($prestataire);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle prestataire créé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur a DÉJÀ le rôle prestataire!");
					error_log("[ROLE DEBUG API] ❌ Objet prestataire existant: " . get_class($user->getPrestataire()) . " ID: " . $user->getPrestataire()->getId());
					// L'utilisateur a déjà le rôle prestataire
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur a déjà le rôle prestataire',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			if (isset($data['delete_prestataire']) && $data['delete_prestataire']) {
				error_log("[ROLE DEBUG API] Tentative de suppression du rôle PRESTATAIRE");
				if ($user->getPrestataire()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur a le rôle prestataire, suppression...");
					$this->entityManager->remove($user->getPrestataire());
					$user->setPrestataire(null);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle prestataire supprimé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur n'a PAS le rôle prestataire!");
					// L'utilisateur n'a pas le rôle prestataire
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur n\'a pas le rôle prestataire',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			if (isset($data['create_livreur']) && $data['create_livreur']) {
				error_log("[ROLE DEBUG API] Tentative de création du rôle LIVREUR");
				if (!$user->getLivreur()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur n'a pas le rôle livreur, création...");
					$livreur = new \App\Entity\LIVREUR();
					$livreur->setCompte($user);
					$livreur->setNumeroPermis('À remplir');
					$user->setLivreur($livreur);
					$this->entityManager->persist($livreur);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle livreur créé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur a DÉJÀ le rôle livreur!");
					error_log("[ROLE DEBUG API] ❌ Objet livreur existant: " . get_class($user->getLivreur()) . " ID: " . $user->getLivreur()->getId());
					// L'utilisateur a déjà le rôle livreur
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur a déjà le rôle livreur',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			if (isset($data['delete_livreur']) && $data['delete_livreur']) {
				error_log("[ROLE DEBUG API] Tentative de suppression du rôle LIVREUR");
				if ($user->getLivreur()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur a le rôle livreur, suppression...");
					$this->entityManager->remove($user->getLivreur());
					$user->setLivreur(null);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle livreur supprimé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur n'a PAS le rôle livreur!");
					// L'utilisateur n'a pas le rôle livreur
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur n\'a pas le rôle livreur',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			if (isset($data['create_commercant']) && $data['create_commercant']) {
				error_log("[ROLE DEBUG API] Tentative de création du rôle COMMERCANT");
				if (!$user->getCommercant()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur n'a pas le rôle commercant, création...");
					$commercant = new \App\Entity\COMMERCANT();
					$commercant->setCompte($user);
					$commercant->setNomSociete('À remplir');
					$commercant->setSIREN('000000000');
					$user->setCommercant($commercant);
					$this->entityManager->persist($commercant);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle commercant créé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur a DÉJÀ le rôle commercant!");
					error_log("[ROLE DEBUG API] ❌ Objet commercant existant: " . get_class($user->getCommercant()) . " ID: " . $user->getCommercant()->getId());
					// L'utilisateur a déjà le rôle commercant
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur a déjà le rôle commercant',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			if (isset($data['delete_commercant']) && $data['delete_commercant']) {
				error_log("[ROLE DEBUG API] Tentative de suppression du rôle COMMERCANT");
				if ($user->getCommercant()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur a le rôle commercant, suppression...");
					$this->entityManager->remove($user->getCommercant());
					$user->setCommercant(null);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle commercant supprimé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur n'a PAS le rôle commercant!");
					// L'utilisateur n'a pas le rôle commercant
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur n\'a pas le rôle commercant',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			// Gestion du rôle particulier
			if (isset($data['create_particulier']) && $data['create_particulier']) {
				error_log("[ROLE DEBUG API] Tentative de création du rôle PARTICULIER");

				// 🐛 DEBUG : Ajouter des infos de debug dans la réponse
				$debugInfo = [
					'user_id' => $user->getId(),
					'user_email' => $user->getEmail(),
					'current_particulier' => $user->getParticulier(),
					'has_particulier_before' => $user->getParticulier() !== null,
					'entity_manager_open' => $this->entityManager->isOpen(),
					'in_transaction' => $this->entityManager->getConnection()->isTransactionActive()
				];

				if (!$user->getParticulier()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur n'a pas le rôle particulier, création...");

					try {
						$particulier = new \App\Entity\PARTICULIER();
						$particulier->setCompte($user);
						$user->setParticulier($particulier);

						// 🐛 DEBUG : Vérifier l'entité avant persist
						$debugInfo['particulier_created'] = true;
						$debugInfo['particulier_compte_set'] = $particulier->getCompte() !== null;
						$debugInfo['user_particulier_set'] = $user->getParticulier() !== null;

						$this->entityManager->persist($particulier);
						$debugInfo['entity_persisted'] = true;

						$hasChanges = true;
						$debugInfo['has_changes_set'] = true;

						error_log("[ROLE DEBUG API] ✅ Rôle particulier créé avec succès");

						// 🐛 DEBUG : Stocker les infos pour la réponse finale (pas de return ici)
						$roleCreationDebug = $debugInfo;
					} catch (\Exception $e) {
						$debugInfo['error'] = $e->getMessage();
						$debugInfo['error_trace'] = $e->getTraceAsString();

						return $this->json([
							'status' => 'error',
							'message' => 'Erreur lors de la création du rôle: ' . $e->getMessage(),
							'debug_info' => $debugInfo,
						], Response::HTTP_INTERNAL_SERVER_ERROR);
					}
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur a DÉJÀ le rôle particulier!");
					error_log("[ROLE DEBUG API] ❌ Objet particulier existant: " . get_class($user->getParticulier()) . " ID: " . $user->getParticulier()->getId());

					$debugInfo['has_particulier_before'] = true;
					$debugInfo['existing_particulier_id'] = $user->getParticulier()->getId();

					// L'utilisateur a déjà le rôle particulier
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur a déjà le rôle particulier',
						'debug_info' => $debugInfo,
					], Response::HTTP_BAD_REQUEST);
				}
			}

			if (isset($data['delete_particulier']) && $data['delete_particulier']) {
				error_log("[ROLE DEBUG API] Tentative de suppression du rôle PARTICULIER");
				if ($user->getParticulier()) {
					error_log("[ROLE DEBUG API] ✅ L'utilisateur a le rôle particulier, suppression...");
					$this->entityManager->remove($user->getParticulier());
					$user->setParticulier(null);
					$hasChanges = true;
					error_log("[ROLE DEBUG API] ✅ Rôle particulier supprimé avec succès");
				} else {
					error_log("[ROLE DEBUG API] ❌ L'utilisateur n'a PAS le rôle particulier!");
					// L'utilisateur n'a pas le rôle particulier
					return $this->json([
						'status' => 'error',
						'message' => 'L\'utilisateur n\'a pas le rôle particulier',
					], Response::HTTP_BAD_REQUEST);
				}
			}

			// État final des rôles après modifications
			$finalRoles = [
				'particulier' => $user->getParticulier() !== null,
				'prestataire' => $user->getPrestataire() !== null,
				'livreur' => $user->getLivreur() !== null,
				'commercant' => $user->getCommercant() !== null,
				'admin' => $user->getAdmin() !== null
			];
			error_log("[ROLE DEBUG API] État final des rôles: " . json_encode($finalRoles));
			error_log("[ROLE DEBUG API] Has changes: " . ($hasChanges ? 'OUI' : 'NON'));
			error_log("=== [ROLE DEBUG API] Fin gestion des rôles ===");
			// ==================== DÉBUGAGE RÔLES - FIN ====================

			// Update particulier specific data if provided
			if (isset($data['particulier'])) {
				// Ensure user has a PARTICULIER entity (create if doesn't exist)
				if (!$user->getParticulier()) {
					$particulier = new \App\Entity\PARTICULIER();
					$particulier->setCompte($user);
					$user->setParticulier($particulier);
					$this->entityManager->persist($particulier);
					$hasChanges = true;
				}

				$particulier = $user->getParticulier();

				if (isset($data['particulier']['ville_habituelle'])) {
					$newVille = $data['particulier']['ville_habituelle'];
					if ($newVille !== $particulier->getVilleHabituelle()) {
						$particulier->setVilleHabituelle($newVille);
						$hasChanges = true;
					}
				}

				if (isset($data['particulier']['code_postal'])) {
					$newCodePostal = $data['particulier']['code_postal'];
					if ($newCodePostal !== $particulier->getCodePostal()) {
						$particulier->setCodePostal($newCodePostal);
						$hasChanges = true;
					}
				}
			}

			if ($hasChanges) {
				$this->entityManager->flush();

				// Store new data for logging
				$newData = [
					'email' => $user->getEmail(),
					'nom' => $user->getNom(),
					'prenom' => $user->getPrenom(),
					'date_naissance' => $user->getDateNaissance()?->format('Y-m-d')
				];

				if ($user->getParticulier()) {
					$newData['particulier'] = [
						'ville_habituelle' => $user->getParticulier()->getVilleHabituelle(),
						'code_postal' => $user->getParticulier()->getCodePostal()
					];
				}

				// Log the update
				$this->apiLogger->logUpdate('USERS', $user->getId(), $user, $oldData, $newData);

				// 🐛 DEBUG : Inclure les infos de debug dans la réponse finale
				$response = [
					'status' => 'success',
					'message' => 'User updated successfully',
					'data' => $user,
				];

				// Ajouter debug info si disponible
				if (isset($roleCreationDebug)) {
					$response['debug_info'] = $roleCreationDebug;
					$response['debug_info']['final_flush_executed'] = true;
				}

				return $this->json($response, Response::HTTP_OK, [], ['groups' => 'user:read']);
			} else {
				return $this->json([
					'status' => 'success',
					'message' => 'No changes detected',
					'data' => $user,
				], Response::HTTP_OK, [], ['groups' => 'user:read']);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating user: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_users_delete', methods: ['DELETE'])]
	public function delete(int $id): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Store data for logging before deletion
		$deletedData = [
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
			'date_creation_compte' => $user->getDateCreationCompte()?->format('Y-m-d H:i:s')
		];

		try {
			// Log the deletion before actually deleting
			$this->apiLogger->logDelete('USERS', $user->getId(), $user, $deletedData);

			$this->entityManager->remove($user);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'User deleted successfully',
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error deleting user: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🏠 NOUVELLE ROUTE : Ajouter le rôle Particulier avec les données requises
	 */
	#[Route('/{id}/add-particulier', name: 'api_users_add_particulier', methods: ['POST'])]
	public function addParticulier(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé',
			], Response::HTTP_NOT_FOUND);
		}

		// 🔄 NOUVELLE LOGIQUE : Chercher d'abord une entité supprimée pour la réactiver
		error_log("🔄 [ADD PARTICULIER REACTIVATION] Recherche d'entité supprimée pour user ID: {$id}");

		// Chercher une entité PARTICULIER supprimée
		$particulierSupprime = $this->entityManager->getRepository(\App\Entity\PARTICULIER::class)
			->createQueryBuilder('p')
			->where('p.compte = :user')
			->andWhere('p.status = :status')
			->setParameter('user', $user)
			->setParameter('status', 'supprimé')
			->getQuery()
			->getOneOrNullResult();

		if ($particulierSupprime) {
			// 🔄 RÉACTIVATION : Une entité supprimée existe, la réactiver
			error_log("🔄 [ADD PARTICULIER REACTIVATION] ✅ Entité supprimée trouvée ID: " . $particulierSupprime->getId() . ", réactivation...");

			try {
				// Log avant réactivation
				$this->apiLogger->logUpdate(
					'PARTICULIER',
					$particulierSupprime->getId(),
					$user,
					['status' => 'supprimé', 'action' => 'AVANT_REACTIVATION'],
					['status' => 'active', 'action' => 'REACTIVATION', 'reactivated_by' => 'ADMIN_DASHBOARD']
				);

				// Réactiver l'entité
				$particulierSupprime->setStatus('active');
				$user->setParticulier($particulierSupprime);
				$this->entityManager->flush();

				error_log("🔄 [ADD PARTICULIER REACTIVATION] ✅ Rôle particulier réactivé avec succès");

				return $this->json([
					'status' => 'success',
					'message' => 'Rôle Particulier réactivé avec succès',
					'data' => [
						'particulier_id' => $particulierSupprime->getId(),
						'ville_habituelle' => $particulierSupprime->getVilleHabituelle(),
						'code_postal' => $particulierSupprime->getCodePostal(),
						'action' => 'reactivated',
						'user' => $user
					]
				], Response::HTTP_OK, [], ['groups' => 'user:read']);
			} catch (\Exception $e) {
				error_log("🔄 [ADD PARTICULIER REACTIVATION] ❌ ERREUR réactivation: " . $e->getMessage());
				return $this->json([
					'status' => 'error',
					'message' => 'Erreur lors de la réactivation du rôle: ' . $e->getMessage(),
				], Response::HTTP_INTERNAL_SERVER_ERROR);
			}
		}

		// Vérifier si l'utilisateur a déjà le rôle particulier actif
		if ($user->getParticulier() !== null && ($user->getParticulier()->getStatus() === 'active' || $user->getParticulier()->getStatus() === null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur a déjà le rôle Particulier actif',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$data = json_decode($request->getContent(), true);

			if (!isset($data['ville_habituelle']) || !isset($data['code_postal'])) {
				return $this->json([
					'status' => 'error',
					'message' => 'Les champs ville_habituelle et code_postal sont obligatoires',
				], Response::HTTP_BAD_REQUEST);
			}

			$villeHabituelle = trim($data['ville_habituelle']);
			$codePostal = trim($data['code_postal']);

			// Validation des données
			if (empty($villeHabituelle)) {
				return $this->json([
					'status' => 'error',
					'message' => 'La ville habituelle ne peut pas être vide',
				], Response::HTTP_BAD_REQUEST);
			}

			if (!preg_match('/^[0-9]{5}$/', $codePostal)) {
				return $this->json([
					'status' => 'error',
					'message' => 'Le code postal doit contenir exactement 5 chiffres',
				], Response::HTTP_BAD_REQUEST);
			}

			// 🆕 CRÉATION : Aucune entité trouvée, créer une nouvelle
			error_log("🆕 [ADD PARTICULIER NEW] Début création nouveau rôle particulier pour user ID: {$id}");
			error_log("🆕 [ADD PARTICULIER NEW] Données reçues: " . json_encode($data));

			// Créer l'entité PARTICULIER
			$particulier = new \App\Entity\PARTICULIER();
			$particulier->setCompte($user);
			$particulier->setVilleHabituelle($villeHabituelle);
			$particulier->setCodePostal($codePostal);
			$particulier->setStatus('active'); // Status explicite

			// Assigner la relation dans les deux sens
			$user->setParticulier($particulier);

			// Persister et flush
			$this->entityManager->persist($particulier);
			$this->entityManager->flush();

			error_log("🆕 [ADD PARTICULIER NEW] Entité PARTICULIER créée avec succès ID: " . $particulier->getId());

			// Logging de l'action
			$this->apiLogger->logCreate('PARTICULIER', $particulier->getId(), $user, [
				'compte_id' => $user->getId(),
				'ville_habituelle' => $villeHabituelle,
				'code_postal' => $codePostal,
				'status' => 'active',
				'created_by' => 'ADMIN_DASHBOARD'
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Particulier créé avec succès',
				'data' => [
					'particulier_id' => $particulier->getId(),
					'ville_habituelle' => $particulier->getVilleHabituelle(),
					'code_postal' => $particulier->getCodePostal(),
					'action' => 'created',
					'user' => $user
				]
			], Response::HTTP_CREATED, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🏠 [ADD PARTICULIER API] ERREUR: " . $e->getMessage());
			error_log("🏠 [ADD PARTICULIER API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création du rôle Particulier: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 💼 NOUVELLE ROUTE : Ajouter le rôle Prestataire 
	 */
	#[Route('/{id}/add-prestataire', name: 'api_users_add_prestataire', methods: ['POST'])]
	public function addPrestataire(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé',
			], Response::HTTP_NOT_FOUND);
		}

		// 🔄 NOUVELLE LOGIQUE : Chercher d'abord une entité supprimée pour la réactiver
		error_log("🔄 [ADD PRESTATAIRE REACTIVATION] Recherche d'entité supprimée pour user ID: {$id}");

		// Chercher une entité PRESTATAIRE supprimée
		$prestataireSupprime = $this->entityManager->getRepository(\App\Entity\PRESTATAIRE::class)
			->createQueryBuilder('p')
			->where('p.compte = :user')
			->andWhere('p.status = :status')
			->setParameter('user', $user)
			->setParameter('status', 'supprimé')
			->getQuery()
			->getOneOrNullResult();

		if ($prestataireSupprime) {
			// 🔄 RÉACTIVATION : Une entité supprimée existe, la réactiver
			error_log("🔄 [ADD PRESTATAIRE REACTIVATION] ✅ Entité supprimée trouvée ID: " . $prestataireSupprime->getId() . ", réactivation...");

			try {
				// Log avant réactivation
				$this->apiLogger->logUpdate(
					'PRESTATAIRE',
					$prestataireSupprime->getId(),
					$user,
					['status' => 'supprimé', 'action' => 'AVANT_REACTIVATION'],
					['status' => 'active', 'action' => 'REACTIVATION', 'reactivated_by' => 'ADMIN_DASHBOARD']
				);

				// Réactiver l'entité
				$prestataireSupprime->setStatus('active');
				$user->setPrestataire($prestataireSupprime);
				$this->entityManager->flush();

				error_log("🔄 [ADD PRESTATAIRE REACTIVATION] ✅ Rôle prestataire réactivé avec succès");

				return $this->json([
					'status' => 'success',
					'message' => 'Rôle Prestataire réactivé avec succès',
					'data' => [
						'user_id' => $user->getId(),
						'prestataire_id' => $prestataireSupprime->getId(),
						'note_moyenne' => $prestataireSupprime->getNoteMoyenne(),
						'action' => 'reactivated'
					]
				], Response::HTTP_OK);
			} catch (\Exception $e) {
				error_log("🔄 [ADD PRESTATAIRE REACTIVATION] ❌ ERREUR réactivation: " . $e->getMessage());
				return $this->json([
					'status' => 'error',
					'message' => 'Erreur lors de la réactivation du rôle: ' . $e->getMessage(),
				], Response::HTTP_INTERNAL_SERVER_ERROR);
			}
		}

		// Vérifier si l'utilisateur a déjà le rôle prestataire actif
		if ($user->getPrestataire() !== null && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur a déjà le rôle Prestataire actif',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// 🆕 CRÉATION : Aucune entité trouvée, créer une nouvelle
			error_log("🆕 [ADD PRESTATAIRE NEW] Début création nouveau rôle prestataire pour user ID: {$id}");

			// Créer la nouvelle entité PRESTATAIRE
			$prestataire = new \App\Entity\PRESTATAIRE();
			$prestataire->setCompte($user);
			$prestataire->setStatus('active'); // Status explicite
			// Note moyenne nullable, on laisse null pour commencer

			// Assigner le rôle à l'utilisateur
			$user->setPrestataire($prestataire);

			// Persister en base
			$this->entityManager->persist($prestataire);
			$this->entityManager->flush();

			error_log("🆕 [ADD PRESTATAIRE NEW] Entité PRESTATAIRE créée avec succès ID: " . $prestataire->getId());

			// Logging de l'action
			$this->apiLogger->logCreate('PRESTATAIRE', $prestataire->getId(), $user, [
				'compte_id' => $user->getId(),
				'note_moyenne' => null,
				'status' => 'active',
				'created_by' => 'ADMIN_DASHBOARD'
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Prestataire créé avec succès',
				'data' => [
					'user_id' => $user->getId(),
					'prestataire_id' => $prestataire->getId(),
					'note_moyenne' => $prestataire->getNoteMoyenne(),
					'action' => 'created'
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création du rôle Prestataire: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🚚 NOUVELLE ROUTE : Ajouter le rôle Livreur avec numéro de permis
	 */
	#[Route('/{id}/add-livreur', name: 'api_users_add_livreur', methods: ['POST'])]
	public function addLivreur(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// 🔄 NOUVELLE LOGIQUE : Chercher d'abord une entité supprimée pour la réactiver
		error_log("🔄 [ADD LIVREUR REACTIVATION] Recherche d'entité supprimée pour user ID: {$id}");

		// Chercher une entité LIVREUR supprimée
		$livreurSupprime = $this->entityManager->getRepository(\App\Entity\LIVREUR::class)
			->createQueryBuilder('l')
			->where('l.compte = :user')
			->andWhere('l.status = :status')
			->setParameter('user', $user)
			->setParameter('status', 'supprimé')
			->getQuery()
			->getOneOrNullResult();

		if ($livreurSupprime) {
			// 🔄 RÉACTIVATION : Une entité supprimée existe, la réactiver
			error_log("🔄 [ADD LIVREUR REACTIVATION] ✅ Entité supprimée trouvée ID: " . $livreurSupprime->getId() . ", réactivation...");

			try {
				// Log avant réactivation
				$this->apiLogger->logUpdate(
					'LIVREUR',
					$livreurSupprime->getId(),
					$user,
					['status' => 'supprimé', 'action' => 'AVANT_REACTIVATION'],
					['status' => 'active', 'action' => 'REACTIVATION', 'reactivated_by' => 'ADMIN_DASHBOARD']
				);

				// Réactiver l'entité
				$livreurSupprime->setStatus('active');
				$user->setLivreur($livreurSupprime);
				$this->entityManager->flush();

				error_log("🔄 [ADD LIVREUR REACTIVATION] ✅ Rôle livreur réactivé avec succès");

				return $this->json([
					'status' => 'success',
					'message' => 'Rôle Livreur réactivé avec succès',
					'data' => [
						'livreur_id' => $livreurSupprime->getId(),
						'numero_permis' => $livreurSupprime->getNumeroPermis(),
						'note_moyenne' => $livreurSupprime->getNoteMoyenne(),
						'action' => 'reactivated',
						'user' => $user
					]
				], Response::HTTP_OK, [], ['groups' => 'user:read']);
			} catch (\Exception $e) {
				error_log("🔄 [ADD LIVREUR REACTIVATION] ❌ ERREUR réactivation: " . $e->getMessage());
				return $this->json([
					'status' => 'error',
					'message' => 'Erreur lors de la réactivation du rôle: ' . $e->getMessage(),
				], Response::HTTP_INTERNAL_SERVER_ERROR);
			}
		}

		// Vérifier que l'utilisateur n'a pas déjà le rôle actif
		if ($user->getLivreur() && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur a déjà le rôle Livreur actif',
			], Response::HTTP_BAD_REQUEST);
		}

		// Récupérer et valider les données
		$data = json_decode($request->getContent(), true);
		$numeroPermis = trim($data['numero_permis'] ?? '');

		// Validation
		if (empty($numeroPermis)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le numéro de permis est obligatoire',
			], Response::HTTP_BAD_REQUEST);
		}

		if (strlen($numeroPermis) > 30) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le numéro de permis ne peut pas dépasser 30 caractères',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// 🆕 CRÉATION : Aucune entité trouvée, créer une nouvelle
			error_log("🆕 [ADD LIVREUR NEW] Début création nouveau rôle livreur pour user ID: {$id}");
			error_log("🆕 [ADD LIVREUR NEW] Numéro de permis: " . $numeroPermis);

			// Créer l'entité LIVREUR
			$livreur = new \App\Entity\LIVREUR();
			$livreur->setCompte($user);
			$livreur->setNumeroPermis($numeroPermis);
			$livreur->setNoteMoyenne(null); // Pas de note au début
			$livreur->setStatus('active'); // Status explicite

			// Assigner à l'utilisateur
			$user->setLivreur($livreur);

			// Persister
			$this->entityManager->persist($livreur);
			$this->entityManager->flush();

			error_log("🆕 [ADD LIVREUR NEW] Entité LIVREUR créée avec succès ID: " . $livreur->getId());

			// Logging de l'action
			$this->apiLogger->logCreate('LIVREUR', $livreur->getId(), $user, [
				'compte_id' => $user->getId(),
				'numero_permis' => $numeroPermis,
				'status' => 'active',
				'created_by' => 'ADMIN_DASHBOARD'
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Livreur créé avec succès',
				'data' => [
					'livreur_id' => $livreur->getId(),
					'numero_permis' => $livreur->getNumeroPermis(),
					'note_moyenne' => $livreur->getNoteMoyenne(),
					'action' => 'created',
					'user' => $user
				]
			], Response::HTTP_CREATED, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🚚 [ADD LIVREUR API] ERREUR: " . $e->getMessage());
			error_log("🚚 [ADD LIVREUR API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création du rôle Livreur: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🏪 NOUVELLE ROUTE : Ajouter le rôle Commerçant avec nom société et SIREN
	 */
	#[Route('/{id}/add-commercant', name: 'api_users_add_commercant', methods: ['POST'])]
	public function addCommercant(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// 🔄 NOUVELLE LOGIQUE : Chercher d'abord une entité supprimée pour la réactiver
		error_log("🔄 [ADD COMMERCANT REACTIVATION] Recherche d'entité supprimée pour user ID: {$id}");

		// Chercher une entité COMMERCANT supprimée
		$commercantSupprime = $this->entityManager->getRepository(\App\Entity\COMMERCANT::class)
			->createQueryBuilder('c')
			->where('c.compte = :user')
			->andWhere('c.status = :status')
			->setParameter('user', $user)
			->setParameter('status', 'supprimé')
			->getQuery()
			->getOneOrNullResult();

		if ($commercantSupprime) {
			// 🔄 RÉACTIVATION : Une entité supprimée existe, la réactiver
			error_log("🔄 [ADD COMMERCANT REACTIVATION] ✅ Entité supprimée trouvée ID: " . $commercantSupprime->getId() . ", réactivation...");

			try {
				// Log avant réactivation
				$this->apiLogger->logUpdate(
					'COMMERCANT',
					$commercantSupprime->getId(),
					$user,
					['status' => 'supprimé', 'action' => 'AVANT_REACTIVATION'],
					['status' => 'active', 'action' => 'REACTIVATION', 'reactivated_by' => 'ADMIN_DASHBOARD']
				);

				// Réactiver l'entité
				$commercantSupprime->setStatus('active');
				$user->setCommercant($commercantSupprime);
				$this->entityManager->flush();

				error_log("🔄 [ADD COMMERCANT REACTIVATION] ✅ Rôle commercant réactivé avec succès");

				return $this->json([
					'status' => 'success',
					'message' => 'Rôle Commerçant réactivé avec succès',
					'data' => [
						'commercant_id' => $commercantSupprime->getId(),
						'nom_societe' => $commercantSupprime->getNomSociete(),
						'siren' => $commercantSupprime->getSIREN(),
						'action' => 'reactivated',
						'user' => $user
					]
				], Response::HTTP_OK, [], ['groups' => 'user:read']);
			} catch (\Exception $e) {
				error_log("🔄 [ADD COMMERCANT REACTIVATION] ❌ ERREUR réactivation: " . $e->getMessage());
				return $this->json([
					'status' => 'error',
					'message' => 'Erreur lors de la réactivation du rôle: ' . $e->getMessage(),
				], Response::HTTP_INTERNAL_SERVER_ERROR);
			}
		}

		// Vérifier que l'utilisateur n'a pas déjà le rôle actif
		if ($user->getCommercant() && ($user->getCommercant()->getStatus() === 'active' || $user->getCommercant()->getStatus() === null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur a déjà le rôle Commerçant actif',
			], Response::HTTP_BAD_REQUEST);
		}

		// Récupérer et valider les données
		$data = json_decode($request->getContent(), true);
		$nomSociete = trim($data['nom_societe'] ?? '');
		$siren = trim($data['siren'] ?? '');

		// Validation
		if (empty($nomSociete) || empty($siren)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le nom de société et le SIREN sont obligatoires',
			], Response::HTTP_BAD_REQUEST);
		}

		if (!preg_match('/^[0-9]{9}$/', $siren)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le SIREN doit contenir exactement 9 chiffres',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// 🆕 CRÉATION : Aucune entité trouvée, créer une nouvelle
			error_log("🆕 [ADD COMMERCANT NEW] Début création nouveau rôle commercant pour user ID: {$id}");
			error_log("🆕 [ADD COMMERCANT NEW] Nom société: " . $nomSociete);
			error_log("🆕 [ADD COMMERCANT NEW] SIREN: " . $siren);

			// Créer l'entité COMMERCANT
			$commercant = new \App\Entity\COMMERCANT();
			$commercant->setCompte($user);
			$commercant->setNomSociete($nomSociete);
			$commercant->setSIREN($siren);
			$commercant->setStatus('active'); // Status explicite

			// Assigner à l'utilisateur
			$user->setCommercant($commercant);

			// Persister
			$this->entityManager->persist($commercant);
			$this->entityManager->flush();

			error_log("🆕 [ADD COMMERCANT NEW] Entité COMMERCANT créée avec succès ID: " . $commercant->getId());

			// Logging de l'action
			$this->apiLogger->logCreate('COMMERCANT', $commercant->getId(), $user, [
				'compte_id' => $user->getId(),
				'nom_societe' => $nomSociete,
				'siren' => $siren,
				'status' => 'active',
				'created_by' => 'ADMIN_DASHBOARD'
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Commerçant créé avec succès',
				'data' => [
					'commercant_id' => $commercant->getId(),
					'nom_societe' => $commercant->getNomSociete(),
					'siren' => $commercant->getSIREN(),
					'action' => 'created',
					'user' => $user
				]
			], Response::HTTP_CREATED, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🏪 [ADD COMMERCANT API] ERREUR: " . $e->getMessage());
			error_log("🏪 [ADD COMMERCANT API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création du rôle Commerçant: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🗑️ NOUVELLE ROUTE : Supprimer le rôle Particulier
	 */
	#[Route('/{id}/remove-particulier', name: 'api_users_remove_particulier', methods: ['DELETE'])]
	public function removeParticulier(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur a bien le rôle ET qu'il est actif (null = legacy active)
		if (!$user->getParticulier() || ($user->getParticulier()->getStatus() !== 'active' && $user->getParticulier()->getStatus() !== null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur n\'a pas le rôle Particulier actif',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$particulierId = $user->getParticulier()->getId();
			$particulierData = [
				'id' => $particulierId,
				'ville_habituelle' => $user->getParticulier()->getVilleHabituelle(),
				'code_postal' => $user->getParticulier()->getCodePostal(),
				'status_before' => $user->getParticulier()->getStatus(),
				'status_after' => 'supprimé'
			];

			error_log("🗑️ [REMOVE PARTICULIER API] Désactivation du rôle Particulier ID: " . $particulierId . " pour l'utilisateur ID: " . $user->getId());

			// 🔄 NOUVEAU : Changer le statut à "supprimé" au lieu de supprimer l'entité
			$user->getParticulier()->setStatus('supprimé');
			$this->entityManager->flush();

			// 🧹 RECHARGEMENT SPÉCIFIQUE : Recharger l'utilisateur depuis la DB pour refléter les changements
			$this->entityManager->refresh($user);

			error_log("🗑️ [REMOVE PARTICULIER API] Rôle Particulier désactivé avec succès (statut: supprimé)");

			// Logging de l'action
			$this->apiLogger->logDelete('PARTICULIER', $particulierId, $user, $particulierData);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Particulier désactivé avec succès',
				'data' => [
					'deactivated_particulier_id' => $particulierId,
					'new_status' => 'supprimé',
					'user' => $user
				]
			], Response::HTTP_OK, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🗑️ [REMOVE PARTICULIER API] ERREUR: " . $e->getMessage());
			error_log("🗑️ [REMOVE PARTICULIER API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression du rôle Particulier: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🗑️ NOUVELLE ROUTE : Supprimer le rôle Prestataire
	 */
	#[Route('/{id}/remove-prestataire', name: 'api_users_remove_prestataire', methods: ['DELETE'])]
	public function removePrestataire(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur a bien le rôle ET qu'il est actif (null = legacy active)
		if (!$user->getPrestataire() || ($user->getPrestataire()->getStatus() !== 'active' && $user->getPrestataire()->getStatus() !== null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur n\'a pas le rôle Prestataire actif',
			], Response::HTTP_BAD_REQUEST);
		}

		// 🚨 VÉRIFICATION CRITIQUE : Vérifier s'il y a des prestations liées à ce prestataire
		$prestations = $this->entityManager->getRepository(\App\Entity\PRESTATIONS::class)
			->findBy(['id_prestataire' => $user->getPrestataire()]);

		if (count($prestations) > 0) {
			error_log("🚨 [REMOVE PRESTATAIRE API] Suppression impossible - " . count($prestations) . " prestations liées au prestataire ID: " . $user->getPrestataire()->getId());
			return $this->json([
				'status' => 'error',
				'message' => 'Impossible de supprimer le rôle Prestataire : ' . count($prestations) . ' prestation(s) sont liées à ce prestataire. Supprimez ou réassignez d\'abord les prestations.',
				'data' => [
					'prestations_count' => count($prestations),
					'prestations_ids' => array_map(fn($p) => $p->getId(), $prestations)
				]
			], Response::HTTP_CONFLICT);
		}

		try {
			$prestataireId = $user->getPrestataire()->getId();
			$prestataireData = [
				'id' => $prestataireId,
				'note_moyenne' => $user->getPrestataire()->getNoteMoyenne(),
				'status_before' => $user->getPrestataire()->getStatus(),
				'status_after' => 'supprimé'
			];

			error_log("🗑️ [REMOVE PRESTATAIRE API] Désactivation du rôle Prestataire ID: " . $prestataireId . " pour l'utilisateur ID: " . $user->getId());

			// 🔄 NOUVEAU : Changer le statut à "supprimé" au lieu de supprimer l'entité
			$user->getPrestataire()->setStatus('supprimé');
			$this->entityManager->flush();

			// 🧹 RECHARGEMENT SPÉCIFIQUE : Recharger l'utilisateur depuis la DB pour refléter les changements
			$this->entityManager->refresh($user);

			error_log("🗑️ [REMOVE PRESTATAIRE API] Rôle Prestataire désactivé avec succès (statut: supprimé)");

			// Logging de l'action
			$this->apiLogger->logDelete('PRESTATAIRE', $prestataireId, $user, $prestataireData);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Prestataire désactivé avec succès',
				'data' => [
					'deactivated_prestataire_id' => $prestataireId,
					'new_status' => 'supprimé',
					'user' => $user
				]
			], Response::HTTP_OK, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🗑️ [REMOVE PRESTATAIRE API] ERREUR: " . $e->getMessage());
			error_log("🗑️ [REMOVE PRESTATAIRE API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression du rôle Prestataire: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🗑️ NOUVELLE ROUTE : Supprimer le rôle Livreur
	 */
	#[Route('/{id}/remove-livreur', name: 'api_users_remove_livreur', methods: ['DELETE'])]
	public function removeLivreur(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur a bien le rôle ET qu'il est actif (null = legacy active)
		if (!$user->getLivreur() || ($user->getLivreur()->getStatus() !== 'active' && $user->getLivreur()->getStatus() !== null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur n\'a pas le rôle Livreur actif',
			], Response::HTTP_BAD_REQUEST);
		}

		// 🚨 VÉRIFICATION CRITIQUE : Vérifier s'il y a des livraisons liées à ce livreur
		$livraisons = $this->entityManager->getRepository(\App\Entity\LIVRAISONS::class)
			->findBy(['livreur' => $user->getLivreur()]);

		if (count($livraisons) > 0) {
			error_log("🚨 [REMOVE LIVREUR API] Suppression impossible - " . count($livraisons) . " livraisons liées au livreur ID: " . $user->getLivreur()->getId());
			return $this->json([
				'status' => 'error',
				'message' => 'Impossible de supprimer le rôle Livreur : ' . count($livraisons) . ' livraison(s) sont liées à ce livreur. Supprimez ou réassignez d\'abord les livraisons.',
				'data' => [
					'livraisons_count' => count($livraisons),
					'livraisons_ids' => array_map(fn($l) => $l->getId(), $livraisons)
				]
			], Response::HTTP_CONFLICT);
		}

		try {
			$livreurId = $user->getLivreur()->getId();
			$livreurData = [
				'id' => $livreurId,
				'numero_permis' => $user->getLivreur()->getNumeroPermis(),
				'note_moyenne' => $user->getLivreur()->getNoteMoyenne(),
				'status_before' => $user->getLivreur()->getStatus(),
				'status_after' => 'supprimé'
			];

			error_log("🗑️ [REMOVE LIVREUR API] Désactivation du rôle Livreur ID: " . $livreurId . " pour l'utilisateur ID: " . $user->getId());

			// 🔄 NOUVEAU : Changer le statut à "supprimé" au lieu de supprimer l'entité
			$user->getLivreur()->setStatus('supprimé');
			$this->entityManager->flush();

			// 🧹 RECHARGEMENT SPÉCIFIQUE : Recharger l'utilisateur depuis la DB pour refléter les changements
			$this->entityManager->refresh($user);

			error_log("🗑️ [REMOVE LIVREUR API] Rôle Livreur désactivé avec succès (statut: supprimé)");

			// Logging de l'action
			$this->apiLogger->logDelete('LIVREUR', $livreurId, $user, $livreurData);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Livreur désactivé avec succès',
				'data' => [
					'deactivated_livreur_id' => $livreurId,
					'new_status' => 'supprimé',
					'user' => $user
				]
			], Response::HTTP_OK, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🗑️ [REMOVE LIVREUR API] ERREUR: " . $e->getMessage());
			error_log("🗑️ [REMOVE LIVREUR API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression du rôle Livreur: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🗑️ NOUVELLE ROUTE : Supprimer le rôle Commerçant
	 */
	#[Route('/{id}/remove-commercant', name: 'api_users_remove_commercant', methods: ['DELETE'])]
	public function removeCommercant(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur a bien le rôle ET qu'il est actif (null = legacy active)
		if (!$user->getCommercant() || ($user->getCommercant()->getStatus() !== 'active' && $user->getCommercant()->getStatus() !== null)) {
			return $this->json([
				'status' => 'error',
				'message' => 'L\'utilisateur n\'a pas le rôle Commerçant actif',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$commercantId = $user->getCommercant()->getId();
			$commercantData = [
				'id' => $commercantId,
				'nom_societe' => $user->getCommercant()->getNomSociete(),
				'siren' => $user->getCommercant()->getSIREN(),
				'status_before' => $user->getCommercant()->getStatus(),
				'status_after' => 'supprimé'
			];

			error_log("🗑️ [REMOVE COMMERCANT API] Désactivation du rôle Commerçant ID: " . $commercantId . " pour l'utilisateur ID: " . $user->getId());

			// 🔄 NOUVEAU : Changer le statut à "supprimé" au lieu de supprimer l'entité
			$user->getCommercant()->setStatus('supprimé');
			$this->entityManager->flush();

			// 🧹 RECHARGEMENT SPÉCIFIQUE : Recharger l'utilisateur depuis la DB pour refléter les changements
			$this->entityManager->refresh($user);

			error_log("🗑️ [REMOVE COMMERCANT API] Rôle Commerçant désactivé avec succès (statut: supprimé)");

			// Logging de l'action
			$this->apiLogger->logDelete('COMMERCANT', $commercantId, $user, $commercantData);

			return $this->json([
				'status' => 'success',
				'message' => 'Rôle Commerçant désactivé avec succès',
				'data' => [
					'deactivated_commercant_id' => $commercantId,
					'new_status' => 'supprimé',
					'user' => $user
				]
			], Response::HTTP_OK, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			error_log("🗑️ [REMOVE COMMERCANT API] ERREUR: " . $e->getMessage());
			error_log("🗑️ [REMOVE COMMERCANT API] STACK TRACE: " . $e->getTraceAsString());

			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression du rôle Commerçant: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/stats', name: 'api_users_stats', methods: ['GET'])]
	public function getStats(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		try {
			$qb = $this->entityManager->createQueryBuilder();

			// Compter les lieux créés par l'utilisateur
			$totalLieux = $qb->select('COUNT(l.id)')
				->from('App\Entity\LIEUXCONNU', 'l')
				->where('l.compte_submit = :user')
				->setParameter('user', $user)
				->getQuery()
				->getSingleScalarResult();

			// Compter les types de prestations créés par l'utilisateur
			$totalTypes = $qb->select('COUNT(tp.id)')
				->from('App\Entity\TYPESPRESTATION', 'tp')
				->where('tp.compte_submit = :user')
				->setParameter('user', $user)
				->getQuery()
				->getSingleScalarResult();

			// Compter les colis créés par l'utilisateur
			$totalColis = $qb->select('COUNT(c.id)')
				->from('App\Entity\COLIS', 'c')
				->where('c.compte_submit = :user')
				->setParameter('user', $user)
				->getQuery()
				->getSingleScalarResult();

			// Compter les annonces créées par l'utilisateur
			$totalAnnonces = $qb->select('COUNT(a.id)')
				->from('App\Entity\ANNONCES', 'a')
				->where('a.auteur = :user')
				->setParameter('user', $user)
				->getQuery()
				->getSingleScalarResult();

			return $this->json([
				'status' => 'success',
				'data' => [
					'total_lieux' => (int)$totalLieux,
					'total_types' => (int)$totalTypes,
					'total_colis' => (int)$totalColis,
					'total_annonces' => (int)$totalAnnonces,
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des statistiques : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
