<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/debug')]
class DebugController extends AbstractController
{
	#[Route('/annonces-api', name: 'debug_annonces_api')]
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

			$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
			$userData = json_decode($userResponse->getContent(), true);

			$results['user_test']['response'] = $userData;
			$results['user_test']['raw_response'] = $userResponse->getContent();

			// Test 2: AnnoncesAPI sans user_id
			$results['annonces_all_test'] = [
				'status' => 'testing...'
			];

			$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::index');
			$annoncesData = json_decode($annoncesResponse->getContent(), true);

			$results['annonces_all_test']['response'] = $annoncesData;
			$results['annonces_all_test']['raw_response'] = $annoncesResponse->getContent();

			// Test 3: AnnoncesAPI avec user_id
			$results['annonces_user_test'] = [
				'user_id' => $userId,
				'status' => 'testing...'
			];

			$annoncesRequest = new Request();
			$annoncesRequest->query->set('user_id', $userId);
			$annoncesUserResponse = $this->forward('App\Controller\Api\AnnoncesApiController::index', [], $annoncesRequest->query->all());
			$annoncesUserData = json_decode($annoncesUserResponse->getContent(), true);

			$results['annonces_user_test']['response'] = $annoncesUserData;
			$results['annonces_user_test']['raw_response'] = $annoncesUserResponse->getContent();

			// Test 4: AnnoncesAPI show (si des annonces existent)
			$results['annonces_show_test'] = [
				'status' => 'testing...'
			];

