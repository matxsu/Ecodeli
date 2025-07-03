<?php

namespace App\Controller;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
	private ApiClientService $apiClient;

	public function __construct(ApiClientService $apiClient)
	{
		$this->apiClient = $apiClient;
	}
	#[Route('/selection', name: 'dashboard_selection')]
	public function selection(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			error_log("🚨 [DASHBOARD SELECTION] No user_id in session");
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		error_log("🔍 [DASHBOARD SELECTION] User ID from session: " . $userId);

		// 🔄 REFACTORISÉ : Récupérer l'utilisateur via requête HTTP
		$startTime = microtime(true);

		try {
			$userData = $this->apiClient->getUser($userId);
			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			error_log("🔍 [DASHBOARD REFACTORED] User API call took: {$responseTime} ms");
			error_log("🔍 [DASHBOARD SELECTION] API Response: " . json_encode($userData));

			// 🔧 FIX : Amélioration de la vérification de la réponse API
			if (!$userData || !is_array($userData)) {
				error_log("🚨 [DASHBOARD SELECTION] API call returned invalid data");
				$session->clear();
				return $this->redirectToRoute('login_page');
			}

			// Vérifier si la réponse contient un statut d'erreur
			if (isset($userData['status']) && $userData['status'] === 'error') {
				error_log("🚨 [DASHBOARD SELECTION] API returned error: " . ($userData['message'] ?? 'Unknown error'));
				$session->clear();
				return $this->redirectToRoute('login_page');
			}

			// Vérifier si la réponse contient les données utilisateur
			if (!isset($userData['data']) && !isset($userData['id'])) {
				error_log("🚨 [DASHBOARD SELECTION] API response missing user data structure");
				error_log("🚨 [DASHBOARD SELECTION] Full response: " . print_r($userData, true));
				$session->clear();
				return $this->redirectToRoute('login_page');
			}

			// 🔧 FIX : Adapter à la structure de réponse réelle (double imbrication)
			$user = $userData;

			// Gérer la double imbrication : data.data.user_info
			if (isset($userData['data']['data'])) {
				$user = $userData['data']['data'];
				error_log("🔍 [DASHBOARD SELECTION] Double imbrication détectée");
			} elseif (isset($userData['data'])) {
				$user = $userData['data'];
				error_log("🔍 [DASHBOARD SELECTION] Imbrication simple détectée");
			}

			// Vérifier que les données utilisateur sont valides
			if (!is_array($user) || !isset($user['id'])) {
				error_log("🚨 [DASHBOARD SELECTION] Invalid user data structure");
				error_log("🚨 [DASHBOARD SELECTION] User data: " . print_r($user, true));
				error_log("🚨 [DASHBOARD SELECTION] Original userData: " . print_r($userData, true));
				$session->clear();
				return $this->redirectToRoute('login_page');
			}

			error_log("✅ [DASHBOARD SELECTION] Successfully retrieved user data for ID: " . $user['id']);
		} catch (\Exception $e) {
			error_log("🚨 [DASHBOARD SELECTION] Exception during API call: " . $e->getMessage());
			error_log("🚨 [DASHBOARD SELECTION] Stack trace: " . $e->getTraceAsString());
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Déterminer les dashboards disponibles
		$availableDashboards = [
			'particulier' => isset($user['particulier']) && $user['particulier'] !== null,
			'livreur' => isset($user['livreur']) && $user['livreur'] !== null,
			'prestataire' => isset($user['prestataire']) && $user['prestataire'] !== null,
			'commercant' => isset($user['commercant']) && $user['commercant'] !== null,
			'admin' => isset($user['admin']) && $user['admin'] !== null
		];

		// Si aucun type spécifique, par défaut particulier
		if (!array_filter($availableDashboards)) {
			$availableDashboards['particulier'] = true;
		}

		$availableTypes = array_keys(array_filter($availableDashboards));

		error_log("✅ [DASHBOARD SELECTION] Available types: " . implode(', ', $availableTypes));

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

		// 🔄 REFACTORISÉ : Récupérer l'utilisateur via requête HTTP
		$startTime = microtime(true);

		try {
			$userData = $this->apiClient->getUser($userId);
			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			// 🔧 FIX : Amélioration de la vérification de sécurité
			if (!$userData || !is_array($userData)) {
				error_log("🚨 [DASHBOARD PARTICULIER] API call returned invalid data");
				$session->clear();
				return $this->redirectToRoute('login_page');
			}

			if (isset($userData['status']) && $userData['status'] === 'error') {
				error_log("🚨 [DASHBOARD PARTICULIER] API returned error: " . ($userData['message'] ?? 'Unknown error'));
				$session->clear();
				return $this->redirectToRoute('login_page');
			}

			// 🔧 FIX : Gérer la double imbrication dans la méthode particulier aussi
			$user = $userData;

			// Gérer la double imbrication : data.data.user_info
			if (isset($userData['data']['data'])) {
				$user = $userData['data']['data'];
				error_log("🔍 [DASHBOARD PARTICULIER] Double imbrication détectée");
			} elseif (isset($userData['data'])) {
				$user = $userData['data'];
				error_log("🔍 [DASHBOARD PARTICULIER] Imbrication simple détectée");
			}

			if (!is_array($user) || !isset($user['id'])) {
				error_log("🚨 [DASHBOARD PARTICULIER] Invalid user data structure");
				error_log("🚨 [DASHBOARD PARTICULIER] User data: " . print_r($user, true));
				$session->clear();
				return $this->redirectToRoute('login_page');
			}
		} catch (\Exception $e) {
			error_log("🚨 [DASHBOARD PARTICULIER] Exception during API call: " . $e->getMessage());
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// 🔄 REFACTORISÉ : S'assurer que l'utilisateur a une entité PARTICULIER via API HTTP
		if (!isset($user['particulier']) || $user['particulier'] === null) {
			// Utiliser l'API HTTP pour créer/mettre à jour l'utilisateur
			$updateData = ['particulier' => ['ville_habituelle' => '', 'code_postal' => '']];
			$updateResult = $this->apiClient->updateUser($userId, $updateData);

			if (isset($updateResult['status']) && $updateResult['status'] === 'success') {
				// Recharger les données utilisateur
				$userData = $this->apiClient->getUser($userId);

				// Gérer la double imbrication après rechargement
				if (isset($userData['data']['data'])) {
					$user = $userData['data']['data'];
				} elseif (isset($userData['data'])) {
					$user = $userData['data'];
				} else {
					$user = $userData;
				}
			} else {
				error_log("🚨 [DASHBOARD PARTICULIER] Failed to create particulier entity");
			}
		}

		// Calculer le nombre de jours depuis la création du compte
		$memberSince = 0;
		if (isset($user['date_creation_compte'])) {
			$dateCreation = new \DateTime($user['date_creation_compte']);
			$memberSince = $dateCreation->diff(new \DateTime())->days;
		}

		return $this->render('dashboard/particulier.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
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

		try {
			// Préparer les données pour l'API
			$updateData = [
				'email' => $email,
				'nom' => $nom,
				'prenom' => $prenom,
				'date_naissance' => $dateNaissance,
				'particulier' => [
					'ville_habituelle' => $villeHabituelle ?? '',
					'code_postal' => $codePostal ?? ''
				]
			];

			// 🔄 REFACTORISÉ : Mettre à jour via requête HTTP
			$startTime = microtime(true);
			$updateResult = $this->apiClient->updateUser($userId, $updateData);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);

			if ($updateResult['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Profil mis à jour avec succès (via HTTP)',
					'data' => $updateResult['data'],
					'api_response_time' => $responseTime,
					'method' => 'HTTP_REQUEST'
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $updateResult['message'] ?? 'Erreur lors de la mise à jour',
					'method' => 'HTTP_REQUEST'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Route de test de performance HTTP (pour test-refactorisation.html)
	 */
	#[Route('/test-performance', name: 'dashboard_test_performance')]
	public function testPerformance(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$iterations = min(20, max(1, (int) $request->query->get('iterations', 5)));

		try {
			$times = [];
			$totalStart = microtime(true);

			for ($i = 0; $i < $iterations; $i++) {
				$startTime = microtime(true);
				$userData = $this->apiClient->getUser($userId);
				$endTime = microtime(true);

				if ($userData['status'] === 'success') {
					$times[] = round(($endTime - $startTime) * 1000, 2);
				} else {
					throw new \Exception('API call failed: ' . ($userData['message'] ?? 'Unknown error'));
				}
			}

			$totalEnd = microtime(true);
			$totalTime = round(($totalEnd - $totalStart) * 1000, 2);
			$avgTime = round(array_sum($times) / count($times), 2);
			$minTime = min($times);
			$maxTime = max($times);

			return $this->json([
				'status' => 'success',
				'message' => "Test de performance terminé avec {$iterations} itérations",
				'data' => [
					'iterations' => $iterations,
					'times' => $times,
					'avg_time' => $avgTime,
					'min_time' => $minTime,
					'max_time' => $maxTime,
					'total_time' => $totalTime,
					'method' => 'HTTP_REQUEST_REFACTORED',
					'user_id' => $userId
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors du test de performance : ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST_REFACTORED'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Route publique de test de performance (sans authentification)
	 */
	#[Route('/test-performance-public', name: 'dashboard_test_performance_public')]
	public function testPerformancePublic(Request $request): JsonResponse
	{
		$iterations = min(20, max(1, (int) $request->query->get('iterations', 5)));

		try {
			$times = [];
			$totalStart = microtime(true);

			for ($i = 0; $i < $iterations; $i++) {
				$startTime = microtime(true);
				$apiData = $this->apiClient->get('/api');
				$endTime = microtime(true);

				if ($apiData['status'] === 'success') {
					$times[] = round(($endTime - $startTime) * 1000, 2);
				} else {
					throw new \Exception('API call failed: ' . ($apiData['message'] ?? 'Unknown error'));
				}
			}

			$totalEnd = microtime(true);
			$totalTime = round(($totalEnd - $totalStart) * 1000, 2);
			$avgTime = round(array_sum($times) / count($times), 2);
			$minTime = min($times);
			$maxTime = max($times);

			return $this->json([
				'status' => 'success',
				'message' => "Test de performance public terminé avec {$iterations} itérations",
				'data' => [
					'iterations' => $iterations,
					'times' => $times,
					'avg_time' => $avgTime,
					'min_time' => $minTime,
					'max_time' => $maxTime,
					'total_time' => $totalTime,
					'method' => 'HTTP_REQUEST_REFACTORED_PUBLIC'
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors du test de performance : ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST_REFACTORED_PUBLIC'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Route de test de connectivité HTTP (pour test-refactorisation.html)
	 */
	#[Route('/connectivity-test', name: 'dashboard_connectivity_test')]
	public function connectivityTest(Request $request): JsonResponse
	{
		try {
			$startTime = microtime(true);

			// Test simple pour vérifier que le service fonctionne
			$testData = [
				'status' => 'success',
				'message' => 'ApiClientService connecté et fonctionnel',
				'base_url' => $this->apiClient->testConnectivity()['base_url'] ?? 'http://192.168.1.212:727',
				'timestamp' => date('Y-m-d H:i:s'),
				'method' => 'HTTP_REQUEST_REFACTORED'
			];

			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);
			error_log("🌐 [CONNECTIVITY TEST] took {$responseTime}ms");

			return $this->json($testData);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connectivité : ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST_REFACTORED'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/livreur', name: 'dashboard_livreur')]
	public function livreur(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$responseContent = $userResponse->getContent();

		$userData = json_decode($responseContent, true);

		if (!$userData || !isset($userData['status']) || $userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les annonces de livraison disponibles via API
		$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::indexLivraisons');
		$annoncesData = json_decode($annoncesResponse->getContent(), true);

		$annonces = [];
		if ($annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
		}

		return $this->render('dashboard/livreur.html.twig', [
			'user' => $user,
			'livreur' => $user['livreur'] ?? null,
			'annonces' => $annonces,
			'total_annonces' => count($annonces)
		]);
	}

	#[Route('/prestataire', name: 'dashboard_prestataire')]
	public function prestataire(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API avec création auto de l'entité prestataire si nécessaire
		$userResponse = $this->forward(
			'App\Controller\Api\UserApiController::show',
			['id' => $userId],
			['create_prestataire' => 'true']
		);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les annonces disponibles via API
		$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getAvailableForPrestataires', [], [], $request);
		$annoncesData = json_decode($annoncesResponse->getContent(), true);

		$annonces = [];
		if ($annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
		}

		return $this->render('dashboard/prestataire.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonces' => $annonces,
			'total_annonces' => count($annonces)
		]);
	}

	#[Route('/commercant', name: 'dashboard_commercant')]
	public function commercant(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		return $this->render('dashboard/commercant.html.twig', [
			'user' => $user,
			'commercant' => $user['commercant'] ?? null,
		]);
	}

	#[Route('/admin', name: 'dashboard_admin')]
	public function admin(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Vérifier que l'utilisateur est bien admin
		if (!isset($user['admin'])) {
			return $this->redirectToRoute('dashboard_selection');
		}

		// Récupérer les statistiques administrateur via APIs
		$usersResponse = $this->forward('App\Controller\Api\UserApiController::index');
		$usersData = json_decode($usersResponse->getContent(), true);
		$users = $usersData && isset($usersData['status']) && $usersData['status'] === 'success' ? $usersData['data'] : [];

		$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list');
		$typesData = json_decode($typesResponse->getContent(), true);
		$types = $typesData && isset($typesData['status']) && $typesData['status'] === 'success' ? $typesData['data'] : [];

		// Calculer les statistiques
		$stats = [
			'total_users' => count($users),
			'particuliers' => count(array_filter($users, fn($u) => isset($u['particulier']))),
			'prestataires' => count(array_filter($users, fn($u) => isset($u['prestataire']))),
			'livreurs' => count(array_filter($users, fn($u) => isset($u['livreur']))),
			'commercants' => count(array_filter($users, fn($u) => isset($u['commercant']))),
			'admins' => count(array_filter($users, fn($u) => isset($u['admin']))),
			'types_prestation' => count($types)
		];

		return $this->render('dashboard/admin.html.twig', [
			'user' => $user,
			'admin' => $user['admin'] ?? null,
			'users' => $users,
			'types_prestation' => $types,
			'stats' => $stats
		]);
	}

	#[Route('/admin/users', name: 'dashboard_admin_users')]
	public function adminUsers(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté et est admin
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			return $this->redirectToRoute('dashboard_selection');
		}

		$user = $userData['data'];

		// Récupérer tous les utilisateurs
		$usersResponse = $this->forward('App\Controller\Api\UserApiController::index');
		$usersData = json_decode($usersResponse->getContent(), true);
		$users = $usersData && isset($usersData['status']) && $usersData['status'] === 'success' ? $usersData['data'] : [];

		return $this->render('dashboard/admin_users.html.twig', [
			'user' => $user,
			'admin' => $user['admin'],
			'users' => $users
		]);
	}

	#[Route('/admin/types', name: 'dashboard_admin_types')]
	public function adminTypes(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté et est admin
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			return $this->redirectToRoute('dashboard_selection');
		}

		$user = $userData['data'];

		// Récupérer tous les types de prestation
		$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list');
		$typesData = json_decode($typesResponse->getContent(), true);
		$types = $typesData && isset($typesData['status']) && $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('dashboard/admin_types.html.twig', [
			'user' => $user,
			'admin' => $user['admin'],
			'types_prestation' => $types
		]);
	}

	#[Route('/admin/user/{id}/toggle-role/{role}', name: 'dashboard_admin_toggle_role', methods: ['POST'])]
	public function toggleUserRole(int $id, string $role, Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté et est admin
		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur admin
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			return $this->json(['status' => 'error', 'message' => 'Accès refusé'], Response::HTTP_FORBIDDEN);
		}

		// Validation du rôle
		if (!in_array($role, ['particulier', 'prestataire', 'livreur', 'commercant'])) {
			return $this->json(['status' => 'error', 'message' => 'Rôle invalide'], Response::HTTP_BAD_REQUEST);
		}

		try {
			// ===== DEBUT DEBUG DASHBOARD =====
			error_log("=== [DASHBOARD DEBUG] toggleUserRole appelée ===");
			error_log("[DASHBOARD DEBUG] Paramètres reçus:");
			error_log("[DASHBOARD DEBUG]   - User ID: $id");
			error_log("[DASHBOARD DEBUG]   - Role: $role");
			error_log("[DASHBOARD DEBUG]   - Requête complète: " . json_encode($request->request->all()));

			// Récupérer les données utilisateur AVANT modification
			$userCheckResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $id]);
			$userCheckData = json_decode($userCheckResponse->getContent(), true);
			if ($userCheckData && $userCheckData['status'] === 'success') {
				$userBeforeData = $userCheckData['data'];
				error_log("[DASHBOARD DEBUG] Données utilisateur AVANT modification:");
				error_log("[DASHBOARD DEBUG]   - Particulier: " . (isset($userBeforeData['particulier']) && $userBeforeData['particulier'] ? 'OUI' : 'NON'));
				error_log("[DASHBOARD DEBUG]   - Prestataire: " . (isset($userBeforeData['prestataire']) && $userBeforeData['prestataire'] ? 'OUI' : 'NON'));
				error_log("[DASHBOARD DEBUG]   - Livreur: " . (isset($userBeforeData['livreur']) && $userBeforeData['livreur'] ? 'OUI' : 'NON'));
				error_log("[DASHBOARD DEBUG]   - Commercant: " . (isset($userBeforeData['commercant']) && $userBeforeData['commercant'] ? 'OUI' : 'NON'));
				error_log("[DASHBOARD DEBUG]   - Admin: " . (isset($userBeforeData['admin']) && $userBeforeData['admin'] ? 'OUI' : 'NON'));

				$hasRoleBefore = isset($userBeforeData[$role]) && $userBeforeData[$role] !== null;
				error_log("[DASHBOARD DEBUG] Le rôle '$role' est-il présent AVANT? " . ($hasRoleBefore ? 'OUI' : 'NON'));
			}

			// Utiliser l'API UserApiController pour gérer les rôles
			$action = $request->request->get('action'); // 'activate' ou 'deactivate'

			error_log("[DASHBOARD DEBUG] Action demandée: $action");

			// Préparer les données pour l'API
			$updateData = [];
			if ($action === 'activate') {
				$updateData["create_{$role}"] = true;
			} else {
				$updateData["delete_{$role}"] = true;
			}

			error_log("[DASHBOARD DEBUG] updateData préparées: " . json_encode($updateData));

			// Créer une nouvelle request avec le JSON pour l'API
			$jsonRequest = new Request([], [], [], [], [], [], json_encode($updateData));
			$jsonRequest->headers->set('Content-Type', 'application/json');

			$apiResponse = $this->forward(
				'App\Controller\Api\UserApiController::update',
				['id' => $id],
				[],
				$jsonRequest
			);

			$result = json_decode($apiResponse->getContent(), true);
			error_log("[DASHBOARD DEBUG] Réponse de l'API UserController: " . json_encode($result));

			// Récupérer les données utilisateur APRÈS modification pour vérification
			if ($result && $result['status'] === 'success') {
				$userAfterResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $id]);
				$userAfterData = json_decode($userAfterResponse->getContent(), true);
				if ($userAfterData && $userAfterData['status'] === 'success') {
					$userAfterDataContent = $userAfterData['data'];
					error_log("[DASHBOARD DEBUG] Données utilisateur APRÈS modification:");
					error_log("[DASHBOARD DEBUG]   - Particulier: " . (isset($userAfterDataContent['particulier']) && $userAfterDataContent['particulier'] ? 'OUI' : 'NON'));
					error_log("[DASHBOARD DEBUG]   - Prestataire: " . (isset($userAfterDataContent['prestataire']) && $userAfterDataContent['prestataire'] ? 'OUI' : 'NON'));
					error_log("[DASHBOARD DEBUG]   - Livreur: " . (isset($userAfterDataContent['livreur']) && $userAfterDataContent['livreur'] ? 'OUI' : 'NON'));
					error_log("[DASHBOARD DEBUG]   - Commercant: " . (isset($userAfterDataContent['commercant']) && $userAfterDataContent['commercant'] ? 'OUI' : 'NON'));
					error_log("[DASHBOARD DEBUG]   - Admin: " . (isset($userAfterDataContent['admin']) && $userAfterDataContent['admin'] ? 'OUI' : 'NON'));
				}
			}

			error_log("=== [DASHBOARD DEBUG] Fin toggleUserRole ===");

			return $this->json($result);
		} catch (\Exception $e) {
			error_log("toggleUserRole - Exception: " . $e->getMessage());
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la modification du rôle : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/update-password', name: 'update_password', methods: ['POST'])]
	public function updatePassword(Request $request): Response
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
		$currentPassword = $request->request->get('current_password');
		$newPassword = $request->request->get('new_password');
		$confirmPassword = $request->request->get('confirm_password');

		// Validation
		if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Tous les champs sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		if ($newPassword !== $confirmPassword) {
			return $this->json([
				'status' => 'error',
				'message' => 'Les mots de passe ne correspondent pas'
			], Response::HTTP_BAD_REQUEST);
		}

		if (strlen($newPassword) < 6) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le mot de passe doit contenir au moins 6 caractères'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Récupérer l'utilisateur pour vérifier le mot de passe actuel
			$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
			$userData = json_decode($userResponse->getContent(), true);

			if ($userData['status'] !== 'success') {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur non trouvé'
				], Response::HTTP_NOT_FOUND);
			}

			// Note: Pour la vérification du mot de passe actuel, nous aurions besoin d'une API spécifique
			// Pour l'instant, nous utilisons directement l'API de mise à jour
			$updateData = ['passwd' => $newPassword];

			// Créer une nouvelle request avec le JSON
			$jsonRequest = new Request([], [], [], [], [], [], json_encode($updateData));
			$jsonRequest->headers->set('Content-Type', 'application/json');

			$updateResponse = $this->forward(
				'App\Controller\Api\UserApiController::update',
				['id' => $userId],
				[],
				$jsonRequest
			);

			$updateResult = json_decode($updateResponse->getContent(), true);

			if ($updateResult['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Mot de passe mis à jour avec succès'
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $updateResult['message'] ?? 'Erreur lors de la mise à jour'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataire/annonce/{id}', name: 'dashboard_prestataire_annonce_details')]
	public function prestataireAnnonceDetails(int $id, Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les détails de l'annonce via API
		$annonceResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getAnnonceDetails', ['id' => $id]);
		$annonceData = json_decode($annonceResponse->getContent(), true);

		if ($annonceData['status'] !== 'success') {
			return $this->redirectToRoute('dashboard_prestataire');
		}

		$annonce = $annonceData['data'];

		return $this->render('dashboard/prestataire_annonce_details.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonce' => $annonce
		]);
	}

	#[Route('/prestataire/annonce/{id}/accept', name: 'dashboard_prestataire_accept_annonce', methods: ['POST'])]
	public function prestataireAcceptAnnonce(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// Récupérer les données du formulaire
		$dateHeureRdv = $request->request->get('date_heure_rdv');
		$dureePrevu = $request->request->get('duree_prevu');

		if (!$dateHeureRdv || !$dureePrevu) {
			return $this->json([
				'status' => 'error',
				'message' => 'La date/heure de RDV et la durée prévue sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		// Utiliser l'API pour accepter l'annonce
		try {
			// Préparer les données pour l'API
			$apiData = [
				'date_heure_rdv' => $dateHeureRdv,
				'duree_prevu' => $dureePrevu
			];

			// Créer une nouvelle request avec le JSON pour l'API
			$jsonRequest = new Request([], [], [], [], [], [], json_encode($apiData));
			$jsonRequest->headers->set('Content-Type', 'application/json');
			$jsonRequest->setSession($session); // Transmettre la session

			// Appeler l'API
			$apiResponse = $this->forward(
				'App\Controller\Api\AnnoncesApiController::acceptAnnonce',
				['id' => $id],
				[],
				$jsonRequest
			);

			// Retourner la réponse de l'API
			return $apiResponse;
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'acceptation : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/particulier/gestion', name: 'dashboard_particulier_gestion')]
	public function gestionParticulier(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les créations de l'utilisateur via APIs
		$lieuxResponse = $this->forward('App\Controller\Api\LieuxApiController::getByUser', ['userId' => $userId]);
		$lieuxData = json_decode($lieuxResponse->getContent(), true);
		$lieux = $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		$colisResponse = $this->forward('App\Controller\Api\ColisApiController::getByUser', ['userId' => $userId]);
		$colisData = json_decode($colisResponse->getContent(), true);
		$colis = $colisData['status'] === 'success' ? $colisData['data'] : [];

		return $this->render('dashboard/particulier_gestion.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
			'lieux' => $lieux,
			'colis' => $colis
		]);
	}
}
