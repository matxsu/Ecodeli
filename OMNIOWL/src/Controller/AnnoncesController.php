<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\ANNONCESRepository;
use App\Entity\COMPTE;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/annonces')]
class AnnoncesController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private ANNONCESRepository $annoncesRepository;

	public function __construct(EntityManagerInterface $entityManager, ANNONCESRepository $annoncesRepository)
	{
		$this->entityManager = $entityManager;
		$this->annoncesRepository = $annoncesRepository;
	}
	#[Route('/', name: 'annonces_list')]
	public function list(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		try {
			// Récupérer l'utilisateur
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if (!$user) {
				$this->addFlash('error', 'Utilisateur non trouvé');
				return $this->redirectToRoute('dashboard_selection');
			}

			// Récupérer les annonces directement
			$annonces = $this->annoncesRepository->findBy(['auteur' => $user], ['timestamp_upload' => 'DESC']);

			// Transformer les données comme l'API le ferait
			$annoncesData = [];
			foreach ($annonces as $annonce) {
				$data = [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'statut' => $annonce->getStatut() ? $annonce->getStatut()->value : 'unknown',
					'timestamp_upload' => $annonce->getTimestampUpload() ? $annonce->getTimestampUpload()->format('Y-m-d H:i:s') : null,
					'date_heure_debut_intervalle' => $annonce->getDateHeureDebutIntervalle() ? $annonce->getDateHeureDebutIntervalle()->format('Y-m-d H:i:s') : null,
					'date_heure_fin_intervalle' => $annonce->getDateHeureFinIntervalle() ? $annonce->getDateHeureFinIntervalle()->format('Y-m-d H:i:s') : null,
				];

				// Ajouter les informations de l'auteur
				if ($annonce->getAuteur()) {
					$data['auteur'] = [
						'id' => $annonce->getAuteur()->getId(),
						'nom' => $annonce->getAuteur()->getNom(),
						'prenom' => $annonce->getAuteur()->getPrenom(),
						'email' => $annonce->getAuteur()->getEmail()
					];
				} else {
					$data['auteur'] = null;
				}

				// Ajouter les informations du lieu de départ
				if ($annonce->getLieuDepartConnu()) {
					$data['lieu_depart'] = [
						'id' => $annonce->getLieuDepartConnu()->getId(),
						'ville' => $annonce->getLieuDepartConnu()->getVille(),
						'code_postal' => $annonce->getLieuDepartConnu()->getCodePostal(),
						'adresse' => $annonce->getLieuDepartConnu()->getAdresse()
					];
				} else {
					$data['lieu_depart'] = null;
				}

				// Déterminer le type et les détails
				if ($annonce->getAnnonceLivraison()) {
					$data['type'] = 'livraison';
					$data['details'] = [];

					if ($annonce->getAnnonceLivraison()->getLieuArrivee()) {
						$data['details']['lieu_arrivee'] = [
							'id' => $annonce->getAnnonceLivraison()->getLieuArrivee()->getId(),
							'ville' => $annonce->getAnnonceLivraison()->getLieuArrivee()->getVille(),
							'adresse' => $annonce->getAnnonceLivraison()->getLieuArrivee()->getAdresse()
						];
					}

					if ($annonce->getAnnonceLivraison()->getColis()) {
						$data['details']['colis'] = [
							'id' => $annonce->getAnnonceLivraison()->getColis()->getId(),
							'nom' => $annonce->getAnnonceLivraison()->getColis()->getNom()
						];
					}
				} elseif ($annonce->getAnnoncePrestataire()) {
					$data['type'] = 'prestation';
					$data['details'] = [];

					if ($annonce->getAnnoncePrestataire()->getTypePresta()) {
						$data['details']['type_prestation'] = [
							'id' => $annonce->getAnnoncePrestataire()->getTypePresta()->getId(),
							'nom' => $annonce->getAnnoncePrestataire()->getTypePresta()->getNom()
						];
					}
				} elseif ($annonce->getAnnonceTrajet()) {
					$data['type'] = 'trajet';
					$data['details'] = [];

					if ($annonce->getAnnonceTrajet()->getLieuDestination()) {
						$data['details']['lieu_destination'] = [
							'id' => $annonce->getAnnonceTrajet()->getLieuDestination()->getId(),
							'ville' => $annonce->getAnnonceTrajet()->getLieuDestination()->getVille(),
							'adresse' => $annonce->getAnnonceTrajet()->getLieuDestination()->getAdresse()
						];
					}

					$data['details']['nb_places'] = $annonce->getAnnonceTrajet()->getNombrePassager();
				} else {
					$data['type'] = 'unknown';
					$data['details'] = null;
				}

				$annoncesData[] = $data;
			}

			return $this->render('annonces/list.html.twig', [
				'user' => ['id' => $userId],
				'annonces' => $annoncesData,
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

	#[Route('/{id}', name: 'annonces_show')]
	public function show(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		try {
			// Récupérer l'annonce via API
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $id]);
			$data = json_decode($response->getContent(), true);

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
			$annonceResponse = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $id]);
			$annonceData = json_decode($annonceResponse->getContent(), true);

			if ($annonceData['status'] !== 'success') {
				$this->addFlash('error', 'Annonce non trouvée');
				return $this->redirectToRoute('annonces_list');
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

			$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::index');
			$typesData = json_decode($typesResponse->getContent(), true);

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
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => floatval($request->request->get('prix')),
				'date_heure_debut' => $request->request->get('date_debut'),
				'date_heure_fin' => $request->request->get('date_fin'),
				'lieu_depart_id' => intval($request->request->get('lieu_depart')),
			];

			// Ajouter les champs spécifiques selon le type
			if ($type === 'livraison') {
				$annonceData['lieu_arrivee_id'] = intval($request->request->get('lieu_arrivee'));
				$annonceData['colis_id'] = intval($request->request->get('colis'));
				$methodName = 'updateLivraison';
			} elseif ($type === 'prestation') {
				$annonceData['type_prestation_id'] = intval($request->request->get('type_prestation'));
				$methodName = 'updatePrestataire';
			} elseif ($type === 'trajet') {
				$annonceData['lieu_destination_id'] = intval($request->request->get('lieu_arrivee'));
				$annonceData['nombre_passager'] = intval($request->request->get('nb_places'));
				$methodName = 'updateTrajet';
			}

			// Mettre à jour l'annonce via API
			$updateRequest = new Request([], [], [], [], [], [], json_encode($annonceData));
			$updateRequest->headers->set('Content-Type', 'application/json');
			$response = $this->forward("App\Controller\Api\AnnoncesApiController::{$methodName}", ['id' => $id], [], $updateRequest);

			$data = json_decode($response->getContent(), true);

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
