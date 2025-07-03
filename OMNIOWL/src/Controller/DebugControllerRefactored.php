<?php

namespace App\Controller;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Version refactorisée du DebugController
 * Utilise ApiClientService pour les appels HTTP
 * au lieu d'appels internes avec forward()
 */
#[Route('/debug-refactored')]
class DebugControllerRefactored extends AbstractController
{
	public function __construct(
		private ApiClientService $apiClient
	) {}

	#[Route('/annonces-api', name: 'debug_refactored_annonces_api')]
	public function debugAnnoncesApi(Request $request): Response
	{
		$results = [];

		try {
			// Test 1: UserAPI
			$userId = $request->query->get('user_id', 1);

			$results['user_test'] = [
				'user_id' => $userId,
				'status' => 'testing...'
			];

			$startTime = microtime(true);
			$userResponse = $this->apiClient->get("/api/users/{$userId}");
			$endTime = microtime(true);
			$userResponseTime = round(($endTime - $startTime) * 1000, 2);

			$userData = json_decode($userResponse->getContent(), true) ?: [];

			$results['user_test']['response'] = $userData;
			$results['user_test']['raw_response'] = $userResponse->getContent();
			$results['user_test']['response_time'] = $userResponseTime . 'ms';

			// Test 2: AnnoncesAPI sans user_id
			$results['annonces_all_test'] = [
				'status' => 'testing...'
			];

			$startTime = microtime(true);
			$annoncesResponse = $this->apiClient->get('/api/annonces');
			$endTime = microtime(true);
			$annoncesResponseTime = round(($endTime - $startTime) * 1000, 2);

			$annoncesData = json_decode($annoncesResponse->getContent(), true) ?: [];

			$results['annonces_all_test']['response'] = $annoncesData;
			$results['annonces_all_test']['raw_response'] = $annoncesResponse->getContent();
			$results['annonces_all_test']['response_time'] = $annoncesResponseTime . 'ms';

			// Test 3: AnnoncesAPI avec user_id
			$results['annonces_user_test'] = [
				'user_id' => $userId,
				'status' => 'testing...'
			];

			$startTime = microtime(true);
			$annoncesUserResponse = $this->apiClient->get("/api/annonces?user_id={$userId}");
			$endTime = microtime(true);
			$annoncesUserResponseTime = round(($endTime - $startTime) * 1000, 2);

			$annoncesUserData = json_decode($annoncesUserResponse->getContent(), true) ?: [];

			$results['annonces_user_test']['response'] = $annoncesUserData;
			$results['annonces_user_test']['raw_response'] = $annoncesUserResponse->getContent();
			$results['annonces_user_test']['response_time'] = $annoncesUserResponseTime . 'ms';

			// Test 4: AnnoncesAPI show (si des annonces existent)
			$results['annonces_show_test'] = [
				'status' => 'testing...'
			];

			if ($annoncesUserData && isset($annoncesUserData['data']) && count($annoncesUserData['data']) > 0) {
				$firstAnnonceId = $annoncesUserData['data'][0]['id'];

				$startTime = microtime(true);
				$showResponse = $this->apiClient->get("/api/annonces/{$firstAnnonceId}");
				$endTime = microtime(true);
				$showResponseTime = round(($endTime - $startTime) * 1000, 2);

				$showData = json_decode($showResponse->getContent(), true) ?: [];

				$results['annonces_show_test']['annonce_id'] = $firstAnnonceId;
				$results['annonces_show_test']['response'] = $showData;
				$results['annonces_show_test']['raw_response'] = $showResponse->getContent();
				$results['annonces_show_test']['test_url'] = "/annonces/{$firstAnnonceId}";
				$results['annonces_show_test']['response_time'] = $showResponseTime . 'ms';
			} else {
				$results['annonces_show_test']['message'] = 'Aucune annonce trouvée pour tester show';
			}

			// Test 5: Types Prestation API (route publique)
			$results['types_prestation_test'] = [
				'status' => 'testing...'
			];

			$startTime = microtime(true);
			$typesResponse = $this->apiClient->get('/api/types-prestation/public');
			$endTime = microtime(true);
			$typesResponseTime = round(($endTime - $startTime) * 1000, 2);

			$typesData = json_decode($typesResponse->getContent(), true) ?: [];

			$results['types_prestation_test']['response'] = $typesData;
			$results['types_prestation_test']['raw_response'] = $typesResponse->getContent();
			$results['types_prestation_test']['response_time'] = $typesResponseTime . 'ms';
		} catch (\Exception $e) {
			$results['error'] = [
				'message' => $e->getMessage(),
				'file' => $e->getFile(),
				'line' => $e->getLine(),
				'trace' => $e->getTraceAsString()
			];
		}

		// Retourner une réponse HTML avec les résultats
		$html = '<!DOCTYPE html>
<html>
<head>
    <title>Debug API Annonces - Version Refactorisée</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .section { margin: 20px 0; padding: 15px; background: white; border-radius: 5px; border-left: 4px solid #007bff; }
        .error { border-left-color: #dc3545; }
        .success { border-left-color: #28a745; }
        .refactored { border-left-color: #17a2b8; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
        h2 { color: #333; margin-top: 0; }
        .status { padding: 5px 10px; border-radius: 3px; display: inline-block; margin: 5px 0; }
        .status.success { background: #d4edda; color: #155724; }
        .status.error { background: #f8d7da; color: #721c24; }
        .status.refactored { background: #d1ecf1; color: #0c5460; }
        .response-time { font-size: 0.9em; color: #666; font-style: italic; }
    </style>
</head>
<body>
    <h1>🔧 Debug API Annonces - Version Refactorisée - User ID: ' . ($userId ?? 1) . '</h1>
    <div class="status refactored">🔄 Version Refactorisée - ApiClientService</div>
    <p>
        <a href="/debug-refactored/annonces-api?user_id=1">Test User 1</a> | 
        <a href="/debug-refactored/annonces-api?user_id=2">Test User 2</a> | 
        <a href="/debug-refactored/annonces-api">Test User 1 (défaut)</a> | 
        <a href="/debug/clear-cache" style="color: #dc3545; font-weight: bold;">🧹 Clear Cache</a> |
        <a href="/debug/annonces-api" style="color: #007bff;">🔙 Version Originale</a>
    </p>';

		foreach ($results as $testName => $testData) {
			$sectionClass = $testName === 'error' ? 'section error' : 'section refactored';
			$html .= '<div class="' . $sectionClass . '">';
			$html .= '<h2>' . ucfirst(str_replace('_', ' ', $testName)) . '</h2>';

			if ($testName === 'error') {
				$html .= '<div class="status error">❌ ERREUR</div>';
				$html .= '<pre>' . htmlspecialchars(json_encode($testData, JSON_PRETTY_PRINT)) . '</pre>';
			} else {
				$status = isset($testData['response']['status']) && $testData['response']['status'] === 'success' ? 'success' : 'error';
				$statusIcon = $status === 'success' ? '✅' : '❌';
				$html .= '<div class="status ' . $status . '">' . $statusIcon . ' ' . strtoupper($status) . '</div>';

				if (isset($testData['response_time'])) {
					$html .= '<p class="response-time">⏱️ Temps de réponse: ' . $testData['response_time'] . '</p>';
				}

				if (isset($testData['response'])) {
					$html .= '<h3>Réponse structurée:</h3>';
					$html .= '<pre>' . htmlspecialchars(json_encode($testData['response'], JSON_PRETTY_PRINT)) . '</pre>';
				}

				if (isset($testData['test_url'])) {
					$html .= '<h3>Test URL:</h3>';
					$html .= '<p><a href="' . $testData['test_url'] . '" target="_blank" style="color: #007bff; text-decoration: underline;">🔗 Tester ' . $testData['test_url'] . '</a></p>';
				}

				if (isset($testData['raw_response'])) {
					$html .= '<h3>Réponse brute:</h3>';
					$html .= '<pre>' . htmlspecialchars($testData['raw_response']) . '</pre>';
				}
			}

			$html .= '</div>';
		}

		$html .= '
    <script>
        console.log("🔧 DEBUG Refactored Results:", ' . json_encode($results) . ');
    </script>
</body>
</html>';

		return new Response($html);
	}

	#[Route('/test-http', name: 'debug_refactored_test_http')]
	public function testHttp(): JsonResponse
	{
		try {
			// Test simple avec ApiClientService
			$startTime = microtime(true);
			$response = $this->apiClient->get('/api/annonces');
			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			return $this->json([
				'status' => 'success',
				'message' => 'Test HTTP avec ApiClientService réussi',
				'http_status_code' => $response->getStatusCode(),
				'response_time' => $responseTime . 'ms',
				'content_length' => strlen($response->getContent()),
				'headers' => $response->headers->all()
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => $e->getMessage(),
				'trace' => $e->getTraceAsString()
			]);
		}
	}

	#[Route('/prestation-acceptee/{id}', name: 'debug_refactored_prestation_acceptee')]
	public function debugPrestationAcceptee(int $id): Response
	{
		try {
			$startTime = microtime(true);
			$response = $this->apiClient->get("/api/annonces/{$id}/prestation-acceptee");
			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			$data = json_decode($response->getContent(), true) ?: [];

			$html = '<!DOCTYPE html>
<html>
<head>
    <title>Debug Prestation Acceptée - Refactorisé</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .section { margin: 20px 0; padding: 15px; background: white; border-radius: 5px; border-left: 4px solid #17a2b8; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
        .response-time { color: #666; font-style: italic; }
    </style>
</head>
<body>
    <h1>🔧 Debug Prestation Acceptée - ID: ' . $id . '</h1>
    <div class="section">
        <h2>Résultat</h2>
        <p class="response-time">⏱️ Temps de réponse: ' . $responseTime . 'ms</p>
        <pre>' . htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT)) . '</pre>
    </div>
</body>
</html>';

			return new Response($html);
		} catch (\Exception $e) {
			return new Response('Erreur: ' . $e->getMessage(), 500);
		}
	}

	#[Route('/edit-annonce/{id}', name: 'debug_refactored_edit_annonce')]
	public function debugEditAnnonce(int $id): Response
	{
		try {
			$startTime = microtime(true);
			$response = $this->apiClient->get("/api/annonces/{$id}");
			$endTime = microtime(true);
			$responseTime = round(($endTime - $startTime) * 1000, 2);

			$data = json_decode($response->getContent(), true) ?: [];

			$html = '<!DOCTYPE html>
<html>
<head>
    <title>Debug Edit Annonce - Refactorisé</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .section { margin: 20px 0; padding: 15px; background: white; border-radius: 5px; border-left: 4px solid #17a2b8; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
        .response-time { color: #666; font-style: italic; }
    </style>
</head>
<body>
    <h1>🔧 Debug Edit Annonce - ID: ' . $id . '</h1>
    <div class="section">
        <h2>Données de l\'annonce</h2>
        <p class="response-time">⏱️ Temps de réponse: ' . $responseTime . 'ms</p>
        <pre>' . htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT)) . '</pre>
    </div>
</body>
</html>';

			return new Response($html);
		} catch (\Exception $e) {
			return new Response('Erreur: ' . $e->getMessage(), 500);
		}
	}
}
