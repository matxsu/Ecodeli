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

	#[Route('/', name: 'home')]
	function index(): Response
	{
		return $this->render('home/index.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/connexion', name: 'login_page')]
	function loginPage(Request $request): Response
	{
		// ✅ NOUVEAU : Redirection automatique si l'utilisateur est déjà connecté
		$session = $request->getSession();
		if ($session->has('user_id')) {
			// Vérifier que la session est encore valide
			$userId = $session->get('user_id');
			if ($userId) {
				return $this->redirectToRoute('dashboard_selection');
			}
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
			// ✅ NOUVEAU : Log de l'appel API pour diagnostic
			error_log("🔐 [LOGIN] Tentative de connexion pour: " . $email);

			// Utilisation du service ApiClientService pour l'authentification
			$startTime = microtime(true);
			$response = $this->apiClient->post('/api/auth/login', [
				'email' => $email,
				'password' => $password,
			]);
			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			error_log("🔐 [LOGIN] Réponse API reçue en {$responseTime}ms: " . json_encode($response));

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

				error_log("🔐 [LOGIN] Connexion réussie pour l'utilisateur ID: " . $userData['id']);

				// Redirect directly to dashboard selection (Symfony-managed)
				return $this->redirectToRoute('dashboard_selection');
			} else {
				error_log("🔐 [LOGIN] Échec de connexion: " . ($response['message'] ?? 'Pas de message'));
				$this->addFlash('error', $response['message'] ?? 'Erreur de connexion');
				return $this->redirectToRoute('login_page');
			}
		} catch (\Exception $e) {
			error_log("🔐 [LOGIN] Exception lors de la connexion: " . $e->getMessage());

			// ✅ NOUVEAU : Messages d'erreur plus spécifiques selon le type d'exception
			$errorMessage = 'Erreur de connexion: ';
			if (strpos($e->getMessage(), 'timeout') !== false) {
				$errorMessage .= 'Le serveur met trop de temps à répondre. Veuillez réessayer.';
			} elseif (strpos($e->getMessage(), 'Connection refused') !== false) {
				$errorMessage .= 'Impossible de joindre le serveur. Veuillez contacter l\'administrateur.';
			} else {
				$errorMessage .= $e->getMessage();
			}

			$this->addFlash('error', $errorMessage);
			return $this->redirectToRoute('login_page');
		}
	}

	#[Route('/dashboard-redirect', name: 'dashboard_redirect')]
	function dashboardRedirect(Request $request): Response
	{
		$session = $request->getSession();
		$userDataJson = $session->get('user_data_json');

		if (!$userDataJson) {
			return $this->redirectToRoute('login_page');
		}

		return $this->render('dashboard/redirect.html.twig', [
			'user_data' => $userDataJson
		]);
	}

	#[Route('/logout', name: 'logout')]
	function logout(Request $request): Response
	{
		$session = $request->getSession();
		$session->clear();

		$this->addFlash('success', 'Vous avez été déconnecté avec succès');
		return $this->redirectToRoute('home');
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

	#[Route('/test-login-api', name: 'test_login_api')]
	function testLoginApi(): Response
	{
		try {
			// ✅ NOUVEAU : Test spécifique de l'API de login
			$startTime = microtime(true);

			// Test 1: Connectivité générale
			$connectivityResult = $this->apiClient->testConnectivity();
			$connectivityTime = round((microtime(true) - $startTime) * 1000, 2);

			// Test 2: Test de l'endpoint de login avec des credentials invalides
			$loginStartTime = microtime(true);
			$loginTestResult = $this->apiClient->post('/api/auth/login', [
				'email' => 'test@invalid.com',
				'password' => 'invalid'
			]);
			$loginTime = round((microtime(true) - $loginStartTime) * 1000, 2);

			return $this->render('debug/login-test.html.twig', [
				'connectivity_result' => $connectivityResult,
				'connectivity_time' => $connectivityTime,
				'login_test_result' => $loginTestResult,
				'login_time' => $loginTime,
				'api_base_url' => 'http://localhost:727'
			]);
		} catch (\Exception $e) {
			return $this->render('debug/login-test.html.twig', [
				'error' => $e->getMessage(),
				'error_type' => get_class($e),
				'api_base_url' => 'http://localhost:727'
			]);
		}
	}
}
