<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

define('ROOT_SERVER', 'http://192.168.1.212:727');

class HomeController extends AbstractController
{
	private HttpClientInterface $httpClient;

	public function __construct(HttpClientInterface $httpClient)
	{
		$this->httpClient = $httpClient;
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

		error_log("🔍 [HOME CONTROLLER LOGIN] Début du processus de connexion");
		error_log("🔍 [HOME CONTROLLER LOGIN] Email: " . $email);

		if (!$email || !$password) {
			error_log("🚨 [HOME CONTROLLER LOGIN] Email ou mot de passe manquant");
			$this->addFlash('error', 'Email et mot de passe requis');
			return $this->redirectToRoute('login_page');
		}

		try {
			error_log("🔍 [HOME CONTROLLER LOGIN] Appel API vers: " . ROOT_SERVER . '/api/auth/login');

			// Call our API to authenticate
			$startTime = microtime(true);
			$response = $this->httpClient->request('POST', ROOT_SERVER . '/api/auth/login', [
				'json' => [
					'email' => $email,
					'password' => $password,
				],
			]);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);
			error_log("🔍 [HOME CONTROLLER LOGIN] Réponse API reçue en {$responseTime}ms");

			$data = $response->toArray();
			error_log("🔍 [HOME CONTROLLER LOGIN] Données API: " . json_encode($data));

			if ($data['status'] === 'success') {
				error_log("✅ [HOME CONTROLLER LOGIN] Authentification réussie");

				// Store user information in session
				$session = $request->getSession();
				$userData = $data['data']['user'];

				error_log("🔍 [HOME CONTROLLER LOGIN] Données utilisateur: " . json_encode($userData));

				$session->set('user_id', $userData['id']);
				$session->set('user_email', $userData['email']);
				$session->set('user_name', $userData['prenom'] . ' ' . $userData['nom']);
				$session->set('user_available_types', $userData['available_types']);

				// Store user data as JSON for JavaScript access (for backward compatibility)
				$userDataJson = json_encode($userData);
				$session->set('user_data_json', $userDataJson);

				error_log("✅ [HOME CONTROLLER LOGIN] Session configurée, redirection vers dashboard_selection");
				error_log("🔍 [HOME CONTROLLER LOGIN] User ID en session: " . $session->get('user_id'));

				// Redirect directly to dashboard selection (Symfony-managed)
				return $this->redirectToRoute('dashboard_selection');
			} else {
				error_log("🚨 [HOME CONTROLLER LOGIN] Échec authentification: " . ($data['message'] ?? 'Erreur inconnue'));
				$this->addFlash('error', $data['message'] ?? 'Erreur de connexion');
				return $this->redirectToRoute('login_page');
			}
		} catch (\Exception $e) {
			error_log("🚨 [HOME CONTROLLER LOGIN] Exception: " . $e->getMessage());
			error_log("🚨 [HOME CONTROLLER LOGIN] Stack trace: " . $e->getTraceAsString());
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
}
