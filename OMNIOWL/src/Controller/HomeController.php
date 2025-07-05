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
	function loginPage(): Response
	{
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
				$session->set('user_available_types', $userData['available_types']);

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
}
