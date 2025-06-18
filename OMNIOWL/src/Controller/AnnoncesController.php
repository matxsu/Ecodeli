<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/annonces')]
class AnnoncesController extends AbstractController
{
	public function __construct() {}

	#[Route('/', name: 'annonces_list')]
	public function list(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer les annonces de l'utilisateur via API en passant user_id dans la requête
			$request->query->set('user_id', $userId);
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::index', [], $request->query->all());
			$data = json_decode($response->getContent(), true);

			if ($data['status'] === 'success') {
				return $this->render('annonces/list.html.twig', [
					'user' => ['id' => $userId],
					'annonces' => $data['data'],
				]);
			} else {
				$this->addFlash('error', 'Erreur lors de la récupération des annonces');
				return $this->redirectToRoute('dashboard_selection');
			}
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
			$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::index');
			$typesData = json_decode($typesResponse->getContent(), true);

			return $this->render('annonces/create.html.twig', [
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
				'type' => 'livraison',
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_debut' => $request->request->get('date_debut'),
				'date_fin' => $request->request->get('date_fin'),
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'lieu_arrivee_id' => intval($request->request->get('lieu_arrivee')),
				'colis_id' => intval($request->request->get('colis')),
				'user_id' => $userId
			];

			// Créer l'annonce via API
			$response = $this->httpClient->request('POST', 'http://localhost:727/api/annonces', [
				'json' => $annonceData
			]);

			$data = $response->toArray();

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
				'type' => 'prestation',
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_debut' => $request->request->get('date_debut'),
				'date_fin' => $request->request->get('date_fin'),
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'type_prestation_id' => intval($request->request->get('type_prestation')),
				'user_id' => $userId
			];

			// Créer l'annonce via API
			$response = $this->httpClient->request('POST', 'http://localhost:727/api/annonces', [
				'json' => $annonceData
			]);

			$data = $response->toArray();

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
				'type' => 'trajet',
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_debut' => $request->request->get('date_debut'),
				'date_fin' => $request->request->get('date_fin'),
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'lieu_arrivee_id' => intval($request->request->get('lieu_arrivee')),
				'nb_places' => intval($request->request->get('nb_places')),
				'user_id' => $userId
			];

			// Créer l'annonce via API
			$response = $this->httpClient->request('POST', 'http://localhost:727/api/annonces', [
				'json' => $annonceData
			]);

			$data = $response->toArray();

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

	#[Route('/{id}', name: 'annonces_show')]
	public function show(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		try {
			// Récupérer l'annonce via API
			$response = $this->httpClient->request('GET', "http://localhost:727/api/annonces/{$id}");
			$data = $response->toArray();

			if ($data['status'] === 'success') {
				return $this->render('annonces/show.html.twig', [
					'annonce' => $data['data']
				]);
			} else {
				$this->addFlash('error', 'Annonce non trouvée');
				return $this->redirectToRoute('annonces_list');
			}
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors de la récupération de l\'annonce');
			return $this->redirectToRoute('annonces_list');
		}
	}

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
			$annonceResponse = $this->httpClient->request('GET', "http://localhost:727/api/annonces/{$id}");
			$annonceData = $annonceResponse->toArray();

			if ($annonceData['status'] !== 'success') {
				$this->addFlash('error', 'Annonce non trouvée');
				return $this->redirectToRoute('annonces_list');
			}

			// Récupérer les données nécessaires pour le formulaire
			$lieuxResponse = $this->httpClient->request('GET', "http://localhost:727/api/lieux?user_id={$userId}&limit=100");
			$lieuxData = $lieuxResponse->toArray();

			$colisResponse = $this->httpClient->request('GET', "http://localhost:727/api/colis-personal?user_id={$userId}&limit=100");
			$colisData = $colisResponse->toArray();

			$typesResponse = $this->httpClient->request('GET', "http://localhost:727/api/types-prestation");
			$typesData = $typesResponse->toArray();

			return $this->render('annonces/edit.html.twig', [
				'annonce' => $annonceData['data'],
				'lieux' => $lieuxData['data'] ?? [],
				'colis' => $colisData['data'] ?? [],
				'types_prestation' => $typesData['data'] ?? [],
			]);
		} catch (\Exception $e) {
			$this->addFlash('error', 'Erreur lors du chargement de l\'annonce');
			return $this->redirectToRoute('annonces_list');
		}
	}

	#[Route('/{id}/update/livraison', name: 'annonces_update_livraison', methods: ['POST'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		return $this->updateAnnonce($id, $request, 'livraison');
	}

	#[Route('/{id}/update/prestation', name: 'annonces_update_prestation', methods: ['POST'])]
	public function updatePrestation(int $id, Request $request): JsonResponse
	{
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
			$response = $this->httpClient->request('DELETE', "http://localhost:727/api/annonces/{$id}");
			$data = $response->toArray();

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

	private function updateAnnonce(int $id, Request $request, string $type): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		try {
			// Préparer les données selon le type
			$annonceData = [
				'type' => $type,
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_debut' => $request->request->get('date_debut'),
				'date_fin' => $request->request->get('date_fin'),
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
				'user_id' => $userId
			];

			// Ajouter les champs spécifiques selon le type
			if ($type === 'livraison') {
				$annonceData['lieu_arrivee_id'] = intval($request->request->get('lieu_arrivee'));
				$annonceData['colis_id'] = intval($request->request->get('colis'));
			} elseif ($type === 'prestation') {
				$annonceData['type_prestation_id'] = intval($request->request->get('type_prestation'));
			} elseif ($type === 'trajet') {
				$annonceData['lieu_arrivee_id'] = intval($request->request->get('lieu_arrivee'));
				$annonceData['nb_places'] = intval($request->request->get('nb_places'));
			}

			// Mettre à jour l'annonce via API
			$response = $this->httpClient->request('PUT', "http://localhost:727/api/annonces/{$id}", [
				'json' => $annonceData
			]);

			$data = $response->toArray();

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