			if ($annoncesUserData && isset($annoncesUserData['data']) && count($annoncesUserData['data']) > 0) {
				$firstAnnonceId = $annoncesUserData['data'][0]['id'];
				$showResponse = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $firstAnnonceId]);
				$showData = json_decode($showResponse->getContent(), true);

				$results['annonces_show_test']['annonce_id'] = $firstAnnonceId;
				$results['annonces_show_test']['response'] = $showData;
				$results['annonces_show_test']['raw_response'] = $showResponse->getContent();
				$results['annonces_show_test']['test_url'] = "/annonces/{$firstAnnonceId}";
			} else {
				$results['annonces_show_test']['message'] = 'Aucune annonce trouvée pour tester show';
			}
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
    <title>Debug API Annonces</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .section { margin: 20px 0; padding: 15px; background: white; border-radius: 5px; border-left: 4px solid #007bff; }
        .error { border-left-color: #dc3545; }
        .success { border-left-color: #28a745; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
        h2 { color: #333; margin-top: 0; }
        .status { padding: 5px 10px; border-radius: 3px; display: inline-block; margin: 5px 0; }
        .status.success { background: #d4edda; color: #155724; }
        .status.error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <h1>🔍 Debug API Annonces - User ID: ' . ($userId) . '</h1>
    <p>
        <a href="/debug/annonces-api?user_id=1">Test User 1</a> | 
        <a href="/debug/annonces-api?user_id=2">Test User 2</a> | 
        <a href="/debug/annonces-api">Test User 1 (défaut)</a> | 
        <a href="/debug/clear-cache" style="color: #dc3545; font-weight: bold;">🧹 Clear Cache</a>
    </p>';

		foreach ($results as $testName => $testData) {
			$sectionClass = $testName === 'error' ? 'section error' : 'section';
			$html .= '<div class="' . $sectionClass . '">';
			$html .= '<h2>' . ucfirst(str_replace('_', ' ', $testName)) . '</h2>';

			if ($testName === 'error') {
				$html .= '<div class="status error">❌ ERREUR</div>';
				$html .= '<pre>' . htmlspecialchars(json_encode($testData, JSON_PRETTY_PRINT)) . '</pre>';
			} else {
				$status = isset($testData['response']['status']) && $testData['response']['status'] === 'success' ? 'success' : 'error';
				$statusIcon = $status === 'success' ? '✅' : '❌';
				$html .= '<div class="status ' . $status . '">' . $statusIcon . ' ' . strtoupper($status) . '</div>';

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
        console.log("🔍 DEBUG Results:", ' . json_encode($results) . ');
    </script>
</body>
</html>';

		return new Response($html);
	}

	#[Route('/test-forward', name: 'debug_test_forward')]
	public function testForward(): JsonResponse
	{
		try {
			// Test simple du forward
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::index');

			return $this->json([
				'status' => 'success',
				'forward_status_code' => $response->getStatusCode(),
				'forward_content' => $response->getContent(),
				'forward_headers' => $response->headers->all()
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => $e->getMessage(),
				'trace' => $e->getTraceAsString()
			]);
		}
	}

	#[Route('/clear-cache', name: 'debug_clear_cache')]
	public function clearCache(): Response
	{
		$results = [];

		try {
			// Utiliser le cache clearer de Symfony
			$kernel = $this->container->get('kernel');
			$environment = $kernel->getEnvironment();

			// Clear cache via les commandes Symfony
			$cacheDir = $kernel->getProjectDir() . '/var/cache/' . $environment;

			if (is_dir($cacheDir)) {
				$this->removeDirectory($cacheDir);
				$results['cache_dir'] = "✅ Répertoire cache supprimé: $cacheDir";
			} else {
				$results['cache_dir'] = "⚠️ Répertoire cache non trouvé: $cacheDir";
			}

			$results['status'] = 'success';
			$results['message'] = 'Cache nettoyé avec succès';
		} catch (\Exception $e) {
			$results['status'] = 'error';
			$results['message'] = $e->getMessage();
			$results['trace'] = $e->getTraceAsString();
		}

		$html = '<!DOCTYPE html>
<html>
<head>
    <title>Clear Cache</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .result { margin: 20px 0; padding: 15px; background: white; border-radius: 5px; }
        .success { border-left: 4px solid #28a745; }
        .error { border-left: 4px solid #dc3545; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; }
        .btn { padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🧹 Clear Cache Results</h1>
    <div class="result ' . ($results['status'] === 'success' ? 'success' : 'error') . '">
        <h3>Status: ' . strtoupper($results['status']) . '</h3>
        <pre>' . htmlspecialchars(json_encode($results, JSON_PRETTY_PRINT)) . '</pre>
    </div>
    <a href="/debug/annonces-api" class="btn">🔍 Test API Again</a>
    <script>
        setTimeout(function() {
            if (confirm("Cache cleared! Redirect to API test?")) {
                window.location.href = "/debug/annonces-api";
            }
        }, 1000);
    </script>
</body>
</html>';

		return new Response($html);
	}

	private function removeDirectory($dir)
	{
		if (!is_dir($dir)) {
			return false;
		}

		$files = array_diff(scandir($dir), array('.', '..'));
		foreach ($files as $file) {
			$path = $dir . DIRECTORY_SEPARATOR . $file;
			if (is_dir($path)) {
				$this->removeDirectory($path);
			} else {
				unlink($path);
			}
		}
		return rmdir($dir);
	}

	#[Route('/debug/prestation-acceptee/{id}', name: 'debug_prestation_acceptee')]
	public function debugPrestationAcceptee(int $id): Response
	{
		try {
			// Test de l'API de prestation acceptée
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::getPrestationAcceptee', ['id' => $id]);
			$data = json_decode($response->getContent(), true);

			return $this->render('debug/api_test.html.twig', [
				'title' => "Test API Prestation Acceptée - Annonce #$id",
				'endpoint' => "/api/annonces/$id/prestation-acceptee",
				'method' => 'GET',
				'response' => $data,
				'raw_response' => $response->getContent(),
				'status_code' => $response->getStatusCode(),
				'test_links' => [
					['url' => "/annonces/$id", 'label' => "Voir l'annonce $id"],
					['url' => "/debug/annonces-api", 'label' => 'Retour aux tests API'],
				]
			]);
		} catch (\Exception $e) {
			return $this->render('debug/api_test.html.twig', [
				'title' => "Test API Prestation Acceptée - ERREUR",
				'endpoint' => "/api/annonces/$id/prestation-acceptee",
				'method' => 'GET',
				'error' => $e->getMessage(),
				'trace' => $e->getTraceAsString(),
				'test_links' => [
					['url' => "/debug/annonces-api", 'label' => 'Retour aux tests API'],
				]
			]);
		}
	}

	#[Route('/debug/edit-annonce/{id}', name: 'debug_edit_annonce')]
	public function debugEditAnnonce(int $id): Response
	{
		try {
			// Test des permissions d'édition
			$response = $this->forward('App\Controller\Api\AnnoncesApiController::show', ['id' => $id]);
			$data = json_decode($response->getContent(), true);

			$tests = [];

			if ($data && $data['status'] === 'success') {
				$annonce = $data['data'];

				$tests[] = [
					'test' => 'Récupération de l\'annonce',
					'result' => '✅ Succès',
					'details' => "Titre: {$annonce['titre']}, Type: {$annonce['type']}, Statut: {$annonce['statut']}"
				];

				// Test du statut
				if ($annonce['statut'] === 'active') {
					$tests[] = [
						'test' => 'Vérification du statut (doit être active)',
						'result' => '✅ OK - Annonce active',
						'details' => 'L\'annonce peut être modifiée'
					];
				} else {
					$tests[] = [
						'test' => 'Vérification du statut (doit être active)',
						'result' => '❌ ÉCHEC - Statut: ' . $annonce['statut'],
						'details' => 'L\'annonce ne peut pas être modifiée'
					];
				}

				// Test d'accès au formulaire d'édition
				try {
					$editUrl = "/annonces/$id/edit";
					$tests[] = [
						'test' => 'Accès au formulaire d\'édition',
						'result' => '🔗 Lien disponible',
						'details' => $editUrl
					];
				} catch (\Exception $e) {
					$tests[] = [
						'test' => 'Accès au formulaire d\'édition',
						'result' => '❌ ERREUR',
						'details' => $e->getMessage()
					];
				}
			} else {
				$tests[] = [
					'test' => 'Récupération de l\'annonce',
					'result' => '❌ ÉCHEC',
					'details' => $data['message'] ?? 'Erreur inconnue'
				];
			}

			return $this->render('debug/edit_test.html.twig', [
				'title' => "Test Modification Annonce #$id",
				'annonce_id' => $id,
				'tests' => $tests,
				'annonce' => $data['data'] ?? null,
				'test_links' => [
					['url' => "/annonces/$id", 'label' => "Voir l'annonce $id"],
					['url' => "/annonces/$id/edit", 'label' => "Modifier l'annonce $id"],
					['url' => "/debug/annonces-api", 'label' => 'Retour aux tests API'],
				]
			]);
		} catch (\Exception $e) {
			return $this->render('debug/edit_test.html.twig', [
				'title' => "Test Modification Annonce - ERREUR",
				'error' => $e->getMessage(),
				'trace' => $e->getTraceAsString(),
				'test_links' => [
					['url' => "/debug/annonces-api", 'label' => 'Retour aux tests API'],
				]
			]);
		}
	}

	#[Route('/lieu-creation', name: 'debug_lieu_creation')]
	public function testLieuCreation(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		return $this->render('debug/lieu_creation_test.html.twig', [
			'current_user_id' => $userId,
		]);
	}

	#[Route('/test-propositions', name: 'debug_test_propositions')]
	public function testPropositions(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		return $this->render('debug/test_propositions.html.twig', [
			'current_user_id' => $userId,
		]);
	}
}
