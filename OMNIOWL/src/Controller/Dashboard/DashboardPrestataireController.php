<?php

namespace App\Controller\Dashboard;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/prestataire')]
class DashboardPrestataireController extends AbstractController
{
	private ApiClientService $apiClient;

	public function __construct(ApiClientService $apiClient)
	{
		$this->apiClient = $apiClient;
	}

	#[Route('', name: 'dashboard_prestataire')]
	public function index(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP avec création auto prestataire
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId . '?create_prestataire=true');
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		if (!$userData || $userData['status'] !== 'success') {
			error_log("🚨 [DASHBOARD PRESTATAIRE] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer les annonces disponibles pour prestataires via requête HTTP
		$annoncesStartTime = microtime(true);
		$annoncesData = $this->apiClient->get('/api/annonces/prestataires');
		$annoncesEndTime = microtime(true);

		$annoncesResponseTime = round(($annoncesEndTime - $annoncesStartTime) * 1000, 2);

		$annonces = [];
		if ($annoncesData && $annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
		}

		return $this->render('dashboard/prestataire.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonces' => $annonces,
			'total_annonces' => count($annonces),
			'api_response_time' => $responseTime,
			'annonces_response_time' => $annoncesResponseTime,
			'using_http_requests' => true
		]);
	}

	#[Route('/annonce/{id}', name: 'dashboard_prestataire_annonce_details')]
	public function annonceDetails(int $id, Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP
		$userData = $this->apiClient->get('/api/users/' . $userId);

		if (!$userData || $userData['status'] !== 'success') {
			error_log("🚨 [PRESTATAIRE ANNONCE DETAILS] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer les détails de l'annonce via requête HTTP
		$annonceData = $this->apiClient->get('/api/annonces/' . $id);

		if (!$annonceData || $annonceData['status'] !== 'success') {
			error_log("🚨 [PRESTATAIRE ANNONCE DETAILS] Annonce API call failed: " . json_encode($annonceData));
			return $this->redirectToRoute('dashboard_prestataire');
		}

		$annonce = $annonceData['data'];

		return $this->render('dashboard/prestataire_annonce_details.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonce' => $annonce,
			'using_http_requests' => true
		]);
	}

	#[Route('/annonce/{id}/accept', name: 'dashboard_prestataire_accept_annonce', methods: ['POST'])]
	public function acceptAnnonce(int $id, Request $request): JsonResponse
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

		// 🔄 NOUVEAU : Utiliser ApiClientService pour accepter l'annonce via requête HTTP
		try {
			// Préparer les données pour l'API
			$apiData = [
				'date_heure_rdv' => $dateHeureRdv,
				'duree_prevu' => $dureePrevu
			];

			// Appeler l'API via requête HTTP
			$result = $this->apiClient->post('/api/annonces/' . $id . '/accept', $apiData);

			// Retourner la réponse de l'API
			return $this->json($result);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'acceptation : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
