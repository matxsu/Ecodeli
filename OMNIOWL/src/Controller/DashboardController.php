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
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private COMPTERepository $compteRepository;
	private ApiLoggerService $apiLogger;
	private UserPasswordHasherInterface $passwordHasher;

	public function __construct(
		EntityManagerInterface $entityManager,
		COMPTERepository $compteRepository,
		ApiLoggerService $apiLogger,
		UserPasswordHasherInterface $passwordHasher
	) {
		$this->entityManager = $entityManager;
		$this->compteRepository = $compteRepository;
		$this->apiLogger = $apiLogger;
		$this->passwordHasher = $passwordHasher;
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

	#[Route('/update-password', name: 'update_password', methods: ['POST'])]
	public function updatePassword(Request $request): Response
	{
		$session = $request->getSession();
		$isAjax = $request->isXmlHttpRequest() || $request->headers->get('Content-Type') === 'application/x-www-form-urlencoded';

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			if ($isAjax) {
				return $this->json([
					'status' => 'error',
					'message' => 'Vous devez être connecté pour changer votre mot de passe'
				], Response::HTTP_UNAUTHORIZED);
			}
			$this->addFlash('error', 'Vous devez être connecté pour changer votre mot de passe');
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->compteRepository->find($userId);

		if (!$user) {
			if ($isAjax) {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur introuvable'
				], Response::HTTP_NOT_FOUND);
			}
			$this->addFlash('error', 'Utilisateur introuvable');
			return $this->redirectToRoute('login_page');
		}

		$currentPassword = $request->request->get('current_password');
		$newPassword = $request->request->get('new_password');
		$confirmPassword = $request->request->get('confirm_password');

		// Validation des champs
		if (!$currentPassword || !$newPassword || !$confirmPassword) {
			$message = 'Tous les champs sont requis';
			if ($isAjax) {
				return $this->json(['status' => 'error', 'message' => $message], Response::HTTP_BAD_REQUEST);
			}
			$this->addFlash('error', $message);
			return $this->redirectToRoute('dashboard_particulier');
		}

		// Vérifier que les nouveaux mots de passe correspondent
		if ($newPassword !== $confirmPassword) {
			$message = 'Les nouveaux mots de passe ne correspondent pas';
			if ($isAjax) {
				return $this->json(['status' => 'error', 'message' => $message], Response::HTTP_BAD_REQUEST);
			}
			$this->addFlash('error', $message);
			return $this->redirectToRoute('dashboard_particulier');
		}

		// Vérifier que le nouveau mot de passe est assez fort
		if (strlen($newPassword) < 6) {
			$message = 'Le nouveau mot de passe doit faire au moins 6 caractères';
			if ($isAjax) {
				return $this->json(['status' => 'error', 'message' => $message], Response::HTTP_BAD_REQUEST);
			}
			$this->addFlash('error', $message);
			return $this->redirectToRoute('dashboard_particulier');
		}

		// Vérifier le mot de passe actuel
		if (!password_verify($currentPassword, $user->getPasswdHash())) {
			$message = 'Le mot de passe actuel est incorrect';
			if ($isAjax) {
				return $this->json(['status' => 'error', 'message' => $message], Response::HTTP_UNAUTHORIZED);
			}
			$this->addFlash('error', $message);
			return $this->redirectToRoute('dashboard_particulier');
		}

		try {
			// Hasher le nouveau mot de passe
			$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

			// Sauvegarder l'ancien mot de passe pour le log
			$oldData = [
				'password_changed' => false
			];

			// Mettre à jour le mot de passe
			$user->setPasswdHash($hashedPassword);
			$this->entityManager->flush();

			// Données pour le log
			$newData = [
				'password_changed' => true,
				'changed_at' => (new \DateTime())->format('Y-m-d H:i:s')
			];

			// Logger le changement de mot de passe
			$this->apiLogger->logUpdate('USERS', $user->getId(), $user, $oldData, $newData);

			$successMessage = '🔐 Mot de passe modifié avec succès';

			if ($isAjax) {
				return $this->json([
					'status' => 'success',
					'message' => $successMessage
				]);
			}

			$this->addFlash('success', $successMessage);
		} catch (\Exception $e) {
			$errorMessage = 'Erreur lors de la modification du mot de passe : ' . $e->getMessage();

			if ($isAjax) {
				return $this->json([
					'status' => 'error',
					'message' => $errorMessage
				], Response::HTTP_INTERNAL_SERVER_ERROR);
			}

			$this->addFlash('error', $errorMessage);
		}

		return $this->redirectToRoute('dashboard_particulier');
	}
}
