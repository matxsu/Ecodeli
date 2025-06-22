<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
// ✅ Imports Doctrine supprimés - tout passe par l'API

#[Route('/annonces')]
class AnnoncesController extends AbstractController
{
	public function __construct()
	{
		error_log("🎯 CONTRÔLEUR ANNONCES CHARGÉ");
	}
	// ✅ Plus de dépendances Doctrine dans les contrôleurs web
	// Tout passe par l'API maintenant

	#[Route('/', name: 'annonces_list')]
	public function list(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// ✅ Utiliser l'API pour récupérer l'utilisateur
			$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
			$userData = json_decode($userResponse->getContent(), true);

			if (!$userData || $userData['status'] !== 'success') {
				$this->addFlash('error', 'Utilisateur non trouvé');
				return $this->redirectToRoute('dashboard_selection');
			}

			$user = $userData['data'] ?? null;
			if (!$user) {
				$this->addFlash('error', 'Données utilisateur manquantes dans la réponse API');
				return $this->redirectToRoute('dashboard_selection');
			}

			// ✅ Utiliser l'API pour récupérer les annonces
			$annoncesRequest = new Request();
			$annoncesRequest->query->set('user_id', $userId);
			$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::index', [], $annoncesRequest->query->all());
			$annoncesData = json_decode($annoncesResponse->getContent(), true);

			$annonces = [];
			if ($annoncesData && $annoncesData['status'] === 'success') {
				$annonces = $annoncesData['data'] ?? [];
			}

			return $this->render('annonces/list.html.twig', [
				'user' => $user,
				'annonces' => $annonces,
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur de connexion: ' . $e->getMessage());
			return $this->redirectToRoute('dashboard_selection');
		}
	}

	#[Route('/nouvelle', name: 'annonces_create')]
	public function create(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer les lieux via API
			$lieuxRequest = new Request();
			$lieuxRequest->query->set('user_id', $userId);
			$lieuxRequest->query->set('limit', 100);
			$lieuxResponse = $this->forward('App\Controller\Api\LieuxApiController::index', [], $lieuxRequest->query->all());
			$lieuxData = json_decode($lieuxResponse->getContent(), true);

			// Récupérer les colis via API
			$colisRequest = new Request();
			$colisRequest->query->set('user_id', $userId);
			$colisRequest->query->set('limit', 100);
			$colisResponse = $this->forward('App\Controller\Api\ColisPersonalApiController::list', [], $colisRequest->query->all());
			$colisData = json_decode($colisResponse->getContent(), true);

			// Récupérer les types de prestation via API
			$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list');
			$typesData = json_decode($typesResponse->getContent(), true);

			return $this->render('annonces/create_simple.html.twig', [
				'user' => ['id' => $userId],
				'lieux' => $lieuxData['data'] ?? [],
				'colis' => $colisData['data'] ?? [],
				'types_prestation' => $typesData['data'] ?? [],
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement du formulaire: ' . $e->getMessage());
			return $this->redirectToRoute('annonces_list');
		}
	}

	#[Route('/nouvelle/livraison', name: 'annonces_create_livraison', methods: ['POST'])]
	public function createLivraison(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		try {
			// Préparer les données pour l'API
			$annonceData = [
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_heure_debut' => $request->request->get('date_debut'),
				'date_heure_fin' => $request->request->get('date_fin'),
				'auteur_id' => $userId,
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'lieu_arrivee_id' => intval($request->request->get('lieu_arrivee')),
				'colis_id' => intval($request->request->get('colis')),
			];

			// Créer l'annonce via API
			$createRequest = new Request([], [], [], [], [], [], json_encode($annonceData));
			$createRequest->headers->set('Content-Type', 'application/json');
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::createLivraison', [], [], $createRequest);

			$data = json_decode($response->getContent(), true);

			if ($data['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Annonce de livraison créée avec succès',
					'annonce_id' => $data['data']['id']
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $data['message'] ?? 'Erreur lors de la création'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connexion: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/nouvelle/prestation', name: 'annonces_create_prestation', methods: ['POST'])]
	public function createPrestation(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		try {
			// Préparer les données pour l'API
			$annonceData = [
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_heure_debut' => $request->request->get('date_debut'),
				'date_heure_fin' => $request->request->get('date_fin'),
				'auteur_id' => $userId,
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'type_prestation_id' => intval($request->request->get('type_prestation')),
			];

			// Créer l'annonce via API
			$createRequest = new Request([], [], [], [], [], [], json_encode($annonceData));
			$createRequest->headers->set('Content-Type', 'application/json');
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::createPrestataire', [], [], $createRequest);

			$data = json_decode($response->getContent(), true);

			if ($data['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Annonce de prestation créée avec succès',
					'annonce_id' => $data['data']['id']
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $data['message'] ?? 'Erreur lors de la création'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connexion: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/nouvelle/trajet', name: 'annonces_create_trajet', methods: ['POST'])]
	public function createTrajet(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		try {
			// Préparer les données pour l'API
			$annonceData = [
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_heure_debut' => $request->request->get('date_debut'),
				'date_heure_fin' => $request->request->get('date_fin'),
				'auteur_id' => $userId,
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'lieu_destination_id' => intval($request->request->get('lieu_arrivee')),
				'nombre_passager' => intval($request->request->get('nb_places')),
			];

			// Créer l'annonce via API
			$createRequest = new Request([], [], [], [], [], [], json_encode($annonceData));
			$createRequest->headers->set('Content-Type', 'application/json');
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::createTrajet', [], [], $createRequest);

			$data = json_decode($response->getContent(), true);

			if ($data['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Annonce de trajet créée avec succès',
					'annonce_id' => $data['data']['id']
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $data['message'] ?? 'Erreur lors de la création'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de connexion: ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	// ⚠️ ROUTES SPÉCIFIQUES D'ABORD - AVANT LA ROUTE GÉNÉRALE /{id}
	#[Route('/{id}/edit', name: 'annonces_edit')]
	public function edit(int $id, Request $request): Response
	{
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

	#[Route('/{id}/update/livraison', name: 'annonces_update_livraison', methods: ['POST'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		return $this->updateAnnonce($id, $request, 'livraison');
	}

	#[Route('/{id}/update/prestation', name: 'annonces_update_prestation', methods: ['GET', 'POST'])]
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

	#[Route('/{id}/update/trajet', name: 'annonces_update_trajet', methods: ['POST'])]
	public function updateTrajet(int $id, Request $request): JsonResponse
	{
		return $this->updateAnnonce($id, $request, 'trajet');
	}

	#[Route('/{id}/delete', name: 'annonces_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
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

	// ⚠️ ROUTE GÉNÉRALE EN DERNIER - APRÈS TOUTES LES ROUTES SPÉCIFIQUES
	#[Route('/{id}', name: 'annonces_show')]
	public function show(int $id, Request $request): Response
	{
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
