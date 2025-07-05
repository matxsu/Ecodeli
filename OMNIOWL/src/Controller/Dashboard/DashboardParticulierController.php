<?php

namespace App\Controller\Dashboard;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/particulier')]
class DashboardParticulierController extends AbstractController
{
	private ApiClientService $apiClient;

	public function __construct(ApiClientService $apiClient)
	{
		$this->apiClient = $apiClient;
	}

	#[Route('', name: 'dashboard_particulier')]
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

		// 🔧 CORRECTION : Vérification de sécurité sans forcer l'existence du rôle admin
		if (!$userData || !is_array($userData) || !isset($userData['status']) || $userData['status'] !== 'success') {
			error_log("🚨 [DASHBOARD PARTICULIER] API call failed. UserData: " . print_r($userData, true));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : S'assurer que l'utilisateur a une entité PARTICULIER via API HTTP si nécessaire
		if (!isset($user['particulier']) || $user['particulier'] === null) {
			// Utiliser l'API HTTP pour créer/mettre à jour l'utilisateur avec l'entité particulier
			$updateResult = $this->apiClient->put('/api/users/' . $userId, [
				'particulier' => ['ville_habituelle' => '', 'code_postal' => '']
			]);

			if ($updateResult['status'] === 'success') {
				// Recharger les données utilisateur
				$userData = $this->apiClient->get('/api/users/' . $userId);
				$user = $userData['data'];
			} else {
				error_log("🚨 [DASHBOARD PARTICULIER] Failed to create particulier entity via HTTP");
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
			'api_response_time' => $responseTime,
			'using_http_requests' => true
		]);
	}

	#[Route('/profile/update', name: 'dashboard_particulier_update_profile', methods: ['POST'])]
	public function updateProfile(Request $request): JsonResponse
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
			// 🔄 NOUVEAU : Préparer les données pour l'API HTTP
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

			// 🔄 NOUVEAU : Mettre à jour via requête HTTP avec ApiClientService
			$startTime = microtime(true);
			$updateResult = $this->apiClient->put('/api/users/' . $userId, $updateData);
			$endTime = microtime(true);

			$responseTime = round(($endTime - $startTime) * 1000, 2);

			if ($updateResult['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Profil mis à jour avec succès (via HTTP)',
					'data' => $updateResult['data'],
					'api_response_time' => $responseTime
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $updateResult['message'] ?? 'Erreur lors de la mise à jour',
					'api_response_time' => $responseTime
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/gestion', name: 'dashboard_particulier_gestion')]
	public function gestion(Request $request): Response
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
			error_log("🚨 [GESTION PARTICULIER] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer les créations de l'utilisateur via requêtes HTTP
		$lieuxData = $this->apiClient->get('/api/lieux/user/' . $userId);
		$lieux = $lieuxData && $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		$colisData = $this->apiClient->get('/api/colis/user/' . $userId);
		$colis = $colisData && $colisData['status'] === 'success' ? $colisData['data'] : [];

		return $this->render('dashboard/particulier_gestion.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
			'lieux' => $lieux,
			'colis' => $colis,
			'using_http_requests' => true
		]);
	}

	#[Route('/annonces', name: 'annonces_list')]
	public function annoncesList(Request $request): Response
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
			error_log("🚨 [ANNONCES LIST] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer toutes les annonces via requête HTTP
		$annoncesData = $this->apiClient->get('/api/annonces');
		$annonces = $annoncesData && $annoncesData['status'] === 'success' ? $annoncesData['data'] : [];

		// Filtrer les annonces de l'utilisateur (si nécessaire côté client)
		$userAnnonces = array_filter($annonces, function ($annonce) use ($userId) {
			return isset($annonce['user_id']) && $annonce['user_id'] == $userId;
		});

		return $this->render('dashboard/annonces_list.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
			'annonces' => $userAnnonces,
			'total_annonces' => count($userAnnonces),
			'using_http_requests' => true
		]);
	}
}
