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
#[Route('/dashboard-http')]
class DashboardHttpController extends AbstractController
{
    private ApiClientService $apiClient;

    public function __construct(ApiClientService $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    #[Route('/selection', name: 'dashboard_http_selection')]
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
        error_log("🔍 [DASHBOARD HTTP] User API call took: {$responseTime} ms");

        if (!$userData || $userData['status'] !== 'success') {
            error_log("🚨 [DASHBOARD HTTP] API call failed: " . json_encode($userData));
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

        return $this->render('dashboard/selection.html.twig', [
            'user' => $user,
            'available_dashboards' => $availableDashboards,
            'available_types' => $availableTypes,
            'api_response_time' => $responseTime,
            'refactored_version' => true
        ]);
    }

    #[Route('/test-performance', name: 'dashboard_http_test_performance')]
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

    #[Route('/connectivity-test', name: 'dashboard_http_connectivity_test')]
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
