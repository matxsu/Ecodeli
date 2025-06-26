<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Contrôleur pour la gestion des annonces
 * 
 * ⚠️ ORDRE DES ROUTES CRITIQUE :
 * 1. Routes statiques d'abord (/, /nouvelle)
 * 2. Routes avec paramètres spécifiques ensuite (/{id}/edit, /{id}/update/*, /{id}/delete)
 * 3. Route générale avec paramètre en DERNIER (/{id})
 */
#[Route('/annonces')]
class AnnoncesController extends AbstractController
{
	public function __construct()
	{
		error_log("🎯 CONTRÔLEUR ANNONCES CHARGÉ - " . date('Y-m-d H:i:s'));
	}

	// ==========================================
	// 📋 SECTION 1: ROUTES STATIQUES (sans paramètres)
	// ==========================================

	/**
	 * Liste des annonces
	 */
	#[Route('/', name: 'annonces_list')]
	public function list(Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_list");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer les annonces via API avec pagination
			$page = $request->query->getInt('page', 1);
			$limit = 10;

			$apiRequest = new Request();
			$apiRequest->query->set('page', $page);
			$apiRequest->query->set('limit', $limit);
			$apiRequest->query->set('user_id', $userId);

			$response = $this->forward('App\Controller\Api\AnnoncesApiController::index', [], $apiRequest->query->all());
			$data = json_decode($response->getContent(), true);

			if ($data && $data['status'] === 'success') {
				return $this->render('annonces/list.html.twig', [
					'annonces' => $data['data'],
					'pagination' => $data['pagination'] ?? [],
					'current_page' => $page,
				]);
			} else {
				$this->addFlash('error', 'Erreur lors de la récupération des annonces');
				return $this->render('annonces/list.html.twig', [
					'annonces' => [],
					'pagination' => [],
					'current_page' => 1,
				]);
			}
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur de connexion: ' . $e->getMessage());
			return $this->render('annonces/list.html.twig', [
				'annonces' => [],
				'pagination' => [],
				'current_page' => 1,
			]);
		}
	}

	/**
	 * Formulaire de création d'annonce
	 */
	#[Route('/nouvelle', name: 'annonces_create')]
	public function create(Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_create");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer les données nécessaires pour le formulaire
			$lieuxRequest = new Request();
			$lieuxRequest->query->set('user_id', $userId);
			$lieuxRequest->query->set('limit', 100);
			$lieuxResponse = $this->forward('App\Controller\Api\LieuxApiController::index', [], $lieuxRequest->query->all());
			$lieuxData = json_decode($lieuxResponse->getContent(), true);

			$colisRequest = new Request();
			$colisRequest->query->set('user_id', $userId);
			$colisRequest->query->set('limit', 100);
			$colisResponse = $this->forward('App\Controller\Api\ColisPersonalApiController::list', [], $colisRequest->query->all());
			$colisData = json_decode($colisResponse->getContent(), true);

			$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list');
			$typesData = json_decode($typesResponse->getContent(), true);

			// Transformer les données pour qu'elles correspondent au format attendu par le template
			$lieux = array_map(function ($lieu) {
				return [
					'id' => $lieu['id'],
					'ville' => $lieu['ville'],
					'nomRue' => $lieu['nom_rue'],
					'numRue' => $lieu['num_rue'],
					'codePostal' => $lieu['code_postal'],
					'compteSubmit' => ['id' => $lieu['compte_submit_id']]
				];
			}, $lieuxData['data'] ?? []);

			$colis = array_map(function ($col) {
				return [
					'id' => $col['id'],
					'nom' => $col['nom'],
					'poids' => $col['poids'],
					'fragile' => $col['fragile'],
					'compteSubmit' => ['id' => $col['compte_submit_id']]
				];
			}, $colisData['data'] ?? []);

			return $this->render('annonces/create.html.twig', [
				'lieux' => $lieux,
				'colis' => $colis,
				'types_prestation' => $typesData['data'] ?? [],
				'user' => ['id' => $userId],
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement des données : ' . $e->getMessage());
			return $this->render('annonces/create.html.twig', [
				'lieux' => [],
				'colis' => [],
				'types_prestation' => [],
				'user' => ['id' => $userId],
			]);
		}
	}

	// ==========================================
	// 📝 SECTION 2: ROUTES DE CRÉATION (POST)
	// ==========================================

	/**
	 * Création d'une annonce de livraison
	 */
	#[Route('/nouvelle/livraison', name: 'annonces_create_livraison', methods: ['POST'])]
	public function createLivraison(Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_create_livraison");
		return $this->createAnnonce($request, 'livraison');
	}

	/**
	 * Création d'une annonce de prestation
	 */
	#[Route('/nouvelle/prestation', name: 'annonces_create_prestation', methods: ['POST'])]
	public function createPrestation(Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_create_prestation");
		return $this->createAnnonce($request, 'prestation');
	}

	/**
	 * Création d'une annonce de trajet
	 */
	#[Route('/nouvelle/trajet', name: 'annonces_create_trajet', methods: ['POST'])]
	public function createTrajet(Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_create_trajet");
		return $this->createAnnonce($request, 'trajet');
	}

	// ==========================================
	// ⚙️ SECTION 3: ROUTES SPÉCIFIQUES AVEC PARAMÈTRES
	// ⚠️ DOIVENT ÊTRE AVANT LA ROUTE GÉNÉRALE /{id}
	// ==========================================

	/**
	 * Formulaire d'édition d'une annonce
	 */
	#[Route('/{id}/edit', name: 'annonces_edit', requirements: ['id' => '\d+'])]
	public function edit(int $id, Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_edit avec ID = $id");
		error_log("🔍 EDIT: Méthode HTTP = " . $request->getMethod());
		error_log("🔍 EDIT: URI = " . $request->getUri());
		error_log("🔍 EDIT: Path Info = " . $request->getPathInfo());

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer l'annonce via API
			$annonceResponse = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $id]);
			$annonceData = json_decode($annonceResponse->getContent(), true);

			if ($annonceData['status'] !== 'success') {
				$this->addFlash('error', 'Annonce non trouvée');
				return $this->redirectToRoute('annonces_list');
			}

			$annonce = $annonceData['data'];

			// ✅ VÉRIFICATION : Seules les annonces ACTIVES peuvent être modifiées
			if ($annonce['statut'] !== 'active') {
				$this->addFlash('error', 'Seules les annonces actives peuvent être modifiées. Statut actuel : ' . $annonce['statut']);
				return $this->redirectToRoute('annonces_show', ['id' => $id]);
			}

			// ✅ VÉRIFICATION : Seul l'auteur peut modifier son annonce
			if ($annonce['auteur']['id'] !== $userId) {
				$this->addFlash('error', 'Vous ne pouvez modifier que vos propres annonces');
				return $this->redirectToRoute('annonces_show', ['id' => $id]);
			}

			// Récupérer les données nécessaires pour le formulaire
			$lieuxRequest = new Request();
			$lieuxRequest->query->set('user_id', $userId);
			$lieuxRequest->query->set('limit', 100);
			$lieuxResponse = $this->forward('App\Controller\Api\LieuxApiController::index', [], $lieuxRequest->query->all());
			$lieuxData = json_decode($lieuxResponse->getContent(), true);

			$colisRequest = new Request();
			$colisRequest->query->set('user_id', $userId);
			$colisRequest->query->set('limit', 100);
			$colisResponse = $this->forward('App\Controller\Api\ColisPersonalApiController::list', [], $colisRequest->query->all());
			$colisData = json_decode($colisResponse->getContent(), true);

			$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list');
			$typesData = json_decode($typesResponse->getContent(), true);

			return $this->render('annonces/edit_simple.html.twig', [
				'annonce' => $annonce,
				'lieux' => $lieuxData['data'] ?? [],
				'colis' => $colisData['data'] ?? [],
				'types_prestation' => $typesData['data'] ?? [],
				'current_user_id' => $userId,
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement de l\'annonce : ' . $e->getMessage());
			return $this->redirectToRoute('annonces_list');
		}
	}

	/**
	 * Mise à jour d'une annonce de livraison
	 */
	#[Route('/{id}/update/livraison', name: 'annonces_update_livraison', methods: ['POST'], requirements: ['id' => '\d+'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_update_livraison avec ID = $id");
		return $this->updateAnnonce($id, $request, 'livraison');
	}

	/**
	 * Mise à jour d'une annonce de prestation
	 */
	#[Route('/{id}/update/prestation', name: 'annonces_update_prestation', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
	public function updatePrestation(int $id, Request $request): JsonResponse
	{
		error_log("🎯 ROUTE APPELÉE: updatePrestation avec ID = $id");
		error_log("🎯 MÉTHODE HTTP: " . $request->getMethod());
		error_log("🎯 CONTENT-TYPE: " . $request->headers->get('Content-Type'));
		error_log("🎯 BODY: " . $request->getContent());
		error_log("🎯 QUERY PARAMS: " . json_encode($request->query->all()));
		error_log("🎯 POST PARAMS: " . json_encode($request->request->all()));

		if ($request->getMethod() === 'GET') {
			return $this->json([
				'status' => 'info',
				'message' => 'Route accessible en GET - ID: ' . $id,
				'method' => $request->getMethod(),
				'url' => $request->getUri()
			]);
		}

		return $this->updateAnnonce($id, $request, 'prestation');
	}

	/**
	 * Mise à jour d'une annonce de trajet
	 */
	#[Route('/{id}/update/trajet', name: 'annonces_update_trajet', methods: ['POST'], requirements: ['id' => '\d+'])]
	public function updateTrajet(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_update_trajet avec ID = $id");
		return $this->updateAnnonce($id, $request, 'trajet');
	}

	/**
	 * Suppression d'une annonce
	 */
	#[Route('/{id}/delete', name: 'annonces_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		error_log("🔍 Route appelée: annonces_delete avec ID = $id");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		try {
			// Supprimer l'annonce via API
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::delete', ['id' => $id]);
			$data = json_decode($response->getContent(), true);

			if ($data['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Annonce supprimée avec succès'
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $data['message'] ?? 'Erreur lors de la suppression'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connexion: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	// ==========================================
	// 👁️ SECTION 4: ROUTE GÉNÉRALE (EN DERNIER !)
	// ⚠️ CETTE ROUTE DOIT ÊTRE LA DERNIÈRE CAR ELLE CAPTURE TOUT /{id}
	// ==========================================

	/**
	 * Affichage d'une annonce
	 * ⚠️ CETTE ROUTE DOIT ÊTRE EN DERNIER !
	 */
	#[Route('/{id}', name: 'annonces_show', requirements: ['id' => '\d+'])]
	public function show(int $id, Request $request): Response
	{
		error_log("🔍 Route appelée: annonces_show avec ID = $id");

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		try {
			// 🔍 DEBUG: Log de début
			error_log("🔍 DEBUG AnnoncesController::show - ID: $id");

			// Récupérer l'annonce via API
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $id]);
			$responseContent = $response->getContent();
			$data = json_decode($responseContent, true);

			// 🔍 DEBUG: Log de la réponse API
			error_log("🔍 DEBUG API Response: " . substr($responseContent, 0, 200) . "...");
			error_log("🔍 DEBUG Data parsed: " . json_encode(['status' => $data['status'] ?? 'null']));

			if ($data && $data['status'] === 'success') {
				$annonce = $data['data'];
				$prestationAcceptee = null;

				// Si c'est une prestation acceptée, récupérer les détails
				if ($annonce['type'] === 'prestation' && $annonce['statut'] === 'acceptee') {
					error_log("🔍 DEBUG: Prestation acceptée détectée, récupération des détails...");

					// Utiliser la nouvelle API pour récupérer les détails de la prestation acceptée
					// Cette API utilise l'ID de l'annonce générale
					$prestationResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getPrestationAcceptee', ['id' => $id]);
					$prestationData = json_decode($prestationResponse->getContent(), true);

					if ($prestationData && $prestationData['status'] === 'success') {
						$prestationAcceptee = $prestationData['data'];
						error_log("🔍 DEBUG: Prestation détails récupérés: " . json_encode($prestationAcceptee));
					} else {
						error_log("🔍 DEBUG: Échec de la récupération des détails de la prestation: " . ($prestationData['message'] ?? 'Erreur inconnue'));
					}
				}

				error_log("🔍 DEBUG: Rendering template with data");
				return $this->render('annonces/show.html.twig', [
					'annonce' => $annonce,
					'prestation_acceptee' => $prestationAcceptee
				]);
			} else {
				error_log("🔍 DEBUG: API returned error - " . ($data['message'] ?? 'unknown'));
				$this->addFlash('error', 'Annonce non trouvée - ' . ($data['message'] ?? 'Erreur API'));
				return $this->redirectToRoute('annonces_list');
			}
		} catch (\Exception $e) {
			error_log("🔍 DEBUG: Exception caught - " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
			$this->addFlash('error', 'Erreur lors de la récupération de l\'annonce: ' . $e->getMessage());
			return $this->redirectToRoute('annonces_list');
		}
	}

	// ==========================================
	// 🔧 SECTION 5: MÉTHODES PRIVÉES UTILITAIRES
	// ==========================================

	/**
	 * Méthode utilitaire pour créer une annonce
	 */
	private function createAnnonce(Request $request, string $type): JsonResponse
	{
		error_log("🔍 DEBUG createAnnonce: Début avec type = $type");
		error_log("🔍 DEBUG createAnnonce: Method = " . $request->getMethod());
		error_log("🔍 DEBUG createAnnonce: Content-Type = " . $request->headers->get('Content-Type'));
		error_log("🔍 DEBUG createAnnonce: Raw content = " . $request->getContent());

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			error_log("❌ DEBUG createAnnonce: User not authenticated");
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		error_log("🔍 DEBUG createAnnonce: User ID = $userId");

		try {
			// Récupérer les données du formulaire
			$formData = [];
			if ($request->getContentTypeFormat() === 'json') {
				$formData = json_decode($request->getContent(), true) ?: [];
				error_log("🔍 DEBUG createAnnonce: JSON data parsed");
			} else {
				// Données de formulaire classique (application/x-www-form-urlencoded)
				$formData = $request->request->all();
				error_log("🔍 DEBUG createAnnonce: Form data extracted");
			}

			error_log("🔍 DEBUG createAnnonce: Form data = " . json_encode($formData));

			// Transformer les données selon le format attendu par l'API
			$apiData = [
				'titre' => $formData['titre'] ?? '',
				'description' => $formData['description'] ?? '',
				'prix' => floatval($formData['prix'] ?? 0),
				'date_heure_debut' => $formData['date_debut'] ?? '',
				'auteur_id' => $userId, // Ajouter l'auteur automatiquement
			];

			// Ajouter date_fin si elle existe et n'est pas vide
			if (!empty($formData['date_fin'])) {
				$apiData['date_heure_fin'] = $formData['date_fin'];
			}

			// Ajouter les champs spécifiques selon le type
			if ($type === 'livraison') {
				$apiData['lieu_depart_id'] = intval($formData['lieu_depart'] ?? 0);
				$apiData['lieu_arrivee_id'] = intval($formData['lieu_arrivee'] ?? 0);
				$apiData['colis_id'] = intval($formData['colis'] ?? 0);
				error_log("🔍 DEBUG createAnnonce: Livraison data prepared");
			} elseif ($type === 'prestation') {
				$apiData['lieu_depart_id'] = intval($formData['lieu_depart'] ?? 0);
				$apiData['type_prestation_id'] = intval($formData['type_prestation'] ?? 0);
				error_log("🔍 DEBUG createAnnonce: Prestation data prepared");
				error_log("🔍 DEBUG createAnnonce: lieu_depart from form = " . ($formData['lieu_depart'] ?? 'MISSING'));
				error_log("🔍 DEBUG createAnnonce: lieu_depart_id converted = " . $apiData['lieu_depart_id']);
				error_log("🔍 DEBUG createAnnonce: type_prestation from form = " . ($formData['type_prestation'] ?? 'MISSING'));
				error_log("🔍 DEBUG createAnnonce: type_prestation_id converted = " . $apiData['type_prestation_id']);
			} elseif ($type === 'trajet') {
				$apiData['lieu_depart_id'] = intval($formData['lieu_depart'] ?? 0);
				$apiData['lieu_destination_id'] = intval($formData['lieu_destination'] ?? 0);
				$apiData['nombre_passager'] = intval($formData['nb_places'] ?? 1);
				error_log("🔍 DEBUG createAnnonce: Trajet data prepared");
			}

			error_log("🔍 DEBUG createAnnonce: Final API data = " . json_encode($apiData));

			// Créer une nouvelle requête avec les données transformées
			$apiRequest = new Request(
				[], // query
				[], // request
				[], // attributes
				[], // cookies
				[], // files
				['REQUEST_METHOD' => 'POST'], // server
				json_encode($apiData) // content
			);
			$apiRequest->headers->set('Content-Type', 'application/json');

			// Rediriger vers l'API appropriée selon le type
			$apiController = match ($type) {
				'livraison' => 'App\Controller\Api\AnnoncesApiController::createLivraison',
				'prestation' => 'App\Controller\Api\AnnoncesApiController::createPrestataire',
				'trajet' => 'App\Controller\Api\AnnoncesApiController::createTrajet',
				default => throw new \InvalidArgumentException("Type d'annonce invalide: $type")
			};

			error_log("🔍 DEBUG createAnnonce: Calling API controller = $apiController");

			$response = $this->forward($apiController, [], [], $apiRequest);
			$data = json_decode($response->getContent(), true);

			error_log("🔍 DEBUG createAnnonce: API response status = " . $response->getStatusCode());
			error_log("🔍 DEBUG createAnnonce: API response = " . json_encode($data));

			if ($data['status'] === 'success') {
				error_log("✅ DEBUG createAnnonce: Success, returning ID = " . $data['data']['id']);
				return $this->json([
					'status' => 'success',
					'message' => 'Annonce créée avec succès',
					'annonce_id' => $data['data']['id'], // Ajouter l'ID pour la redirection
					'redirect_url' => $this->generateUrl('annonces_show', ['id' => $data['data']['id']])
				]);
			} else {
				error_log("❌ DEBUG createAnnonce: API returned error = " . ($data['message'] ?? 'Unknown'));
				error_log("❌ DEBUG createAnnonce: API errors = " . json_encode($data['errors'] ?? []));
				return $this->json([
					'status' => 'error',
					'message' => $data['message'] ?? 'Erreur lors de la création',
					'errors' => $data['errors'] ?? []
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			error_log("❌ DEBUG createAnnonce: Exception = " . $e->getMessage());
			error_log("❌ DEBUG createAnnonce: Stack trace = " . $e->getTraceAsString());
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connexion: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Méthode utilitaire pour mettre à jour une annonce
	 */
	private function updateAnnonce(int $id, Request $request, string $type): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		try {
			// ✅ VÉRIFICATION : Récupérer l'annonce pour vérifier les permissions et le statut
			$annonceResponse = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $id]);
			$annonceData = json_decode($annonceResponse->getContent(), true);

			if ($annonceData['status'] !== 'success') {
				return $this->json(['status' => 'error', 'message' => 'Annonce non trouvée'], Response::HTTP_NOT_FOUND);
			}

			$annonce = $annonceData['data'];

			// ✅ VÉRIFICATION : Seules les annonces ACTIVES peuvent être modifiées
			if ($annonce['statut'] !== 'active') {
				return $this->json([
					'status' => 'error',
					'message' => 'Seules les annonces actives peuvent être modifiées. Statut actuel : ' . $annonce['statut']
				], Response::HTTP_FORBIDDEN);
			}

			// ✅ VÉRIFICATION : Seul l'auteur peut modifier son annonce
			if ($annonce['auteur']['id'] !== $userId) {
				return $this->json([
					'status' => 'error',
					'message' => 'Vous ne pouvez modifier que vos propres annonces'
				], Response::HTTP_FORBIDDEN);
			}

			// Parser les données JSON du body de la requête
			$jsonData = json_decode($request->getContent(), true);
			if (!$jsonData) {
				return $this->json([
					'status' => 'error',
					'message' => 'Données JSON invalides'
				], Response::HTTP_BAD_REQUEST);
			}

			// Préparer les données de mise à jour selon le type
			$updateData = [
				'titre' => $jsonData['titre'] ?? null,
				'description' => $jsonData['description'] ?? null,
				'prix' => isset($jsonData['prix']) ? floatval($jsonData['prix']) : null,
				'date_heure_debut' => $jsonData['date_debut'] ?? null,
				'lieu_depart_id' => isset($jsonData['lieu_depart']) ? intval($jsonData['lieu_depart']) : null,
			];

			// Ajouter date_fin seulement si elle n'est pas vide
			if (!empty($jsonData['date_fin'])) {
				$updateData['date_heure_fin'] = $jsonData['date_fin'];
			}

			// ✅ Déterminer l'ID spécialisé à utiliser pour la modification
			$specializedId = $annonce['specialized_id'] ?? null;
			if (!$specializedId) {
				return $this->json([
					'status' => 'error',
					'message' => 'ID spécialisé non trouvé pour cette annonce'
				], Response::HTTP_BAD_REQUEST);
			}

			// Ajouter les champs spécifiques selon le type
			if ($type === 'livraison') {
				$updateData['lieu_arrivee_id'] = isset($jsonData['lieu_arrivee']) ? intval($jsonData['lieu_arrivee']) : null;
				$updateData['colis_id'] = isset($jsonData['colis']) ? intval($jsonData['colis']) : null;
				$methodName = 'updateLivraison';
			} elseif ($type === 'prestation') {
				$updateData['type_prestation_id'] = isset($jsonData['type_prestation']) ? intval($jsonData['type_prestation']) : null;
				$methodName = 'updatePrestataire';
			} elseif ($type === 'trajet') {
				$updateData['lieu_destination_id'] = isset($jsonData['lieu_destination']) ? intval($jsonData['lieu_destination']) : null;
				$updateData['nombre_passager'] = isset($jsonData['nb_places']) ? intval($jsonData['nb_places']) : null;
				$methodName = 'updateTrajet';
			}

			// ✅ Utiliser l'ID spécialisé pour la modification
			$updateRequest = new Request([], [], [], [], [], ['REQUEST_METHOD' => 'PUT'], json_encode($updateData));
			$updateRequest->headers->set('Content-Type', 'application/json');
			$updateRequest->setMethod('PUT');

			// DEBUG TEMPORAIRE
			error_log("🔥 DEBUG CONTROLLER: Type = $type");
			error_log("🔥 DEBUG CONTROLLER: Method = $methodName");
			error_log("🔥 DEBUG CONTROLLER: Specialized ID = $specializedId");
			error_log("🔥 DEBUG CONTROLLER: Update data = " . json_encode($updateData));
			error_log("🔥 DEBUG CONTROLLER: JSON data original = " . json_encode($jsonData));
			error_log("🔥 DEBUG CONTROLLER: Request content = " . $request->getContent());
			error_log("🔥 DEBUG CONTROLLER: About to call API with data: " . json_encode($updateData));

			$response = $this->forward("App\Controller\Api\AnnoncesApiController::{$methodName}", ['id' => $specializedId], [], $updateRequest);

			$data = json_decode($response->getContent(), true);

			// DEBUG TEMPORAIRE
			error_log("🔥 DEBUG CONTROLLER: Response status = " . $response->getStatusCode());
			error_log("🔥 DEBUG CONTROLLER: Response data = " . json_encode($data));

			if ($data['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Annonce mise à jour avec succès'
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $data['message'] ?? 'Erreur lors de la mise à jour'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connexion: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
