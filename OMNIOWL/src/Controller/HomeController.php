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

	#[Route('/inscription', name: 'inscription_page')]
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
		// Récupérer les données du formulaire
		$email = $request->request->get('email');
		$password = $request->request->get('password');
		$confirmPassword = $request->request->get('confirm_password');
		$nom = $request->request->get('nom');
		$prenom = $request->request->get('prenom');
		$dateNaissance = $request->request->get('date_naissance');
		$villeHabituelle = $request->request->get('ville_habituelle');
		$codePostal = $request->request->get('code_postal');

		// Validation côté serveur
		if (!$email || !$password || !$nom || !$prenom || !$dateNaissance) {
			$this->addFlash('error', 'Tous les champs obligatoires doivent être remplis');
			return $this->redirectToRoute('inscription_page');
		}

		if ($password !== $confirmPassword) {
			$this->addFlash('error', 'Les mots de passe ne correspondent pas');
			return $this->redirectToRoute('inscription_page');
		}

		if (strlen($password) < 6) {
			$this->addFlash('error', 'Le mot de passe doit contenir au moins 6 caractères');
			return $this->redirectToRoute('inscription_page');
		}

		// Validation du code postal si fourni
		if ($codePostal && !preg_match('/^\d{5}$/', $codePostal)) {
			$this->addFlash('error', 'Le code postal doit contenir exactement 5 chiffres');
			return $this->redirectToRoute('inscription_page');
		}

		try {
			// 1. Créer l'utilisateur via l'API
			$userResponse = $this->apiClient->post('/api/users', [
				'email' => $email,
				'passwd' => $password,
				'nom' => $nom,
				'prenom' => $prenom,
				'date_naissance' => $dateNaissance
			]);

			if ($userResponse['status'] !== 'success') {
				$this->addFlash('error', $userResponse['message'] ?? 'Erreur lors de la création du compte');
				return $this->redirectToRoute('inscription_page');
			}

			$userId = $userResponse['data']['id'];

			// 2. Ajouter automatiquement le rôle PARTICULIER
			$particulierResponse = $this->apiClient->post('/api/users/' . $userId . '/add-particulier', [
				'ville_habituelle' => $villeHabituelle ?: '',
				'code_postal' => $codePostal ?: ''
			]);

			if ($particulierResponse['status'] !== 'success') {
				// Si l'ajout du rôle échoue, on continue quand même (l'utilisateur est créé)
				error_log("Erreur lors de l'ajout du rôle particulier : " . ($particulierResponse['message'] ?? 'Erreur inconnue'));
			}

			// 3. Connexion automatique après inscription
			$loginResponse = $this->apiClient->post('/api/auth/login', [
				'email' => $email,
				'password' => $password,
			]);

			if ($loginResponse['status'] === 'success') {
				// Store user information in session
				$session = $request->getSession();
				$userData = $loginResponse['data']['user'];
				$session->set('user_id', $userData['id']);
				$session->set('user_email', $userData['email']);
				$session->set('user_name', $userData['prenom'] . ' ' . $userData['nom']);
				$session->set('user_available_types', $userData['roles']);

				// Store user data as JSON for JavaScript access
				$userDataJson = json_encode($userData);
				$session->set('user_data_json', $userDataJson);

				$this->addFlash('success', 'Inscription réussie ! Bienvenue ' . $prenom . ' !');
				return $this->redirectToRoute('dashboard_selection');
			} else {
				$this->addFlash('success', 'Inscription réussie ! Vous pouvez maintenant vous connecter.');
				return $this->redirectToRoute('login_page');
			}
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors de l\'inscription: ' . $e->getMessage());
			return $this->redirectToRoute('inscription_page');
		}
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
