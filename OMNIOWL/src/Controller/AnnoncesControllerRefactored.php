<?php

namespace App\Controller;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * VERSION REFACTORISÉE du AnnoncesController
 * 
 * Cette version utilise ApiClientService pour faire de vraies requêtes HTTP
 * au lieu d'appels internes avec forward()
 */
#[Route('/annonces-refactored')]
class AnnoncesControllerRefactored extends AbstractController
{
	private ApiClientService $apiClient;

	public function __construct(ApiClientService $apiClient)
	{
		$this->apiClient = $apiClient;
	}

	// ==========================================
	// 📋 SECTION 1: ROUTES STATIQUES (sans paramètres)
	// ==========================================

	/**
	 * Liste des annonces
	 */
	#[Route('/', name: 'annonces_refactored_list')]
	public function list(Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_refactored_list");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// 🔄 NOUVEAU : Récupérer les annonces via requête HTTP
			$startTime = microtime(true);

			$filters = [
				'page' => $request->query->getInt('page', 1),
				'limit' => 10,
				'user_id' => $userId
			];

			$data = $this->apiClient->getAllAnnonces($filters);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);
			error_log("🔍 [ANNONCES REFACTORED] API call took: {$responseTime} ms");

			if ($data && $data['status'] === 'success') {
				return $this->render('annonces/list.html.twig', [
					'annonces' => $data['data'],
					'pagination' => $data['pagination'] ?? [],
					'current_page' => $filters['page'],
					'api_response_time' => $responseTime,
					'refactored_version' => true
				]);
			} else {
				$this->addFlash('error', 'Erreur lors de la récupération des annonces');
				return $this->render('annonces/list.html.twig', [
					'annonces' => [],
					'pagination' => [],
					'current_page' => 1,
					'refactored_version' => true
				]);
			}
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur de connexion: ' . $e->getMessage());
			return $this->render('annonces/list.html.twig', [
				'annonces' => [],
				'pagination' => [],
				'current_page' => 1,
				'refactored_version' => true
			]);
		}
	}

	/**
	 * Formulaire de création d'annonce
	 */
	#[Route('/nouvelle', name: 'annonces_refactored_create')]
	public function create(Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_refactored_create");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// 🔄 NOUVEAU : Récupérer les données via requêtes HTTP parallèles
			$startTime = microtime(true);

			// Note: Ces appels pourraient être parallélisés avec des requêtes simultanées
			$lieuxFilters = ['user_id' => $userId, 'limit' => 100];
			$lieuxData = $this->apiClient->get('/api/lieux', $lieuxFilters);

			$colisFilters = ['user_id' => $userId, 'limit' => 100];
			$colisData = $this->apiClient->get('/api/colis-personal', $colisFilters);

			$typesData = $this->apiClient->getAllTypesPrestation();

			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			// Les données sont déjà au bon format
			$lieux = $lieuxData['data'] ?? [];
			$colis = $colisData['data'] ?? [];

			return $this->render('annonces/create_simple_refactored.html.twig', [
				'lieux' => $lieux,
				'colis' => $colis,
				'types_prestation' => $typesData['data'] ?? [],
				'user' => ['id' => $userId],
				'api_response_time' => $responseTime,
				'refactored_version' => true
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement des données : ' . $e->getMessage());
			return $this->render('annonces/create_simple_refactored.html.twig', [
				'lieux' => [],
				'colis' => [],
				'types_prestation' => [],
				'user' => ['id' => $userId],
				'api_response_time' => 0,
				'refactored_version' => true
			]);
		}
	}

	// ==========================================
	// 📝 SECTION 2: ROUTES DE CRÉATION (POST)
	// ==========================================

	/**
	 * Création d'une annonce de livraison
	 */
	#[Route('/nouvelle/livraison', name: 'annonces_refactored_create_livraison', methods: ['POST'])]
	public function createLivraison(Request $request): JsonResponse
	{
		return $this->createAnnonce($request, 'livraison');
	}

	/**
	 * Création d'une annonce de prestation
	 */
	#[Route('/nouvelle/prestation', name: 'annonces_refactored_create_prestation', methods: ['POST'])]
	public function createPrestation(Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_refactored_create_prestation");
		return $this->createAnnonce($request, 'prestation');
	}

	/**
	 * Création d'une annonce de trajet
	 */
	#[Route('/nouvelle/trajet', name: 'annonces_refactored_create_trajet', methods: ['POST'])]
	public function createTrajet(Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_refactored_create_trajet");
		return $this->createAnnonce($request, 'trajet');
	}

	// ==========================================
	// ⚙️ SECTION 3: ROUTES SPÉCIFIQUES AVEC PARAMÈTRES
	// ==========================================

	/**
	 * Formulaire d'édition d'une annonce
	 */
	#[Route('/{id}/edit', name: 'annonces_refactored_edit', requirements: ['id' => '\d+'])]
	public function edit(int $id, Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_refactored_edit avec ID = $id");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// 🔄 NOUVEAU : Récupérer l'annonce via requête HTTP
			$startTime = microtime(true);
			$annonceData = $this->apiClient->getAnnonce($id);

			if (!$annonceData || $annonceData['status'] !== 'success') {
				throw new \Exception('Annonce non trouvée');
			}

			$annonce = $annonceData['data'];

			// Vérifier que l'utilisateur est propriétaire de l'annonce
			if ($annonce['user_id'] != $userId) {
				throw $this->createAccessDeniedException('Vous n\'avez pas le droit de modifier cette annonce');
			}

			// 🔄 NOUVEAU : Récupérer les données nécessaires via requêtes HTTP
			$lieuxFilters = ['user_id' => $userId, 'limit' => 100];
			$lieuxData = $this->apiClient->get('/api/lieux', $lieuxFilters);

			$colisFilters = ['user_id' => $userId, 'limit' => 100];
			$colisData = $this->apiClient->get('/api/colis-personal', $colisFilters);

			$typesData = $this->apiClient->getAllTypesPrestation();

			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			$lieux = $lieuxData['data'] ?? [];
			$colis = $colisData['data'] ?? [];

			return $this->render('annonces/edit_refactored.html.twig', [
				'annonce' => $annonce,
				'lieux' => $lieux,
				'colis' => $colis,
				'types_prestation' => $typesData['data'] ?? [],
				'api_response_time' => $responseTime,
				'refactored_version' => true
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement de l\'annonce : ' . $e->getMessage());
			return $this->redirectToRoute('annonces_refactored_list');
		}
	}

	/**
	 * Mise à jour d'une annonce de livraison
	 */
	#[Route('/{id}/update/livraison', name: 'annonces_refactored_update_livraison', methods: ['POST'], requirements: ['id' => '\d+'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_refactored_update_livraison avec ID = $id");
		return $this->updateAnnonce($id, $request, 'livraison');
	}

	/**
	 * Mise à jour d'une annonce de prestation
	 */
	#[Route('/{id}/update/prestation', name: 'annonces_refactored_update_prestation', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
	public function updatePrestation(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_refactored_update_prestation avec ID = $id");
		return $this->updateAnnonce($id, $request, 'prestation');
	}

	/**
	 * Mise à jour d'une annonce de trajet
	 */
	#[Route('/{id}/update/trajet', name: 'annonces_refactored_update_trajet', methods: ['POST'], requirements: ['id' => '\d+'])]
	public function updateTrajet(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_refactored_update_trajet avec ID = $id");
		return $this->updateAnnonce($id, $request, 'trajet');
	}

	/**
	 * Suppression d'une annonce
	 */
	#[Route('/{id}/delete', name: 'annonces_refactored_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_refactored_delete avec ID = $id");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		try {
			// 🔄 NOUVEAU : Supprimer via requête HTTP
			$startTime = microtime(true);
			$result = $this->apiClient->deleteAnnonce($id);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);

			return $this->json([
				'status' => $result['status'],
				'message' => $result['message'] ?? 'Opération terminée',
				'data' => $result['data'] ?? null,
				'api_response_time' => $responseTime,
				'method' => 'HTTP_REQUEST'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression: ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Affichage d'une annonce
	 */
	#[Route('/{id}', name: 'annonces_refactored_show', requirements: ['id' => '\d+'])]
	public function show(int $id, Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_refactored_show avec ID = $id");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// 🔄 NOUVEAU : Récupérer l'annonce via requête HTTP
			$startTime = microtime(true);
			$annonceData = $this->apiClient->getAnnonce($id);

			if (!$annonceData || $annonceData['status'] !== 'success') {
				throw new \Exception('Annonce non trouvée');
			}

			$annonce = $annonceData['data'];

			// 🔄 NOUVEAU : Récupérer des données additionnelles si nécessaire
			$prestationData = null;
			if (isset($annonce['type']) && $annonce['type'] === 'prestation') {
				$prestationResult = $this->apiClient->get("/api/annonces/{$id}/prestation-acceptee");
				if ($prestationResult['status'] === 'success') {
					$prestationData = $prestationResult['data'];
				}
			}

			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			return $this->render('annonces/show_refactored.html.twig', [
				'annonce' => $annonce,
				'prestation' => $prestationData,
				'user' => ['id' => $userId],
				'api_response_time' => $responseTime,
				'refactored_version' => true
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement de l\'annonce : ' . $e->getMessage());
			return $this->redirectToRoute('annonces_refactored_list');
		}
	}

	// ==========================================
	// 🔧 MÉTHODES PRIVÉES
	// ==========================================

	/**
	 * Méthode commune pour créer une annonce
	 */
	private function createAnnonce(Request $request, string $type): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer les données du formulaire
			$data = $request->request->all();
			$data['user_id'] = $userId;
			$data['type'] = $type;

			// 🔄 NOUVEAU : Créer l'annonce via requête HTTP
			$startTime = microtime(true);
			$result = $this->apiClient->post('/api/annonces', $data);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);

			return $this->json([
				'status' => $result['status'],
				'message' => $result['message'] ?? 'Opération terminée',
				'data' => $result['data'] ?? null,
				'api_response_time' => $responseTime,
				'method' => 'HTTP_REQUEST'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création: ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Méthode commune pour mettre à jour une annonce
	 */
	private function updateAnnonce(int $id, Request $request, string $type): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		try {
			// Récupérer les données du formulaire
			$data = $request->request->all();
			$data['type'] = $type;

			// 🔄 NOUVEAU : Mettre à jour l'annonce via requête HTTP
			$startTime = microtime(true);
			$result = $this->apiClient->updateAnnonce($id, $data);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);

			return $this->json([
				'status' => $result['status'],
				'message' => $result['message'] ?? 'Opération terminée',
				'data' => $result['data'] ?? null,
				'api_response_time' => $responseTime,
				'method' => 'HTTP_REQUEST'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage(),
				'method' => 'HTTP_REQUEST'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
