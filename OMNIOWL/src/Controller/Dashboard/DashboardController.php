<?php

namespace App\Controller\Dashboard;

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
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec ApiClientService
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		// 🐛 DEBUG : Ajouter des logs pour diagnostiquer
		error_log("🔍 [DASHBOARD SELECTION DEBUG] User ID: " . $userId);
		error_log("🔍 [DASHBOARD SELECTION DEBUG] API Response time: " . $responseTime . "ms");
		error_log("🔍 [DASHBOARD SELECTION DEBUG] Response status: " . $userData['status']);

		if (!$userData || !isset($userData['status']) || $userData['status'] !== 'success') {
			error_log("🚨 [DASHBOARD SELECTION DEBUG] API call failed. UserData: " . print_r($userData, true));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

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

		return $this->render('dashboard/selection.html.twig', [
			'user' => $user,
			'available_dashboards' => $availableDashboards,
			'available_types' => $availableTypes,
			'api_response_time' => $responseTime,
			'using_http_requests' => true
		]);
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

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec ApiClientService
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		if (!$userData || !isset($userData['status']) || $userData['status'] !== 'success') {
			error_log("🚨 [DASHBOARD LIVREUR] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer les annonces de livraison via requête HTTP
		$annoncesStartTime = microtime(true);
		$annoncesData = $this->apiClient->get('/api/annonces/livraisons');
		$annoncesEndTime = microtime(true);

		$annoncesResponseTime = round(($annoncesEndTime - $annoncesStartTime) * 1000, 2);

		$annonces = [];
		if ($annoncesData && $annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
		}

		return $this->render('dashboard/livreur.html.twig', [
			'user' => $user,
			'livreur' => $user['livreur'] ?? null,
			'annonces' => $annonces,
			'total_annonces' => count($annonces),
			'api_response_time' => $responseTime,
			'annonces_response_time' => $annoncesResponseTime,
			'using_http_requests' => true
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

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec ApiClientService
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		if (!$userData || $userData['status'] !== 'success') {
			error_log("🚨 [DASHBOARD COMMERCANT] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		return $this->render('dashboard/commercant.html.twig', [
			'user' => $user,
			'commercant' => $user['commercant'] ?? null,
			'api_response_time' => $responseTime,
			'using_http_requests' => true
		]);
	}

	#[Route('/update-password', name: 'update_password', methods: ['POST'])]
	public function updatePassword(Request $request): JsonResponse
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
			// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP
			$userData = $this->apiClient->get('/api/users/' . $userId);

			if (!$userData || $userData['status'] !== 'success') {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur non trouvé'
				], Response::HTTP_NOT_FOUND);
			}

			// Note: Pour la vérification du mot de passe actuel, nous aurions besoin d'une API spécifique
			// Pour l'instant, nous utilisons directement l'API de mise à jour
			$updateData = ['passwd' => $newPassword];

			// 🔄 NOUVEAU : Utiliser ApiClientService pour la mise à jour via requête HTTP
			$updateResult = $this->apiClient->put('/api/users/' . $userId, $updateData);

			if ($updateResult && $updateResult['status'] === 'success') {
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
}
