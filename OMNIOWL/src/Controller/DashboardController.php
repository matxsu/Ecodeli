<?php

namespace App\Controller;

use App\Service\ApiClientService;
use App\Service\MapService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
	private ApiClientService $apiClient;
	private MapService $mapService;

	public function __construct(ApiClientService $apiClient, MapService $mapService)
	{
		$this->apiClient = $apiClient;
		$this->mapService = $mapService;
	}

	#[Route('/selection', name: 'dashboard_selection')]
	public function selection(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId);
		$endTime = microtime(true);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		error_log("🔍 [DASHBOARD SELECTION DEBUG] User ID: " . $userId);
		error_log("🔍 [DASHBOARD SELECTION DEBUG] API Response time: " . $responseTime . "ms");
		error_log("🔍 [DASHBOARD SELECTION DEBUG] Response status: " . $userData['status']);

		if (!$userData || !isset($userData['status']) || $userData['status'] !== 'success') {
			error_log("🚨 [DASHBOARD SELECTION DEBUG] API call failed. UserData: " . print_r($userData, true));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Utiliser la structure simplifiée avec roles
		$userRoles = $user['roles'];

		// Convertir les rôles en format dashboard pour compatibilité avec le template
		$availableDashboards = [
			'particulier' => in_array('particulier', $userRoles),
			'livreur' => in_array('livreur', $userRoles),
			'prestataire' => in_array('prestataire', $userRoles),
			'commercant' => in_array('commercant', $userRoles),
			'admin' => in_array('admin', $userRoles)
		];

		return $this->render('dashboard/selection.html.twig', [
			'user' => $user,
			'available_dashboards' => $availableDashboards,
			'available_types' => $userRoles,
			'api_response_time' => $responseTime,
			'using_http_requests' => true
		]);
	}

	/*Partie Particulier*/

	#[Route('/particulier', name: 'dashboard_particulier')]
	public function particulier(Request $request): Response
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

		// ✅ NOUVEAU : Récupérer les événements à venir de l'utilisateur (avec type particulier)
		$evenementsData = $this->apiClient->get('/api/evenements/upcoming/' . $userId . '?user_type=particulier');
		$evenements = [];
		$statsEvenements = ['total' => 0, 'cette_semaine' => 0, 'ce_mois' => 0];

		if ($evenementsData && $evenementsData['status'] === 'success' && isset($evenementsData['data'])) {
			$evenements = $evenementsData['data'];
			$statsEvenements['total'] = count($evenements);

			$maintenant = new \DateTime();
			$finSemaine = clone $maintenant;
			$finSemaine->modify('sunday this week');
			$finMois = clone $maintenant;
			$finMois->modify('last day of this month');

			// Calculer les statistiques temporelles
			foreach ($evenements as $evenement) {
				$dateEvenement = new \DateTime($evenement['timestamp_debut']);

				if ($dateEvenement <= $finSemaine) {
					$statsEvenements['cette_semaine']++;
				}

				if ($dateEvenement <= $finMois) {
					$statsEvenements['ce_mois']++;
				}
			}
		}

		return $this->render('dashboard/particulier.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
			'member_since' => $memberSince,
			'api_response_time' => $responseTime,
			'using_http_requests' => true,
			// ✅ NOUVEAU : Données des événements à venir
			'evenements' => $evenements,
			'stats_evenements' => $statsEvenements
		]);
	}

	#[Route('/particulier/nouvelle-annonce', name: 'dashboard_particulier_nouvelle_annonce')]
	public function nouvelleAnnonce(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userData = $this->apiClient->get('/api/users/' . $userId);
		if (!$userData || $userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les données nécessaires pour le formulaire via API
		$lieuxData = $this->apiClient->get('/api/lieux/user/' . $userId);
		$lieux = $lieuxData && $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		$colisData = $this->apiClient->get('/api/colis/user/' . $userId);
		$colis = $colisData && $colisData['status'] === 'success' ? $colisData['data'] : [];

		$typesData = $this->apiClient->get('/api/types-prestation');
		$types = $typesData && $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('dashboard/particulier/nouvelle_annonce.html.twig', [
			'user' => $user,
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $types,
			'using_http_requests' => true
		]);
	}

	#[Route('/particulier/profile/update', name: 'dashboard_particulier_update_profile', methods: ['POST'])]
	public function updateParticulierProfile(Request $request): JsonResponse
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

	#[Route('/particulier/gestion', name: 'dashboard_particulier_gestion')]
	public function gestionParticulier(Request $request): Response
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

	#[Route('/particulier/mes-annonces', name: 'dashboard_particulier_mes_annonces')]
	public function mesAnnonces(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userData = $this->apiClient->get('/api/users/' . $userId);
		if (!$userData || $userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les annonces de l'utilisateur via API
		$page = $request->query->getInt('page', 1);
		$annoncesData = $this->apiClient->get('/api/annonces?user_id=' . $userId . '&page=' . $page);
		$annonces = $annoncesData && $annoncesData['status'] === 'success' ? $annoncesData['data'] : [];
		$pagination = $annoncesData['pagination'] ?? [];

		return $this->render('dashboard/particulier/mes_annonces.html.twig', [
			'user' => $user,
			'annonces' => $annonces,
			'pagination' => $pagination,
			'current_page' => $page,
			'using_http_requests' => true
		]);
	}

	#[Route('/particulier/planning', name: 'dashboard_particulier_planning')]
	public function planningParticulier(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userData = $this->apiClient->get('/api/users/' . $userId);
		if (!$userData || $userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer tous les événements à venir (avec type particulier)
		$evenementsData = $this->apiClient->get('/api/evenements/upcoming/' . $userId . '?user_type=particulier');
		$evenements = [];
		$statsEvenements = ['total' => 0, 'cette_semaine' => 0, 'ce_mois' => 0];

		if ($evenementsData && $evenementsData['status'] === 'success' && isset($evenementsData['data'])) {
			$evenements = $evenementsData['data'];
			$statsEvenements['total'] = count($evenements);

			$maintenant = new \DateTime();
			$finSemaine = clone $maintenant;
			$finSemaine->modify('sunday this week');
			$finMois = clone $maintenant;
			$finMois->modify('last day of this month');

			// Calculer les statistiques temporelles
			foreach ($evenements as $evenement) {
				$dateEvenement = new \DateTime($evenement['timestamp_debut']);

				if ($dateEvenement <= $finSemaine) {
					$statsEvenements['cette_semaine']++;
				}

				if ($dateEvenement <= $finMois) {
					$statsEvenements['ce_mois']++;
				}
			}
		}

		// Récupérer la vue hebdomadaire (avec type particulier)
		$weekData = $this->apiClient->get('/api/evenements/week/' . $userId . '?user_type=particulier');
		$weekEvents = $weekData && $weekData['status'] === 'success' ? $weekData['data'] : [];

		return $this->render('dashboard/particulier/planning.html.twig', [
			'user' => $user,
			'evenements' => $evenements,
			'stats_evenements' => $statsEvenements,
			'week_events' => $weekEvents,
			'using_http_requests' => true
		]);
	}

	/*Partie Livreur*/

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

		// 🔄 NOUVEAU : Récupérer les annonces de livraison ET de trajets disponibles via requête HTTP
		$annoncesStartTime = microtime(true);

		// Appel parallèle pour récupérer les livraisons et les trajets
		$annoncesLivraisonsData = $this->apiClient->get('/api/annonces/livraisons/available');
		$annoncesTrajetsData = $this->apiClient->get('/api/annonces/trajets/available');

		$annoncesEndTime = microtime(true);
		$annoncesResponseTime = round(($annoncesEndTime - $annoncesStartTime) * 1000, 2);

		// Traitement des annonces avec filtrage côté contrôleur
		$annonces = [];
		$mesAnnonces = [];
		$annoncesDisponibles = [];

		// Traiter les annonces de livraison
		if ($annoncesLivraisonsData && $annoncesLivraisonsData['status'] === 'success') {
			$annoncesLivraisons = $annoncesLivraisonsData['data'];

			foreach ($annoncesLivraisons as $annonce) {
				// Vérifier si c'est l'annonce de l'utilisateur connecté
				$estMonAnnonce = $annonce['auteur']['id'] == $userId;
				$aLivraison = $annonce['a_livraison'];

				// Marquer le statut pour le template
				$annonce['est_mon_annonce'] = $estMonAnnonce;
				$annonce['est_disponible'] = !$estMonAnnonce && !$aLivraison;
				$annonce['peut_accepter'] = !$estMonAnnonce && !$aLivraison;

				if ($estMonAnnonce) {
					$mesAnnonces[] = $annonce;
				} elseif (!$aLivraison) {
					$annoncesDisponibles[] = $annonce;
				}

				$annonces[] = $annonce;
			}
		}

		// Traiter les annonces de trajets
		if ($annoncesTrajetsData && $annoncesTrajetsData['status'] === 'success') {
			$annoncesTrajets = $annoncesTrajetsData['data'];

			foreach ($annoncesTrajets as $annonce) {
				// Vérifier si c'est l'annonce de l'utilisateur connecté
				$estMonAnnonce = $annonce['auteur']['id'] == $userId;
				$aTrajet = $annonce['a_trajet'];

				// Marquer le statut pour le template
				$annonce['est_mon_annonce'] = $estMonAnnonce;
				$annonce['est_disponible'] = !$estMonAnnonce && !$aTrajet;
				$annonce['peut_accepter'] = !$estMonAnnonce && !$aTrajet;

				if ($estMonAnnonce) {
					$mesAnnonces[] = $annonce;
				} elseif (!$aTrajet) {
					$annoncesDisponibles[] = $annonce;
				}

				$annonces[] = $annonce;
			}
		}

		// Trier toutes les annonces par date de upload (plus récentes en premier)
		usort($annonces, function ($a, $b) {
			return strtotime($b['timestamp_upload']) - strtotime($a['timestamp_upload']);
		});
		usort($mesAnnonces, function ($a, $b) {
			return strtotime($b['timestamp_upload']) - strtotime($a['timestamp_upload']);
		});
		usort($annoncesDisponibles, function ($a, $b) {
			return strtotime($b['timestamp_upload']) - strtotime($a['timestamp_upload']);
		});

		error_log("[DASHBOARD LIVREUR] Total annonces (livraisons + trajets): " . count($annonces));
		error_log("[DASHBOARD LIVREUR] Mes annonces: " . count($mesAnnonces));
		error_log("[DASHBOARD LIVREUR] Annonces disponibles: " . count($annoncesDisponibles));

		if (!$annoncesLivraisonsData || $annoncesLivraisonsData['status'] !== 'success') {
			error_log("[DASHBOARD LIVREUR] Erreur API livraisons: " . json_encode($annoncesLivraisonsData));
		}
		if (!$annoncesTrajetsData || $annoncesTrajetsData['status'] !== 'success') {
			error_log("[DASHBOARD LIVREUR] Erreur API trajets: " . json_encode($annoncesTrajetsData));
		}

		// ✅ NOUVEAU : Récupérer les événements à venir du livreur (livraisons/trajets acceptés)
		$evenementsData = $this->apiClient->get('/api/evenements/upcoming/' . $userId . '?user_type=livreur');
		$evenements = [];
		$statsEvenements = ['total' => 0, 'cette_semaine' => 0, 'ce_mois' => 0];

		if ($evenementsData && $evenementsData['status'] === 'success' && isset($evenementsData['data'])) {
			$evenements = $evenementsData['data'];
			$statsEvenements['total'] = count($evenements);

			$maintenant = new \DateTime();
			$finSemaine = clone $maintenant;
			$finSemaine->modify('sunday this week');
			$finMois = clone $maintenant;
			$finMois->modify('last day of this month');

			// Calculer les statistiques temporelles
			foreach ($evenements as $evenement) {
				$dateEvenement = new \DateTime($evenement['timestamp_debut']);

				if ($dateEvenement <= $finSemaine) {
					$statsEvenements['cette_semaine']++;
				}

				if ($dateEvenement <= $finMois) {
					$statsEvenements['ce_mois']++;
				}
			}
		}

		return $this->render('dashboard/livreur.html.twig', [
			'user' => $user,
			'livreur' => $user['livreur'] ?? null,
			'annonces' => $annonces,
			'mes_annonces' => $mesAnnonces,
			'annonces_disponibles' => $annoncesDisponibles,
			'total_annonces' => count($annonces),
			'total_mes_annonces' => count($mesAnnonces),
			'total_disponibles' => count($annoncesDisponibles),
			'api_response_time' => $responseTime,
			'annonces_response_time' => $annoncesResponseTime,
			'using_http_requests' => true,
			// ✅ NOUVEAU : Données des événements à venir
			'evenements' => $evenements,
			'stats_evenements' => $statsEvenements
		]);
	}

	/*Partie Conducteur*/

	#[Route('/conducteur', name: 'dashboard_conducteur')]
	public function conducteur(Request $request): Response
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
			error_log("🚨 [DASHBOARD CONDUCTEUR] API call failed: " . json_encode($userData));
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// 🔄 NOUVEAU : Récupérer les annonces de trajet disponibles via requête HTTP
		$annoncesStartTime = microtime(true);
		$annoncesData = $this->apiClient->get('/api/annonces/trajets/available');
		$annoncesEndTime = microtime(true);

		$annoncesResponseTime = round(($annoncesEndTime - $annoncesStartTime) * 1000, 2);

		// Traitement des annonces avec filtrage côté contrôleur
		$annonces = [];
		$mesAnnonces = [];
		$annoncesDisponibles = [];

		if ($annoncesData && $annoncesData['status'] === 'success') {
			$toutesLesAnnonces = $annoncesData['data'];

			foreach ($toutesLesAnnonces as $annonce) {
				// Vérifier si c'est l'annonce de l'utilisateur connecté
				$estMonAnnonce = $annonce['auteur']['id'] == $userId;
				$aTrajet = $annonce['a_trajet'];

				// Marquer le statut pour le template
				$annonce['est_mon_annonce'] = $estMonAnnonce;
				$annonce['est_disponible'] = !$estMonAnnonce && !$aTrajet;
				$annonce['peut_accepter'] = !$estMonAnnonce && !$aTrajet;

				if ($estMonAnnonce) {
					$mesAnnonces[] = $annonce;
				} elseif (!$aTrajet) {
					$annoncesDisponibles[] = $annonce;
				}

				$annonces[] = $annonce;
			}

			error_log("[DASHBOARD CONDUCTEUR] Total annonces: " . count($annonces));
			error_log("[DASHBOARD CONDUCTEUR] Mes annonces: " . count($mesAnnonces));
			error_log("[DASHBOARD CONDUCTEUR] Annonces disponibles: " . count($annoncesDisponibles));
		} else {
			error_log("[DASHBOARD CONDUCTEUR] Erreur API ou pas de données: " . json_encode($annoncesData));
		}

		return $this->render('dashboard/conducteur.html.twig', [
			'user' => $user,
			'conducteur' => $user['conducteur'] ?? null,
			'annonces' => $annonces,
			'mes_annonces' => $mesAnnonces,
			'annonces_disponibles' => $annoncesDisponibles,
			'total_annonces' => count($annonces),
			'total_mes_annonces' => count($mesAnnonces),
			'total_disponibles' => count($annoncesDisponibles),
			'api_response_time' => $responseTime,
			'annonces_response_time' => $annoncesResponseTime,
			'using_http_requests' => true
		]);
	}

	/*Partie Prestataire*/

	#[Route('/prestataire', name: 'dashboard_prestataire')]
	public function prestataire(Request $request): Response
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
		$annoncesData = $this->apiClient->get('/api/annonces/prestataires/available');
		$annoncesEndTime = microtime(true);

		$annoncesResponseTime = round(($annoncesEndTime - $annoncesStartTime) * 1000, 2);

		// Traitement des annonces avec filtrage côté contrôleur
		$annonces = [];
		$mesAnnonces = [];
		$annoncesDisponibles = [];

		if ($annoncesData && $annoncesData['status'] === 'success') {
			$toutesLesAnnonces = $annoncesData['data'];

			foreach ($toutesLesAnnonces as $annonce) {
				// Vérifier si c'est l'annonce de l'utilisateur connecté
				$estMonAnnonce = $annonce['auteur']['id'] == $userId;
				$aPrestation = $annonce['a_prestation'];

				// Marquer le statut pour le template
				$annonce['est_mon_annonce'] = $estMonAnnonce;
				$annonce['est_disponible'] = !$estMonAnnonce && !$aPrestation;
				$annonce['peut_accepter'] = !$estMonAnnonce && !$aPrestation;

				if ($estMonAnnonce) {
					$mesAnnonces[] = $annonce;
				} elseif (!$aPrestation) {
					$annoncesDisponibles[] = $annonce;
				}

				$annonces[] = $annonce;
			}

			error_log("[DASHBOARD PRESTATAIRE] Total annonces: " . count($annonces));
			error_log("[DASHBOARD PRESTATAIRE] Mes annonces: " . count($mesAnnonces));
			error_log("[DASHBOARD PRESTATAIRE] Annonces disponibles: " . count($annoncesDisponibles));
		} else {
			error_log("[DASHBOARD PRESTATAIRE] Erreur API ou pas de données: " . json_encode($annoncesData));
		}

		// ✅ NOUVEAU : Récupérer les événements à venir du prestataire (prestations acceptées)
		$evenementsData = $this->apiClient->get('/api/evenements/upcoming/' . $userId . '?user_type=prestataire');
		$evenements = [];
		$statsEvenements = ['total' => 0, 'cette_semaine' => 0, 'ce_mois' => 0];

		if ($evenementsData && $evenementsData['status'] === 'success' && isset($evenementsData['data'])) {
			$evenements = $evenementsData['data'];
			$statsEvenements['total'] = count($evenements);

			$maintenant = new \DateTime();
			$finSemaine = clone $maintenant;
			$finSemaine->modify('sunday this week');
			$finMois = clone $maintenant;
			$finMois->modify('last day of this month');

			// Calculer les statistiques temporelles
			foreach ($evenements as $evenement) {
				$dateEvenement = new \DateTime($evenement['timestamp_debut']);

				if ($dateEvenement <= $finSemaine) {
					$statsEvenements['cette_semaine']++;
				}

				if ($dateEvenement <= $finMois) {
					$statsEvenements['ce_mois']++;
				}
			}
		}

		return $this->render('dashboard/prestataire.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonces' => $annonces,
			'mes_annonces' => $mesAnnonces,
			'annonces_disponibles' => $annoncesDisponibles,
			'total_annonces' => count($annonces),
			'total_mes_annonces' => count($mesAnnonces),
			'total_disponibles' => count($annoncesDisponibles),
			'api_response_time' => $responseTime,
			'annonces_response_time' => $annoncesResponseTime,
			'using_http_requests' => true,
			// ✅ NOUVEAU : Données des événements à venir
			'evenements' => $evenements,
			'stats_evenements' => $statsEvenements
		]);
	}

	#[Route('/prestataire/debug', name: 'dashboard_prestataire_debug')]
	public function prestataireDebug(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur avec création auto prestataire
		$startTime = microtime(true);
		$userData = $this->apiClient->get('/api/users/' . $userId . '?create_prestataire=true');
		$endTime = microtime(true);
		$responseTime = round(($endTime - $startTime) * 1000, 2);

		if (!$userData || $userData['status'] !== 'success') {
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les annonces pour debug
		$annoncesStartTime = microtime(true);
		$annoncesData = $this->apiClient->get('/api/annonces/prestataires/available');
		$annoncesEndTime = microtime(true);
		$annoncesResponseTime = round(($annoncesEndTime - $annoncesStartTime) * 1000, 2);

		$annonces = [];
		if ($annoncesData && $annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
		}

		return $this->render('dashboard/debug_prestataire.html.twig', [
			'user' => $user,
			'annonces' => $annonces,
			'total_annonces' => count($annonces),
			'api_response_time' => $responseTime,
			'annonces_response_time' => $annoncesResponseTime,
		]);
	}

	#[Route('/prestataire/annonce/{id}', name: 'dashboard_prestataire_annonce_details')]
	public function prestataireAnnonceDetails(int $id, Request $request): Response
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

		// 🔄 NOUVEAU : Récupérer les détails de l'annonce prestataire via l'endpoint spécialisé
		$annonceData = $this->apiClient->get('/api/annonces/prestataires/' . $id . '/details');

		if (!$annonceData || $annonceData['status'] !== 'success') {
			error_log("🚨 [PRESTATAIRE ANNONCE DETAILS] Annonce prestataire API call failed: " . json_encode($annonceData));
			return $this->redirectToRoute('dashboard_prestataire');
		}

		$annonce = $annonceData['data'];

		// 🆕 Récupérer les propositions pour cette annonce (pour voir si le prestataire a déjà proposé)
		$propositions = [];
		$maProposition = null;
		// On sait déjà que c'est une prestation puisqu'on utilise l'API prestataires/{id}/details
		$session = $request->getSession();
		$userId = $session->get('user_id');
		$propositionsData = $this->apiClient->get('/api/annonces/prestataires/' . $id . '/propositions?user_id=' . $userId);
		if ($propositionsData && $propositionsData['status'] === 'success') {
			$propositions = $propositionsData['data']['propositions'] ?? [];

			// Trouver la DERNIÈRE proposition de ce prestataire (la plus récente)
			// Les propositions sont triées par timestamp DESC, donc la première trouvée sera la plus récente
			foreach ($propositions as $proposition) {
				if ($proposition['est_ma_proposition']) {
					$maProposition = $proposition;
					break; // Prendre la première trouvée car c'est la plus récente
				}
			}
		}

		// Déterminer si le prestataire peut faire une proposition
		$peutProposer = $annonce['statut'] === 'active' && (
			!$maProposition || // Pas de proposition existante
			($maProposition && $maProposition['statut'] === 'refusé') // Ou dernière proposition refusée
		);

		// 🗺️ Générer les données de carte
		$mapData = null;
		try {
			$mapData = $this->mapService->generateMapDataForAnnonce($annonce);
		} catch (\Exception $e) {
			error_log("🗺️ Erreur génération carte prestataire: " . $e->getMessage());
		}

		return $this->render('dashboard/prestataire_annonce_details.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonce' => $annonce,
			'ma_proposition' => $maProposition,
			'peut_proposer' => $peutProposer,
			'mapData' => $mapData, // 🗺️ Ajouter les données de carte
			'using_http_requests' => true
		]);
	}

	/**
	 * 🆕 NOUVELLE ROUTE : Prestataire fait une proposition sur une annonce
	 */
	#[Route('/prestataire/annonce/{id}/propose', name: 'dashboard_prestataire_propose_annonce', methods: ['POST'])]
	public function prestataireProposer(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$data = json_decode($request->getContent(), true);

		// 🆕 Ajouter l'ID utilisateur aux données
		$data['user_id'] = $userId;

		// Validation des données
		$requiredFields = ['date_heure_proposed'];
		foreach ($requiredFields as $field) {
			if (!isset($data[$field]) || empty($data[$field])) {
				return $this->json([
					'status' => 'error',
					'message' => "Le champ {$field} est obligatoire"
				], Response::HTTP_BAD_REQUEST);
			}
		}

		try {
			// Appeler l'API de proposition
			$result = $this->apiClient->post('/api/annonces/prestataires/' . $id . '/propose', $data);

			if ($result && $result['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Proposition envoyée avec succès',
					'data' => $result['data'] ?? []
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $result['message'] ?? 'Erreur lors de l\'envoi de la proposition'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'envoi de la proposition : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataire/annonce/{id}/accept', name: 'dashboard_prestataire_accept_annonce', methods: ['POST'])]
	public function prestataireAcceptAnnonce(int $id, Request $request): JsonResponse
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

			// Appeler l'API d'acceptation pour les prestations
			$result = $this->apiClient->post('/api/annonces/prestataires/' . $id . '/accept', $apiData);

			// Retourner la réponse de l'API
			return $this->json($result);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'acceptation : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/*Partie Commercant*/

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

	/*Partie Admin*/

	#[Route('/admin', name: 'dashboard_admin')]
	public function admin(Request $request): Response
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

	#[Route('/admin/users', name: 'dashboard_admin_users')]
	public function adminUsers(Request $request): Response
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

	#[Route('/admin/types', name: 'dashboard_admin_types')]
	public function adminTypes(Request $request): Response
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

	#[Route('/admin/user/{id}/toggle-role/{role}', name: 'dashboard_admin_toggle_role', methods: ['POST'])]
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

	#[Route('/update-password', name: 'update_password', methods: ['POST'])]
	public function updatePassword(Request $request): Response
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


	#[Route('/annonce/{id}', name: 'dashboard_annonce_show', requirements: ['id' => '\d+'])]
	public function annonceShow(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'annonce via API
		$annonceData = $this->apiClient->get('/api/annonces/' . $id);
		if (!$annonceData || $annonceData['status'] !== 'success') {
			$this->addFlash('error', 'Annonce non trouvée');
			return $this->redirectToRoute('dashboard_particulier_mes_annonces');
		}

		$annonce = $annonceData['data'];

		// Récupérer les détails de prestation si nécessaire
		$prestationAcceptee = null;
		if ($annonce['type'] === 'prestation' && $annonce['statut'] === 'acceptee') {
			$prestationData = $this->apiClient->get('/api/annonces/' . $id . '/prestation-acceptee');
			if ($prestationData && $prestationData['status'] === 'success') {
				$prestationAcceptee = $prestationData['data'];
			}
		}

		// 🆕 Récupérer les propositions selon le type d'annonce et si l'utilisateur est l'auteur
		$propositions = [];
		$estAuteurDashboard = (int)$annonce['auteur']['id'] === (int)$userId; // Fix: conversion en entier
		error_log("🔍 [DASHBOARD] Vérification auteur - Annonce auteur ID: " . $annonce['auteur']['id'] . " (type: " . gettype($annonce['auteur']['id']) . ")");
		error_log("🔍 [DASHBOARD] Vérification auteur - User ID: " . $userId . " (type: " . gettype($userId) . ")");
		error_log("🔍 [DASHBOARD] Est auteur: " . ($estAuteurDashboard ? 'OUI' : 'NON'));

		if ($estAuteurDashboard && isset($annonce['specialized_id'])) {
			$apiUrl = null;

			if ($annonce['type'] === 'prestation') {
				$apiUrl = '/api/annonces/prestataires/' . $annonce['specialized_id'] . '/propositions?user_id=' . $userId;
			} elseif ($annonce['type'] === 'livraison') {
				$apiUrl = '/api/annonces/livraisons/' . $annonce['specialized_id'] . '/propositions?user_id=' . $userId;
			} elseif ($annonce['type'] === 'trajet') {
				$apiUrl = '/api/annonces/trajets/' . $annonce['specialized_id'] . '/propositions?user_id=' . $userId;
			}

			if ($apiUrl) {
				error_log("🔍 [DEBUG PROPOSITIONS] URL API: " . $apiUrl);
				error_log("🔍 [DEBUG PROPOSITIONS] Annonce ID: " . $id);
				error_log("🔍 [DEBUG PROPOSITIONS] Specialized ID: " . $annonce['specialized_id']);
				error_log("🔍 [DEBUG PROPOSITIONS] Type: " . $annonce['type']);

				$propositionsData = $this->apiClient->get($apiUrl);
				error_log("🔍 [DEBUG PROPOSITIONS] API Response: " . json_encode($propositionsData, JSON_PRETTY_PRINT));

				if ($propositionsData && $propositionsData['status'] === 'success') {
					// Les prestations ont une structure différente
					if ($annonce['type'] === 'prestation') {
						$propositions = $propositionsData['data']['propositions'] ?? [];
					} else {
						$propositions = $propositionsData['data'] ?? [];
					}
					error_log("🔍 [DEBUG PROPOSITIONS] Propositions found: " . count($propositions));
				} else {
					error_log("🚨 [DEBUG PROPOSITIONS] API Error: " . json_encode($propositionsData));
				}
			}
		} else {
			error_log("🔍 [DEBUG PROPOSITIONS] Conditions non remplies - Type: " . $annonce['type'] . ", Auteur ID: " . $annonce['auteur']['id'] . ", User ID: " . $userId . ", specialized_id: " . ($annonce['specialized_id'] ?? 'manquant'));
		}

		// 🗺️ Générer les données de carte
		$mapData = null;
		try {
			$mapData = $this->mapService->generateMapDataForAnnonce($annonce);
		} catch (\Exception $e) {
			// Si la génération de carte échoue, on continue sans carte
			error_log("🗺️ Erreur génération carte: " . $e->getMessage());
		}

		return $this->render('dashboard/annonce_show.html.twig', [
			'annonce' => $annonce,
			'prestation_acceptee' => $prestationAcceptee,
			'propositions' => $propositions,
			'est_auteur' => $estAuteurDashboard, // Utiliser la variable corrigée
			'mapData' => $mapData, // 🗺️ Ajouter les données de carte
			'using_http_requests' => true
		]);
	}

	/**
	 * 🆕 NOUVELLE ROUTE : Répondre à une proposition depuis le dashboard
	 */
	#[Route('/annonce/proposition/{propositionId}/respond', name: 'dashboard_proposition_respond', methods: ['POST'])]
	public function propositionRespond(int $propositionId, Request $request): JsonResponse
	{
		// 🔍 DEBUG: Logger le début de la requête Dashboard
		error_log("🔍 [DASHBOARD RESPOND] === DEBUT DEBUG DASHBOARD RESPOND ===");
		error_log("🔍 [DASHBOARD RESPOND] Proposition ID: " . $propositionId);
		error_log("🔍 [DASHBOARD RESPOND] Request method: " . $request->getMethod());
		error_log("🔍 [DASHBOARD RESPOND] Request content: " . $request->getContent());

		$session = $request->getSession();

		if (!$session->has('user_id')) {
			error_log("🔍 [DASHBOARD RESPOND] ERROR: Session user_id manquant");
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		error_log("🔍 [DASHBOARD RESPOND] User ID from session: " . $userId);

		$data = json_decode($request->getContent(), true);
		error_log("🔍 [DASHBOARD RESPOND] Parsed data: " . json_encode($data));

		$reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'
		$messageRefus = $data['message_refus'] ?? null; // Message personnalisé de refus

		if (!in_array($reponse, ['accepter', 'refuser'])) {
			error_log("🔍 [DASHBOARD RESPOND] ERROR: Invalid response: " . $reponse);
			return $this->json([
				'status' => 'error',
				'message' => 'Réponse invalide'
			], Response::HTTP_BAD_REQUEST);
		}

		// 🆕 Inclure l'ID utilisateur et le message de refus dans les données envoyées à l'API
		$apiData = [
			'reponse' => $reponse,
			'user_id' => $userId
		];

		// Ajouter le message de refus si fourni
		if ($reponse === 'refuser' && $messageRefus) {
			$apiData['message_refus'] = $messageRefus;
		}

		error_log("🔍 [DASHBOARD RESPOND] API Data to send: " . json_encode($apiData));
		error_log("🔍 [DASHBOARD RESPOND] API URL: /api/annonces/propositions/" . $propositionId . "/respond");

		// Faire appel à l'API pour répondre à la proposition
		$responseData = $this->apiClient->post('/api/annonces/propositions/' . $propositionId . '/respond', $apiData);

		error_log("🔍 [DASHBOARD RESPOND] API Response: " . json_encode($responseData));

		if ($responseData && $responseData['status'] === 'success') {
			error_log("🔍 [DASHBOARD RESPOND] ✅ SUCCESS");
			return $this->json([
				'status' => 'success',
				'message' => $reponse === 'accepter' ? 'Proposition acceptée avec succès' : 'Proposition refusée',
				'data' => $responseData['data'] ?? []
			]);
		} else {
			error_log("🔍 [DASHBOARD RESPOND] ❌ ERROR: " . json_encode($responseData));
			return $this->json([
				'status' => 'error',
				'message' => $responseData['message'] ?? 'Erreur lors du traitement de la proposition'
			], Response::HTTP_BAD_REQUEST);
		}
	}

	/**
	 * 🔄 NOUVEAU : Route pour éditer une annonce via dashboard
	 */
	#[Route('/annonce/{id}/edit', name: 'dashboard_annonce_edit', requirements: ['id' => '\d+'])]
	public function annonceEdit(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'annonce via API
		$annonceData = $this->apiClient->get('/api/annonces/' . $id);
		if (!$annonceData || $annonceData['status'] !== 'success') {
			$this->addFlash('error', 'Annonce non trouvée');
			return $this->redirectToRoute('dashboard_particulier_mes_annonces');
		}

		$annonce = $annonceData['data'];

		// Vérifications de sécurité
		if ($annonce['auteur']['id'] !== $userId) {
			$this->addFlash('error', 'Vous ne pouvez modifier que vos propres annonces');
			return $this->redirectToRoute('dashboard_annonce_show', ['id' => $id]);
		}

		if ($annonce['statut'] !== 'active') {
			$this->addFlash('error', 'Seules les annonces actives peuvent être modifiées');
			return $this->redirectToRoute('dashboard_annonce_show', ['id' => $id]);
		}

		// Récupérer les données pour le formulaire
		$lieuxData = $this->apiClient->get('/api/lieux/user/' . $userId);
		$lieux = $lieuxData && $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		// Debug: afficher les réponses des APIs
		error_log("[ANNONCE EDIT] Réponse API lieux: " . json_encode($lieuxData, JSON_PRETTY_PRINT));
		error_log("[ANNONCE EDIT] Nombre de lieux récupérés: " . count($lieux));

		$colisData = $this->apiClient->get('/api/colis/user/' . $userId);
		$colis = $colisData && $colisData['status'] === 'success' ? $colisData['data'] : [];

		error_log("[ANNONCE EDIT] Réponse API colis: " . json_encode($colisData, JSON_PRETTY_PRINT));
		error_log("[ANNONCE EDIT] Nombre de colis récupérés: " . count($colis));

		$typesData = $this->apiClient->get('/api/types-prestation');
		$types = $typesData && $typesData['status'] === 'success' ? $typesData['data'] : [];

		error_log("[ANNONCE EDIT] Réponse API types: " . json_encode($typesData, JSON_PRETTY_PRINT));
		error_log("[ANNONCE EDIT] Nombre de types récupérés: " . count($types));

		return $this->render('dashboard/annonce_edit.html.twig', [
			'annonce' => $annonce,
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $types,
			'using_http_requests' => true
		]);
	}

	/**
	 * 🆕 NOUVELLE ROUTE : Annuler une prestation acceptée
	 */
	#[Route('/annonce/{id}/cancel-prestation', name: 'dashboard_cancel_prestation', methods: ['POST'])]
	public function cancelPrestation(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// Récupérer l'annonce pour vérifier les permissions
		$annonceData = $this->apiClient->get('/api/annonces/' . $id);
		if (!$annonceData || $annonceData['status'] !== 'success') {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceData['data'];

		// Vérifications de sécurité
		if ((int)$annonce['auteur']['id'] !== (int)$userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous ne pouvez annuler que vos propres prestations'
			], Response::HTTP_FORBIDDEN);
		}

		if ($annonce['statut'] !== 'acceptee') {
			return $this->json([
				'status' => 'error',
				'message' => 'Seules les prestations acceptées peuvent être annulées'
			], Response::HTTP_BAD_REQUEST);
		}

		// Faire appel à l'API pour annuler la prestation
		$apiData = [
			'user_id' => $userId,
			'raison' => 'Annulation demandée par le particulier depuis le dashboard'
		];

		$responseData = $this->apiClient->post('/api/annonces/' . $id . '/cancel-prestation', $apiData);

		if ($responseData && $responseData['status'] === 'success') {
			return $this->json([
				'status' => 'success',
				'message' => 'Prestation annulée avec succès',
				'data' => $responseData['data'] ?? []
			]);
		} else {
			return $this->json([
				'status' => 'error',
				'message' => $responseData['message'] ?? 'Erreur lors de l\'annulation de la prestation'
			], Response::HTTP_BAD_REQUEST);
		}
	}

	// ================================
	// 🆕 NOUVELLES ROUTES : Propositions pour livraisons et trajets
	// ================================

	/**
	 * 🚀 NOUVELLE ROUTE : Créer une proposition de livraison
	 */
	#[Route('/annonce/livraison/{id}/propose', name: 'dashboard_livraison_propose', methods: ['POST'])]
	public function livraisonPropose(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$data = json_decode($request->getContent(), true);

		// Préparer les données pour l'API avec les nouveaux champs
		$propositionData = [
			'user_id' => $userId,
			'message' => $data['message'] ?? '',
			'date_heure_proposed' => $data['date_heure_proposed'] ?? null,
			'date_heure_fin_proposed' => $data['date_heure_fin_proposed'] ?? null,
			'lieu_arrivee_proposed_id' => $data['lieu_arrivee_proposed_id'] ?? null,
			'prix_propose' => $data['prix_propose'] ?? null
		];

		// 🔍 DEBUG : Logger les données avant envoi à l'API
		error_log("🔍 [DASHBOARD PROPOSITION] Données reçues du frontend: " . json_encode($data, JSON_PRETTY_PRINT));
		error_log("🔍 [DASHBOARD PROPOSITION] Données envoyées à l'API: " . json_encode($propositionData, JSON_PRETTY_PRINT));

		// Appeler l'API pour créer la proposition
		$response = $this->apiClient->post('/api/annonces/livraisons/' . $id . '/propose', $propositionData);

		// 🔍 DEBUG : Logger la réponse de l'API
		error_log("🔍 [DASHBOARD PROPOSITION] Réponse API: " . json_encode($response, JSON_PRETTY_PRINT));

		if (!$response || $response['status'] !== 'success') {
			return $this->json([
				'status' => 'error',
				'message' => $response['message'] ?? 'Erreur lors de la création de la proposition'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}

		return $this->json([
			'status' => 'success',
			'message' => 'Proposition envoyée avec succès',
			'data' => $response['data']
		]);
	}

	/**
	 * 🚀 NOUVELLE ROUTE : Créer une proposition de trajet
	 */
	#[Route('/annonce/trajet/{id}/propose', name: 'dashboard_trajet_propose', methods: ['POST'])]
	public function trajetPropose(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$data = json_decode($request->getContent(), true);

		// Préparer les données pour l'API avec les nouveaux champs
		$propositionData = [
			'user_id' => $userId,
			'message' => $data['message'] ?? '',
			'date_heure_proposed' => $data['date_heure_proposed'] ?? null,
			'date_heure_fin_proposed' => $data['date_heure_fin_proposed'] ?? null
		];

		// Appeler l'API pour créer la proposition
		$response = $this->apiClient->post('/api/annonces/trajets/' . $id . '/propose', $propositionData);

		if (!$response || $response['status'] !== 'success') {
			return $this->json([
				'status' => 'error',
				'message' => $response['message'] ?? 'Erreur lors de la création de la proposition'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}

		return $this->json([
			'status' => 'success',
			'message' => 'Proposition envoyée avec succès',
			'data' => $response['data']
		]);
	}

	/**
	 * 🚀 NOUVELLE ROUTE : Répondre à une proposition de livraison depuis le dashboard
	 */
	#[Route('/annonce/livraison/proposition/{propositionId}/respond', name: 'dashboard_livraison_proposition_respond', methods: ['POST'])]
	public function livraisonPropositionRespond(int $propositionId, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$data = json_decode($request->getContent(), true);
		$reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'
		$messageRefus = $data['message_refus'] ?? null; // Message personnalisé de refus

		if (!in_array($reponse, ['accepter', 'refuser'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'Réponse invalide'
			], Response::HTTP_BAD_REQUEST);
		}

		// Inclure l'ID utilisateur et le message de refus dans les données envoyées à l'API
		$apiData = [
			'reponse' => $reponse,
			'user_id' => $userId
		];

		// Ajouter le message de refus si fourni
		if ($reponse === 'refuser' && $messageRefus) {
			$apiData['message_refus'] = $messageRefus;
		}

		// Faire appel à l'API pour répondre à la proposition de livraison
		$responseData = $this->apiClient->post('/api/annonces/livraisons/propositions/' . $propositionId . '/respond', $apiData);

		if ($responseData && $responseData['status'] === 'success') {
			$message = $reponse === 'accepter' ? 'Proposition de livraison acceptée avec succès' : 'Proposition de livraison refusée';

			// Ajouter l'info sur la nouvelle annonce créée si elle existe
			if ($reponse === 'accepter' && isset($responseData['data']['nouvelle_annonce_creee'])) {
				$message = $responseData['message']; // Utiliser le message complet de l'API qui inclut l'info sur la nouvelle annonce
			}

			return $this->json([
				'status' => 'success',
				'message' => $message,
				'data' => $responseData['data'] ?? []
			]);
		} else {
			return $this->json([
				'status' => 'error',
				'message' => $responseData['message'] ?? 'Erreur lors du traitement de la proposition de livraison'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🚀 NOUVELLE ROUTE : Répondre à une proposition de trajet depuis le dashboard
	 */
	#[Route('/annonce/trajet/proposition/{propositionId}/respond', name: 'dashboard_trajet_proposition_respond', methods: ['POST'])]
	public function trajetPropositionRespond(int $propositionId, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$data = json_decode($request->getContent(), true);
		$reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'
		$messageRefus = $data['message_refus'] ?? null; // Message personnalisé de refus

		if (!in_array($reponse, ['accepter', 'refuser'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'Réponse invalide'
			], Response::HTTP_BAD_REQUEST);
		}

		// Inclure l'ID utilisateur et le message de refus dans les données envoyées à l'API
		$apiData = [
			'reponse' => $reponse,
			'user_id' => $userId
		];

		// Ajouter le message de refus si fourni
		if ($reponse === 'refuser' && $messageRefus) {
			$apiData['message_refus'] = $messageRefus;
		}

		// Faire appel à l'API pour répondre à la proposition de trajet
		$responseData = $this->apiClient->post('/api/annonces/trajets/propositions/' . $propositionId . '/respond', $apiData);

		if ($responseData && $responseData['status'] === 'success') {
			return $this->json([
				'status' => 'success',
				'message' => $reponse === 'accepter' ? 'Proposition de trajet acceptée avec succès' : 'Proposition de trajet refusée',
				'data' => $responseData['data'] ?? []
			]);
		} else {
			return $this->json([
				'status' => 'error',
				'message' => $responseData['message'] ?? 'Erreur lors du traitement de la proposition de trajet'
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/*Partie Livreur - Détails annonces*/

	/**
	 * 🆕 NOUVELLE ROUTE : Voir les détails d'une annonce de livraison avec système de proposition
	 */
	#[Route('/livreur/annonce/livraison/{id}', name: 'dashboard_livreur_annonce_livraison_details')]
	public function livreurAnnonceLivraisonDetails(int $id, Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur
		$userData = $this->apiClient->get('/api/users/' . $userId);
		if (!$userData || $userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les détails de l'annonce de livraison
		$annonceData = $this->apiClient->get('/api/annonces/livraisons/' . $id . '/details');
		if (!$annonceData || $annonceData['status'] !== 'success') {
			return $this->redirectToRoute('dashboard_livreur');
		}

		$annonce = $annonceData['data'];

		// Récupérer les propositions pour cette annonce
		$propositions = [];
		$maProposition = null;

		$propositionsData = $this->apiClient->get('/api/annonces/livraisons/' . $id . '/propositions?user_id=' . $userId);
		if ($propositionsData && $propositionsData['status'] === 'success') {
			$propositions = $propositionsData['data'] ?? [];

			// Trouver la DERNIÈRE proposition de ce livreur
			foreach ($propositions as $proposition) {
				if ($proposition['est_ma_proposition']) {
					$maProposition = $proposition;
					break;
				}
			}
		}

		// Déterminer si le livreur peut faire une proposition
		$peutProposer = $annonce['statut'] === 'active' && (
			!$maProposition || // Pas de proposition existante
			($maProposition && ($maProposition['statut'] === 'REFUSE' || $maProposition['statut'] === 'refusé')) // Ou dernière proposition refusée
		);

		// 🗺️ Générer les données de carte
		$mapData = null;
		try {
			$mapData = $this->mapService->generateMapDataForAnnonce($annonce);
		} catch (\Exception $e) {
			error_log("🗺️ Erreur génération carte livraison: " . $e->getMessage());
		}

		// 🆕 Récupérer les lieux de l'utilisateur pour les propositions avec lieu différent
		$lieuxData = $this->apiClient->get('/api/lieux/user/' . $userId);
		$lieux = $lieuxData && $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		return $this->render('dashboard/livreur_annonce_livraison_details.html.twig', [
			'user' => $user,
			'livreur' => $user['livreur'] ?? null,
			'annonce' => $annonce,
			'ma_proposition' => $maProposition,
			'peut_proposer' => $peutProposer,
			'mapData' => $mapData, // 🗺️ Ajouter les données de carte
			'lieux' => $lieux, // 🆕 Lieux pour propositions alternatives
			'using_http_requests' => true
		]);
	}

	/**
	 * 🆕 NOUVELLE ROUTE : Voir les détails d'une annonce de trajet avec système de proposition
	 */
	#[Route('/livreur/annonce/trajet/{id}', name: 'dashboard_livreur_annonce_trajet_details')]
	public function livreurAnnonceTrajetDetails(int $id, Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur
		$userData = $this->apiClient->get('/api/users/' . $userId);
		if (!$userData || $userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les détails de l'annonce de trajet
		$annonceData = $this->apiClient->get('/api/annonces/trajets/' . $id . '/details');
		if (!$annonceData || $annonceData['status'] !== 'success') {
			return $this->redirectToRoute('dashboard_livreur');
		}

		$annonce = $annonceData['data'];

		// Récupérer les propositions pour cette annonce
		$propositions = [];
		$maProposition = null;

		$propositionsData = $this->apiClient->get('/api/annonces/trajets/' . $id . '/propositions?user_id=' . $userId);
		if ($propositionsData && $propositionsData['status'] === 'success') {
			$propositions = $propositionsData['data'] ?? [];

			// Trouver la DERNIÈRE proposition de ce conducteur
			foreach ($propositions as $proposition) {
				if ($proposition['est_ma_proposition']) {
					$maProposition = $proposition;
					break;
				}
			}
		}

		// Déterminer si le conducteur peut faire une proposition
		$peutProposer = $annonce['statut'] === 'active' && (
			!$maProposition || // Pas de proposition existante
			($maProposition && ($maProposition['statut'] === 'REFUSE' || $maProposition['statut'] === 'refusé')) // Ou dernière proposition refusée
		);

		// 🗺️ Générer les données de carte
		$mapData = null;
		try {
			$mapData = $this->mapService->generateMapDataForAnnonce($annonce);
		} catch (\Exception $e) {
			error_log("🗺️ Erreur génération carte trajet: " . $e->getMessage());
		}

		return $this->render('dashboard/livreur_annonce_trajet_details.html.twig', [
			'user' => $user,
			'livreur' => $user['livreur'] ?? null,
			'annonce' => $annonce,
			'ma_proposition' => $maProposition,
			'peut_proposer' => $peutProposer,
			'mapData' => $mapData, // 🗺️ Ajouter les données de carte
			'using_http_requests' => true
		]);
	}

	/*Partie Commercant*/
}
