<?php

namespace App\Controller;

use App\Service\ApiClientService;
use App\Service\MapService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/annonces')]
class AnnoncesController extends AbstractController
{
	private ApiClientService $apiClient;
	private MapService $mapService;

	public function __construct(ApiClientService $apiClient, MapService $mapService)
	{
		$this->apiClient = $apiClient;
		$this->mapService = $mapService;
	}

	#[Route('', name: 'annonces_index')]
	public function index(Request $request): Response
	{
		$session = $request->getSession();
		$userId = $session->get('user_id');

		// Récupérer toutes les annonces
		$page = $request->query->getInt('page', 1);
		$annoncesData = $this->apiClient->get('/api/annonces?page=' . $page);
		$annonces = $annoncesData && $annoncesData['status'] === 'success' ? $annoncesData['data'] : [];
		$pagination = $annoncesData['pagination'] ?? [];

		return $this->render('annonces/list.html.twig', [
			'annonces' => $annonces,
			'pagination' => $pagination,
			'current_page' => $page,
			'using_http_requests' => true
		]);
	}

	#[Route('/{id}', name: 'annonces_show', requirements: ['id' => '\d+'])]
	public function show(int $id, Request $request): Response
	{
		// Récupérer l'annonce via API
		$annonceData = $this->apiClient->get('/api/annonces/' . $id);
		if (!$annonceData || $annonceData['status'] !== 'success') {
			throw $this->createNotFoundException('Annonce non trouvée');
		}

		$annonce = $annonceData['data'];

		// 🗺️ Générer les données de carte
		$mapData = null;
		try {
			$mapData = $this->mapService->generateMapDataForAnnonce($annonce);
		} catch (\Exception $e) {
			// Si la génération de carte échoue, on continue sans carte
			error_log("🗺️ Erreur génération carte: " . $e->getMessage());
		}

		return $this->render('annonces/show.html.twig', [
			'annonce' => $annonce,
			'mapData' => $mapData, // 🗺️ Ajouter les données de carte
			'using_http_requests' => true
		]);
	}

	#[Route('/{id}/edit', name: 'annonces_edit', requirements: ['id' => '\d+'])]
	public function edit(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'annonce via API
		$annonceData = $this->apiClient->get('/api/annonces/' . $id);
		if (!$annonceData || $annonceData['status'] !== 'success') {
			throw $this->createNotFoundException('Annonce non trouvée');
		}

		$annonce = $annonceData['data'];

		// Vérifications de sécurité
		if ($annonce['auteur']['id'] !== $userId) {
			$this->addFlash('error', 'Vous ne pouvez modifier que vos propres annonces');
			return $this->redirectToRoute('annonces_show', ['id' => $id]);
		}

		if ($annonce['statut'] !== 'active') {
			$this->addFlash('error', 'Seules les annonces actives peuvent être modifiées');
			return $this->redirectToRoute('annonces_show', ['id' => $id]);
		}

		// Récupérer les données pour le formulaire
		$lieuxData = $this->apiClient->get('/api/lieux/user/' . $userId);
		$lieux = $lieuxData && $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		$colisData = $this->apiClient->get('/api/colis/user/' . $userId);
		$colis = $colisData && $colisData['status'] === 'success' ? $colisData['data'] : [];

		$typesData = $this->apiClient->get('/api/types-prestation');
		$types = $typesData && $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('annonces/edit_simple.html.twig', [
			'annonce' => $annonce,
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $types,
			'using_http_requests' => true
		]);
	}

	#[Route('/nouvelle', name: 'annonces_nouvelle')]
	public function nouvelle(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer les données nécessaires pour le formulaire via API
		$lieuxData = $this->apiClient->get('/api/lieux/user/' . $userId);
		$lieux = $lieuxData && $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		$colisData = $this->apiClient->get('/api/colis/user/' . $userId);
		$colis = $colisData && $colisData['status'] === 'success' ? $colisData['data'] : [];

		$typesData = $this->apiClient->get('/api/types-prestation');
		$types = $typesData && $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('annonces/create_simple.html.twig', [
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $types,
			'using_http_requests' => true
		]);
	}
}
