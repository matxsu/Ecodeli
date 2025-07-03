<?php

namespace App\Controller;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * VERSION REFACTORISÉE du DashboardController
 * 
 * Cette version utilise ApiClientService pour faire de vraies requêtes HTTP
 * au lieu d'appels internes avec forward()
 */
#[Route('/dashboard-new')]
class DashboardControllerRefactored extends AbstractController
{
    private ApiClientService $apiClient;

    public function __construct(ApiClientService $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    #[Route('/selection', name: 'dashboard_new_selection')]
    public function selection(Request $request): Response
    {
        $session = $request->getSession();

        // Vérifier que l'utilisateur est connecté
        if (!$session->has('user_id')) {
            return $this->redirectToRoute('login_page');
        }

        $userId = $session->get('user_id');

        // 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP
        $startTime = microtime(true);
        $userData = $this->apiClient->getUser($userId);
        $endTime = microtime(true);

        // Log du temps de réponse pour comparaison
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        error_log("🔍 [DASHBOARD REFACTORED] User API call took: {$responseTime} ms");

        if (!$userData || $userData['status'] !== 'success') {
            error_log("🚨 [DASHBOARD REFACTORED] API call failed: " . json_encode($userData));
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

        return $this->render('dashboard/selection_refactored.html.twig', [
            'user' => $user,
            'available_dashboards' => $availableDashboards,
            'available_types' => $availableTypes,
            'api_response_time' => $responseTime,
            'refactored_version' => true
        ]);
    }

    #[Route('/particulier', name: 'dashboard_new_particulier')]
    public function particulier(Request $request): Response
    {
        $session = $request->getSession();

        // Vérifier que l'utilisateur est connecté
        if (!$session->has('user_id')) {
            return $this->redirectToRoute('login_page');
        }

        $userId = $session->get('user_id');

        // 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP
        $startTime = microtime(true);
        $userData = $this->apiClient->getUser($userId);
        $endTime = microtime(true);

        $responseTime = round(($endTime - $startTime) * 1000, 2);

        if (!$userData || $userData['status'] !== 'success') {
            error_log("🚨 [DASHBOARD PARTICULIER REFACTORED] API call failed: " . json_encode($userData));
            $session->clear();
            return $this->redirectToRoute('login_page');
        }

        $user = $userData['data'];

        // 🔄 NOUVEAU : S'assurer que l'utilisateur a une entité PARTICULIER via API HTTP
        if (!isset($user['particulier']) || $user['particulier'] === null) {
            // Utiliser l'API HTTP pour créer/mettre à jour l'utilisateur
            $updateData = ['particulier' => ['ville_habituelle' => '', 'code_postal' => '']];
            $updateResult = $this->apiClient->updateUser($userId, $updateData);

            if ($updateResult['status'] === 'success') {
                // Recharger les données utilisateur
                $userData = $this->apiClient->getUser($userId);
                $user = $userData['data'];
            } else {
                error_log("🚨 [DASHBOARD PARTICULIER REFACTORED] Failed to create particulier entity");
            }
        }

        // Calculer le nombre de jours depuis la création du compte
        $memberSince = 0;
        if (isset($user['date_creation_compte'])) {
            $dateCreation = new \DateTime($user['date_creation_compte']);
            $memberSince = $dateCreation->diff(new \DateTime())->days;
        }

        return $this->render('dashboard/particulier_refactored.html.twig', [
            'user' => $user,
            'particulier' => $user['particulier'] ?? null,
            'member_since' => $memberSince,
            'api_response_time' => $responseTime,
            'refactored_version' => true
        ]);
    }

    #[Route('/particulier/profile/update', name: 'dashboard_new_particulier_update_profile', methods: ['POST'])]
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

            // 🔄 NOUVEAU : Mettre à jour via requête HTTP
            $startTime = microtime(true);
            $updateResult = $this->apiClient->updateUser($userId, $updateData);
            $endTime = microtime(true);

            $responseTime = round(($endTime - $startTime) * 1000, 2);

            if ($updateResult['status'] === 'success') {
                return $this->json([
                    'status' => 'success',
                    'message' => 'Profil mis à jour avec succès (via HTTP)',
                    'data' => $updateResult['data'],
                    'api_response_time' => $responseTime,
                    'method' => 'HTTP_REQUEST'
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

    #[Route('/admin', name: 'dashboard_new_admin')]
    public function admin(Request $request): Response
    {
        $session = $request->getSession();

        // Vérifier que l'utilisateur est connecté
        if (!$session->has('user_id')) {
            return $this->redirectToRoute('login_page');
        }

        $userId = $session->get('user_id');

        // 🔄 NOUVEAU : Récupérer l'utilisateur via requête HTTP
        $userData = $this->apiClient->getUser($userId);

        if (!$userData || $userData['status'] !== 'success' || !isset($userData['data']['admin'])) {
            return $this->redirectToRoute('dashboard_new_selection');
        }

        $user = $userData['data'];

        // 🔄 NOUVEAU : Récupérer les statistiques admin via requêtes HTTP parallèles
        $startTime = microtime(true);

        // Récupérer tous les utilisateurs
        $usersData = $this->apiClient->getAllUsers();
        $users = $usersData['status'] === 'success' ? $usersData['data'] : [];

        // Récupérer les types de prestation
        $typesData = $this->apiClient->getAllTypesPrestation();
        $types = $typesData['status'] === 'success' ? $typesData['data'] : [];

        // Récupérer les annonces
        $annoncesData = $this->apiClient->getAllAnnonces();
        $annonces = $annoncesData['status'] === 'success' ? $annoncesData['data'] : [];

        $endTime = microtime(true);
        $totalResponseTime = round(($endTime - $startTime) * 1000, 2);

        // Statistiques
        $stats = [
            'total_users' => count($users),
            'total_types' => count($types),
            'total_annonces' => count($annonces),
            'users_by_type' => [
                'particulier' => count(array_filter($users, fn($u) => isset($u['particulier']))),
                'livreur' => count(array_filter($users, fn($u) => isset($u['livreur']))),
                'prestataire' => count(array_filter($users, fn($u) => isset($u['prestataire']))),
                'commercant' => count(array_filter($users, fn($u) => isset($u['commercant']))),
                'admin' => count(array_filter($users, fn($u) => isset($u['admin'])))
            ]
        ];

        return $this->render('dashboard/admin_refactored.html.twig', [
            'user' => $user,
            'admin' => $user['admin'],
            'users' => $users,
            'types_prestation' => $types,
            'annonces' => $annonces,
            'stats' => $stats,
            'api_response_time' => $totalResponseTime,
            'refactored_version' => true
        ]);
    }

    #[Route('/test-performance', name: 'dashboard_new_test_performance')]
    public function testPerformance(Request $request): JsonResponse
    {
        $session = $request->getSession();

        if (!$session->has('user_id')) {
            return $this->json(['error' => 'Not authenticated'], 401);
        }

        $userId = $session->get('user_id');
        $iterations = $request->query->getInt('iterations', 5);

        $results = [
            'http_requests' => [],
            'summary' => []
        ];

        // Test des requêtes HTTP
        for ($i = 0; $i < $iterations; $i++) {
            $startTime = microtime(true);
            $userData = $this->apiClient->getUser($userId);
            $endTime = microtime(true);

            $responseTime = ($endTime - $startTime) * 1000;
            $results['http_requests'][] = [
                'iteration' => $i + 1,
                'response_time_ms' => round($responseTime, 2),
                'success' => $userData['status'] === 'success'
            ];
        }

        // Calcul des statistiques
        $httpTimes = array_column($results['http_requests'], 'response_time_ms');
        $results['summary'] = [
            'http_avg' => round(array_sum($httpTimes) / count($httpTimes), 2),
            'http_min' => round(min($httpTimes), 2),
            'http_max' => round(max($httpTimes), 2),
            'total_iterations' => $iterations,
            'method' => 'HTTP_REQUESTS_ONLY'
        ];

        return $this->json($results);
    }

    #[Route('/connectivity-test', name: 'dashboard_new_connectivity_test')]
    public function connectivityTest(): JsonResponse
    {
        $startTime = microtime(true);
        $result = $this->apiClient->testConnectivity();
        $endTime = microtime(true);

        $result['response_time'] = round(($endTime - $startTime) * 1000, 2);
        $result['timestamp'] = date('Y-m-d H:i:s');

        return $this->json($result);
    }
}
