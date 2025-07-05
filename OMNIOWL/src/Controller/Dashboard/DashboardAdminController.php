<?php

namespace App\Controller\Dashboard;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/admin')]
class DashboardAdminController extends AbstractController
{
	private ApiClientService $apiClient;

	public function __construct(ApiClientService $apiClient)
	{
		$this->apiClient = $apiClient;
	}

	#[Route('', name: 'dashboard_admin')]
	public function index(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec ApiClientService
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			error_log("🚨 [DASHBOARD ADMIN] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Vérifier que l'utilisateur est bien admin
		if (!isset($user['admin'])) {
			return $this->redirectToRoute('dashboard_selection');
		}

		// 🔄 NOUVEAU : Récupérer les statistiques administrateur via requêtes HTTP
		$usersStartTime = microtime(true);
		$usersData = $this->apiClient->get('/api/users');
		$usersEndTime = microtime(true);

		$usersResponseTime = round(($usersEndTime - $usersStartTime) * 1000, 2);

		$users = $usersData && isset($usersData['status']) && $usersData['status'] === 'success' ? $usersData['data'] : [];

		$typesStartTime = microtime(true);
		$typesData = $this->apiClient->get('/api/types-prestation');
		$typesEndTime = microtime(true);

		$typesResponseTime = round(($typesEndTime - $typesStartTime) * 1000, 2);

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
			'stats' => $stats,
			'api_response_time' => $responseTime,
			'users_response_time' => $usersResponseTime,
			'types_response_time' => $typesResponseTime,
			'using_http_requests' => true
		]);
	}

	#[Route('/users', name: 'dashboard_admin_users')]
	public function users(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté et est admin
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec ApiClientService
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			error_log("🚨 [DASHBOARD ADMIN USERS] API call failed: " . json_encode($userData));
			return $this->redirectToRoute('dashboard_selection');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer tous les utilisateurs via requête HTTP
		$usersStartTime = microtime(true);
		$usersData = $this->apiClient->get('/api/users');
		$usersEndTime = microtime(true);

		$usersResponseTime = round(($usersEndTime - $usersStartTime) * 1000, 2);

		$users = $usersData && isset($usersData['status']) && $usersData['status'] === 'success' ? $usersData['data'] : [];

		return $this->render('dashboard/admin_users.html.twig', [
			'user' => $user,
			'admin' => $user['admin'],
			'users' => $users,
			'api_response_time' => $responseTime,
			'users_response_time' => $usersResponseTime,
			'using_http_requests' => true
		]);
	}

	#[Route('/types', name: 'dashboard_admin_types')]
	public function types(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté et est admin
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec ApiClientService
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			error_log("🚨 [DASHBOARD ADMIN TYPES] API call failed: " . json_encode($userData));
			return $this->redirectToRoute('dashboard_selection');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer tous les types de prestation via requête HTTP
		$typesStartTime = microtime(true);
		$typesData = $this->apiClient->get('/api/types-prestation');
		$typesEndTime = microtime(true);

		$typesResponseTime = round(($typesEndTime - $typesStartTime) * 1000, 2);

		$types = $typesData && isset($typesData['status']) && $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('dashboard/admin_types.html.twig', [
			'user' => $user,
			'admin' => $user['admin'],
			'types_prestation' => $types,
			'api_response_time' => $responseTime,
			'types_response_time' => $typesResponseTime,
			'using_http_requests' => true
		]);
	}

	#[Route('/user/{id}/toggle-role/{role}', name: 'dashboard_admin_toggle_role', methods: ['POST'])]
	public function toggleUserRole(int $id, string $role, Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté et est admin
		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur admin via requête HTTP
		$userData = $this->apiClient->get('/api/users/' . $userId);

		// Vérification de sécurité pour éviter l'erreur null
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
			error_log("🚨 [DASHBOARD TOGGLE ROLE] API call failed: " . json_encode($userData));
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

			// 🔄 NOUVEAU : Récupérer les données utilisateur AVANT modification via requête HTTP
			$userCheckData = $this->apiClient->get('/api/users/' . $id);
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

			// 🔄 NOUVEAU : Utiliser ApiClientService pour la mise à jour via requête HTTP
			$result = $this->apiClient->put('/api/users/' . $id, $updateData);
			error_log("[DASHBOARD DEBUG] Réponse de l'API UserController: " . json_encode($result));

			// 🔄 NOUVEAU : Récupérer les données utilisateur APRÈS modification via requête HTTP
			if ($result && $result['status'] === 'success') {
				$userAfterData = $this->apiClient->get('/api/users/' . $id);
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
}
