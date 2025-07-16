<?php

namespace App\Controller;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
	private ApiClientService $apiClient;

	public function __construct(ApiClientService $apiClient)
	{
		$this->apiClient = $apiClient;
	}

	/**
	 * ✅ Vérifier si l'utilisateur est connecté et rediriger vers dashboard_selection
	 */
	private function redirectIfAuthenticated(Request $request): ?Response
	{
		$session = $request->getSession();
		$userId = $session->get('user_id');

		if ($userId) {
			return $this->redirectToRoute('dashboard_selection');
		}

		return null;
	}

	#[Route('/', name: 'home')]
	function index(Request $request): Response
	{
		// ✅ Rediriger automatiquement vers dashboard si l'utilisateur est connecté
		$redirectResponse = $this->redirectIfAuthenticated($request);
		if ($redirectResponse) {
			return $redirectResponse;
		}

		return $this->render('home/index.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/connexion', name: 'login_page')]
	function loginPage(Request $request): Response
	{
		// ✅ Rediriger automatiquement vers dashboard si l'utilisateur est déjà connecté
		$redirectResponse = $this->redirectIfAuthenticated($request);
		if ($redirectResponse) {
			return $redirectResponse;
		}

		return $this->render('auth/login.html.twig');
	}

	#[Route('/login', name: 'login_process', methods: ['POST'])]
	function login(Request $request): Response
	{
		$email = $request->request->get('email');
		$password = $request->request->get('password');

		if (!$email || !$password) {
			$this->addFlash('error', 'Email et mot de passe requis');
			return $this->redirectToRoute('login_page');
		}

		try {
			// Utilisation du service ApiClientService pour l'authentification
			$response = $this->apiClient->post('/api/auth/login', [
				'email' => $email,
				'password' => $password,
			]);

			if ($response['status'] === 'success') {
				// Store user information in session
				$session = $request->getSession();
				$userData = $response['data']['user'];
				$session->set('user_id', $userData['id']);
				$session->set('user_email', $userData['email']);
				$session->set('user_name', $userData['prenom'] . ' ' . $userData['nom']);
				$session->set('user_available_types', $userData['roles']);

				// Store user data as JSON for JavaScript access (for backward compatibility)
				$userDataJson = json_encode($userData);
				$session->set('user_data_json', $userDataJson);

				// Redirect directly to dashboard selection (Symfony-managed)
				return $this->redirectToRoute('dashboard_selection');
			} else {
				$this->addFlash('error', $response['message'] ?? 'Erreur de connexion');
				return $this->redirectToRoute('login_page');
			}
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur de connexion: ' . $e->getMessage());
			return $this->redirectToRoute('login_page');
		}
	}

	#[Route('/dashboard-redirect', name: 'dashboard_redirect')]
	function dashboardRedirect(Request $request): Response
	{
		$session = $request->getSession();
		$userId = $session->get('user_id');

		if (!$userId) {
			return $this->redirectToRoute('login_page');
		}

		// ✅ Rediriger directement vers la page de sélection du dashboard
		return $this->redirectToRoute('dashboard_selection');
	}

	#[Route('/logout', name: 'logout')]
	function logout(Request $request): Response
	{
		$session = $request->getSession();
		$session->clear();

		$this->addFlash('success', 'Vous avez été déconnecté avec succès');
		return $this->redirectToRoute('home');
	}

	#[Route('/inscription', name: 'inscription_page', methods: ['GET'])]
	function inscriptionPage(Request $request): Response
	{
		// ✅ Rediriger automatiquement vers dashboard si l'utilisateur est déjà connecté
		$redirectResponse = $this->redirectIfAuthenticated($request);
		if ($redirectResponse) {
			return $redirectResponse;
		}

		return $this->render('auth/inscription.html.twig');
	}

	#[Route('/inscription', name: 'inscription_process', methods: ['POST'])]
	function inscription(Request $request): Response
	{
		// 📝 DEBUG : Log de début d'inscription
		error_log("🆕 [INSCRIPTION] Début du processus d'inscription");

		// Vérification du token CSRF
		$submittedToken = $request->request->get('_token');
		if (!$this->isCsrfTokenValid('inscription', $submittedToken)) {
			error_log("🆕 [INSCRIPTION] ❌ Token CSRF invalide");
			$this->addFlash('error', 'Token de sécurité invalide. Veuillez réessayer.');
			return $this->redirectToRoute('inscription_page');
		}

		error_log("🆕 [INSCRIPTION] ✅ Token CSRF valide");

		// Récupérer les données du formulaire
		$email = trim($request->request->get('email', ''));
		$password = $request->request->get('password', '');
		$confirmPassword = $request->request->get('confirm_password', '');
		$nom = trim($request->request->get('nom', ''));
		$prenom = trim($request->request->get('prenom', ''));
		$dateNaissance = $request->request->get('date_naissance', '');
		$villeHabituelle = trim($request->request->get('ville_habituelle', ''));
		$codePostal = trim($request->request->get('code_postal', ''));

		// 📝 DEBUG : Log des données reçues (sans mot de passe)
		error_log("🆕 [INSCRIPTION] Données reçues - Email: $email, Nom: $nom, Prénom: $prenom, Date: $dateNaissance");

		// Validation côté serveur avec messages détaillés
		if (empty($email)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Email vide");
			$this->addFlash('error', 'L\'adresse email est obligatoire');
			return $this->redirectToRoute('inscription_page');
		}

		if (empty($password)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Mot de passe vide");
			$this->addFlash('error', 'Le mot de passe est obligatoire');
			return $this->redirectToRoute('inscription_page');
		}

		if (empty($nom)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Nom vide");
			$this->addFlash('error', 'Le nom est obligatoire');
			return $this->redirectToRoute('inscription_page');
		}

		if (empty($prenom)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Prénom vide");
			$this->addFlash('error', 'Le prénom est obligatoire');
			return $this->redirectToRoute('inscription_page');
		}

		if (empty($dateNaissance)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Date de naissance vide");
			$this->addFlash('error', 'La date de naissance est obligatoire');
			return $this->redirectToRoute('inscription_page');
		}

		if ($password !== $confirmPassword) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Mots de passe différents");
			$this->addFlash('error', 'Les mots de passe ne correspondent pas');
			return $this->redirectToRoute('inscription_page');
		}

		if (strlen($password) < 6) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Mot de passe trop court");
			$this->addFlash('error', 'Le mot de passe doit contenir au moins 6 caractères');
			return $this->redirectToRoute('inscription_page');
		}

		// Validation de l'email
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Email invalide");
			$this->addFlash('error', 'L\'adresse email n\'est pas valide');
			return $this->redirectToRoute('inscription_page');
		}

		// Validation du code postal si fourni
		if (!empty($codePostal) && !preg_match('/^\d{5}$/', $codePostal)) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Code postal invalide");
			$this->addFlash('error', 'Le code postal doit contenir exactement 5 chiffres');
			return $this->redirectToRoute('inscription_page');
		}

		// Validation de la date de naissance
		try {
			$dateObj = new \DateTime($dateNaissance);
			$now = new \DateTime();
			$age = $now->diff($dateObj)->y;

			if ($age < 13) {
				error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Age trop jeune");
				$this->addFlash('error', 'Vous devez avoir au moins 13 ans pour vous inscrire');
				return $this->redirectToRoute('inscription_page');
			}
		} catch (\Exception $e) {
			error_log("🆕 [INSCRIPTION] ❌ Validation échouée : Date invalide - " . $e->getMessage());
			$this->addFlash('error', 'La date de naissance n\'est pas valide');
			return $this->redirectToRoute('inscription_page');
		}

		error_log("🆕 [INSCRIPTION] ✅ Toutes les validations sont passées");

		try {
			// 1. Créer l'utilisateur via l'API
			error_log("🆕 [INSCRIPTION] 1️⃣ Création de l'utilisateur via API");

			$userPayload = [
				'email' => $email,
				'passwd' => $password,
				'nom' => $nom,
				'prenom' => $prenom,
				'date_naissance' => $dateNaissance
			];

			error_log("🆕 [INSCRIPTION] Payload utilisateur: " . json_encode($userPayload, JSON_UNESCAPED_UNICODE));

			$userResponse = $this->apiClient->post('/api/users', $userPayload);

			error_log("🆕 [INSCRIPTION] Réponse API création utilisateur: " . json_encode($userResponse, JSON_UNESCAPED_UNICODE));

			if (!$userResponse) {
				error_log("🆕 [INSCRIPTION] ❌ Réponse API nulle");
				$this->addFlash('error', 'Erreur de communication avec le serveur');
				return $this->redirectToRoute('inscription_page');
			}

			if ($userResponse['status'] !== 'success') {
				$errorMessage = $userResponse['message'] ?? 'Erreur lors de la création du compte';
				error_log("🆕 [INSCRIPTION] ❌ Échec création utilisateur: $errorMessage");
				$this->addFlash('error', $errorMessage);
				return $this->redirectToRoute('inscription_page');
			}

			if (!isset($userResponse['data']) || !isset($userResponse['data']['id'])) {
				error_log("🆕 [INSCRIPTION] ❌ ID utilisateur manquant dans la réponse");
				$this->addFlash('error', 'Erreur : données utilisateur manquantes');
				return $this->redirectToRoute('inscription_page');
			}

			$userId = $userResponse['data']['id'];
			error_log("🆕 [INSCRIPTION] ✅ Utilisateur créé avec ID: $userId");

			// 2. Ajouter automatiquement le rôle PARTICULIER
			error_log("🆕 [INSCRIPTION] 2️⃣ Ajout du rôle PARTICULIER");

			$particulierPayload = [
				'ville_habituelle' => $villeHabituelle ?: '',
				'code_postal' => $codePostal ?: ''
			];

			error_log("🆕 [INSCRIPTION] Payload particulier: " . json_encode($particulierPayload, JSON_UNESCAPED_UNICODE));

			$particulierResponse = $this->apiClient->post('/api/users/' . $userId . '/add-particulier', $particulierPayload);

			error_log("🆕 [INSCRIPTION] Réponse API ajout particulier: " . json_encode($particulierResponse, JSON_UNESCAPED_UNICODE));

			if ($particulierResponse && $particulierResponse['status'] !== 'success') {
				error_log("🆕 [INSCRIPTION] ⚠️ Échec ajout rôle particulier: " . ($particulierResponse['message'] ?? 'Erreur inconnue'));
				// On continue quand même, l'utilisateur est créé
			} else {
				error_log("🆕 [INSCRIPTION] ✅ Rôle particulier ajouté avec succès");
			}

			// 🎯 Auto-login après inscription réussie
			error_log("🆕 [INSCRIPTION] 3️⃣ Auto-login automatique");

			$loginResponse = $this->apiClient->post('/api/auth/login', [
				'email' => $email,
				'password' => $password
			]);

			error_log("🆕 [INSCRIPTION] Réponse API login: " . json_encode($loginResponse, JSON_UNESCAPED_UNICODE));

			if ($loginResponse && $loginResponse['status'] === 'success') {
				error_log("🆕 [INSCRIPTION] ✅ Auto-login réussi");

				// Stocker les informations de session
				$session = $request->getSession();
				$userData = $loginResponse['data']['user'] ?? [];
				$session->set('user_id', $userData['id'] ?? null);
				$session->set('user_email', $userData['email'] ?? null);
				$session->set('user_name', ($userData['prenom'] ?? '') . ' ' . ($userData['nom'] ?? ''));
				$session->set('user_available_types', $loginResponse['data']['available_types'] ?? []);
				$session->set('user_data_json', json_encode($userData));

				error_log("🆕 [INSCRIPTION] ✅ Session configurée pour utilisateur: " . $session->get('user_name'));

				// 🎉 Redirection vers page de succès avec message de bienvenue
				$this->addFlash('success', "🎉 Bienvenue dans la communauté OMNIOWL, " . $prenom . " ! Votre compte a été créé avec succès.");
				$this->addFlash('info', "🚀 Vous êtes maintenant connecté et pouvez commencer à utiliser nos services.");

				return $this->redirectToRoute('inscription_success');
			} else {
				error_log("🆕 [INSCRIPTION] ❌ Auto-login échoué : " . ($loginResponse['message'] ?? 'erreur inconnue'));
				$this->addFlash('warning', "✅ Compte créé avec succès ! Veuillez vous connecter manuellement.");
				return $this->redirectToRoute('login_page');
			}
		} catch (\Exception $e) {
			error_log("🆕 [INSCRIPTION] ❌ ERREUR GÉNÉRALE : " . $e->getMessage());
			error_log("🆕 [INSCRIPTION] Stack trace : " . $e->getTraceAsString());
			$this->addFlash('error', 'Erreur technique lors de l\'inscription : ' . $e->getMessage());
			return $this->redirectToRoute('inscription_page');
		}
	}

	#[Route('/inscription/success', name: 'inscription_success')]
	function inscriptionSuccess(Request $request): Response
	{
		// ✅ Vérifier que l'utilisateur est bien connecté (redirection de sécurité)
		$session = $request->getSession();
		if (!$session->has('user_id')) {
			$this->addFlash('error', 'Session expirée. Veuillez vous reconnecter.');
			return $this->redirectToRoute('login_page');
		}

		$userName = $session->get('user_name', 'Utilisateur');
		$userEmail = $session->get('user_email', '');

		return $this->render('auth/inscription_success.html.twig', [
			'user_name' => $userName,
			'user_email' => $userEmail
		]);
	}

	#[Route('/test-connectivity', name: 'test_connectivity')]
	function testConnectivity(): Response
	{
		try {
			$response = $this->apiClient->testConnectivity();

			return $this->render('debug/connectivity.html.twig', [
				'status' => $response['status'],
				'message' => $response['message'] ?? 'Test de connectivité',
				'data' => $response['data'] ?? null,
				'error_type' => $response['error_type'] ?? null
			]);
		} catch (\Exception $e) {
			return $this->render('debug/connectivity.html.twig', [
				'status' => 'error',
				'message' => 'Erreur de connectivité: ' . $e->getMessage(),
				'data' => null,
				'error_type' => get_class($e)
			]);
		}
	}

	#[Route('/api-diagnostics', name: 'api_diagnostics')]
	function apiDiagnostics(): Response
	{
		try {
			$diagnostics = $this->apiClient->runDiagnostics();

			return $this->render('debug/diagnostics.html.twig', [
				'diagnostics' => $diagnostics,
				'overall_status' => $diagnostics['overall_status']
			]);
		} catch (\Exception $e) {
			return $this->render('debug/diagnostics.html.twig', [
				'diagnostics' => [
					'overall_status' => 'critical_error',
					'error' => $e->getMessage()
				],
				'overall_status' => 'critical_error'
			]);
		}
	}
}
