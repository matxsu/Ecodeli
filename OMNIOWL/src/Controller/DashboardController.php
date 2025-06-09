<?php

namespace App\Controller;

use App\Entity\COMPTE;
use App\Entity\PARTICULIER;
use App\Repository\COMPTERepository;
use App\Service\ApiLoggerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private COMPTERepository $compteRepository;
	private ApiLoggerService $apiLogger;

	public function __construct(
		EntityManagerInterface $entityManager,
		COMPTERepository $compteRepository,
		ApiLoggerService $apiLogger
	) {
		$this->entityManager = $entityManager;
		$this->compteRepository = $compteRepository;
		$this->apiLogger = $apiLogger;
	}

	#[Route('/selection', name: 'dashboard_selection')]
	public function selection(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Déterminer les dashboards disponibles
		$availableDashboards = [
			'particulier' => $user->getParticulier() !== null,
			'livreur' => $user->getLivreur() !== null,
			'prestataire' => $user->getPrestataire() !== null,
			'commercant' => $user->getCommercant() !== null,
			'admin' => $user->getAdmin() !== null
		];

		// Si aucun type spécifique, par défaut particulier
		if (!array_filter($availableDashboards)) {
			$availableDashboards['particulier'] = true;
		}

		$availableTypes = array_keys(array_filter($availableDashboards));

		return $this->render('dashboard/selection.html.twig', [
			'user' => $user,
			'available_dashboards' => $availableDashboards,
			'available_types' => $availableTypes,
		]);
	}

	#[Route('/particulier', name: 'dashboard_particulier')]
	public function particulier(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// S'assurer que l'utilisateur a une entité PARTICULIER
		if (!$user->getParticulier()) {
			$particulier = new PARTICULIER();
			$particulier->setCompte($user);
			$user->setParticulier($particulier);
			$this->entityManager->persist($particulier);
			$this->entityManager->flush();
		}

		// Calculer le nombre de jours depuis la création du compte
		$memberSince = $user->getDateCreationCompte() ?
			$user->getDateCreationCompte()->diff(new \DateTime())->days : 0;

		return $this->render('dashboard/particulier.html.twig', [
			'user' => $user,
			'particulier' => $user->getParticulier(),
			'member_since' => $memberSince,
		]);
	}

	#[Route('/particulier/profile/update', name: 'dashboard_particulier_update_profile', methods: ['POST'])]
	public function updateParticulierProfile(Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Récupérer les données du formulaire
		$email = $request->request->get('email');
		$nom = $request->request->get('nom');
		$prenom = $request->request->get('prenom');
		$dateNaissance = $request->request->get('date_naissance');
		$villeHabituelle = $request->request->get('ville_habituelle');
		$codePostal = $request->request->get('code_postal');

		// Valider les données requises
		if (empty($email) || empty($nom) || empty($prenom) || empty($dateNaissance)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Tous les champs obligatoires doivent être remplis'
			], Response::HTTP_BAD_REQUEST);
		}

		// Stocker les anciennes données pour le logging
		$oldData = [
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'date_naissance' => $user->getDateNaissance()?->format('Y-m-d')
		];

		try {
			$hasChanges = false;

			// Mettre à jour les données de base
			if ($email !== $user->getEmail()) {
				// Vérifier que l'email n'est pas déjà utilisé
				$existingUser = $this->compteRepository->findOneBy(['email' => $email]);
				if ($existingUser && $existingUser->getId() !== $user->getId()) {
					return $this->json([
						'status' => 'error',
						'message' => 'Cet email est déjà utilisé par un autre compte'
					], Response::HTTP_CONFLICT);
				}
				$user->setEmail($email);
				$hasChanges = true;
			}

			if ($nom !== $user->getNom()) {
				$user->setNom($nom);
				$hasChanges = true;
			}

			if ($prenom !== $user->getPrenom()) {
				$user->setPrenom($prenom);
				$hasChanges = true;
			}

			$newDate = new \DateTime($dateNaissance);
			if ($newDate != $user->getDateNaissance()) {
				$user->setDateNaissance($newDate);
				$hasChanges = true;
			}

			// S'assurer que l'utilisateur a une entité PARTICULIER
			if (!$user->getParticulier()) {
				$particulier = new PARTICULIER();
				$particulier->setCompte($user);
				$user->setParticulier($particulier);
				$this->entityManager->persist($particulier);
				$hasChanges = true;
			}

			$particulier = $user->getParticulier();

			// Mettre à jour les données du particulier
			if ($villeHabituelle !== $particulier->getVilleHabituelle()) {
				$particulier->setVilleHabituelle($villeHabituelle ?: null);
				$hasChanges = true;
			}

			if ($codePostal !== $particulier->getCodePostal()) {
				$particulier->setCodePostal($codePostal ?: null);
				$hasChanges = true;
			}

			if ($hasChanges) {
				$this->entityManager->flush();

				// Stocker les nouvelles données pour le logging
				$newData = [
					'email' => $user->getEmail(),
					'nom' => $user->getNom(),
					'prenom' => $user->getPrenom(),
					'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
					'particulier' => [
						'ville_habituelle' => $particulier->getVilleHabituelle(),
						'code_postal' => $particulier->getCodePostal()
					]
				];

				// Log de la mise à jour
				$this->apiLogger->logUpdate('USERS', $user->getId(), $user, $oldData, $newData);

				// Mettre à jour les données de session si nécessaire
				if ($nom !== $session->get('user_name') || $prenom !== $session->get('user_name')) {
					$session->set('user_name', $prenom . ' ' . $nom);
				}
				if ($email !== $session->get('user_email')) {
					$session->set('user_email', $email);
				}

				return $this->json([
					'status' => 'success',
					'message' => 'Profil mis à jour avec succès'
				]);
			} else {
				return $this->json([
					'status' => 'success',
					'message' => 'Aucune modification détectée'
				]);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/livreur', name: 'dashboard_livreur')]
	public function livreur(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user || !$user->getLivreur()) {
			$this->addFlash('error', 'Accès non autorisé au dashboard livreur');
			return $this->redirectToRoute('dashboard_selection');
		}

		return $this->render('dashboard/livreur.html.twig', [
			'user' => $user,
			'livreur' => $user->getLivreur(),
		]);
	}

	#[Route('/prestataire', name: 'dashboard_prestataire')]
	public function prestataire(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user || !$user->getPrestataire()) {
			$this->addFlash('error', 'Accès non autorisé au dashboard prestataire');
			return $this->redirectToRoute('dashboard_selection');
		}

		return $this->render('dashboard/prestataire.html.twig', [
			'user' => $user,
			'prestataire' => $user->getPrestataire(),
		]);
	}

	#[Route('/commercant', name: 'dashboard_commercant')]
	public function commercant(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user || !$user->getCommercant()) {
			$this->addFlash('error', 'Accès non autorisé au dashboard commerçant');
			return $this->redirectToRoute('dashboard_selection');
		}

		return $this->render('dashboard/commercant.html.twig', [
			'user' => $user,
			'commercant' => $user->getCommercant(),
		]);
	}

	#[Route('/admin', name: 'dashboard_admin')]
	public function admin(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user || !$user->getAdmin()) {
			$this->addFlash('error', 'Accès non autorisé au dashboard administrateur');
			return $this->redirectToRoute('dashboard_selection');
		}

		return $this->render('dashboard/admin.html.twig', [
			'user' => $user,
			'admin' => $user->getAdmin(),
		]);
	}
}
