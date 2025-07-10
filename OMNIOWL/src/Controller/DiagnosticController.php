<?php

namespace App\Controller;

use App\Entity\COMPTE;
use App\Repository\ANNONCESRepository;
use App\Repository\ANNONCESPRESTATAIRERepository;
use App\Service\ApiClientService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/diagnostic')]
class DiagnosticController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private ApiClientService $apiClient;
	private ANNONCESRepository $annoncesRepository;
	private ANNONCESPRESTATAIRERepository $annoncesPrestataireRepository;

	public function __construct(
		EntityManagerInterface $entityManager,
		ApiClientService $apiClient,
		ANNONCESRepository $annoncesRepository,
		ANNONCESPRESTATAIRERepository $annoncesPrestataireRepository
	) {
		$this->entityManager = $entityManager;
		$this->apiClient = $apiClient;
		$this->annoncesRepository = $annoncesRepository;
		$this->annoncesPrestataireRepository = $annoncesPrestataireRepository;
	}

	#[Route('/environnement', name: 'diagnostic_environnement')]
	public function environnement(Request $request): JsonResponse
	{
		$session = $request->getSession();

		$diagnostic = [
			'timestamp' => date('Y-m-d H:i:s'),
			'environment' => $_SERVER['SERVER_NAME'] ?? 'unknown',
			'php_version' => phpversion(),
			'symfony_version' => \Symfony\Component\HttpKernel\Kernel::VERSION,
			'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
			'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'unknown',
			'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
			'session_info' => [
				'session_id' => session_id(),
				'session_name' => session_name(),
				'session_module_name' => session_module_name(),
				'session_save_path' => session_save_path(),
				'session_cookie_params' => session_get_cookie_params(),
				'session_status' => session_status(),
				'session_data' => $session->all(),
			],
			'authentification' => [
				'has_user_id' => $session->has('user_id'),
				'user_id' => $session->get('user_id'),
				'user_id_type' => gettype($session->get('user_id')),
				'all_session_keys' => array_keys($session->all()),
			],
			'php_config' => [
				'timezone' => date_default_timezone_get(),
				'max_execution_time' => ini_get('max_execution_time'),
				'memory_limit' => ini_get('memory_limit'),
				'post_max_size' => ini_get('post_max_size'),
				'upload_max_filesize' => ini_get('upload_max_filesize'),
				'session_gc_maxlifetime' => ini_get('session.gc_maxlifetime'),
				'session_cookie_lifetime' => ini_get('session.cookie_lifetime'),
				'session_use_cookies' => ini_get('session.use_cookies'),
				'session_use_only_cookies' => ini_get('session.use_only_cookies'),
				'session_cookie_secure' => ini_get('session.cookie_secure'),
				'session_cookie_httponly' => ini_get('session.cookie_httponly'),
				'session_cookie_samesite' => ini_get('session.cookie_samesite'),
			],
		];

		// Test de base de données
		try {
			$comptes = $this->entityManager->getRepository(COMPTE::class)->findAll();
			$diagnostic['database'] = [
				'status' => 'connected',
				'total_comptes' => count($comptes),
				'sample_compte_ids' => array_slice(array_map(fn($c) => $c->getId(), $comptes), 0, 5),
			];
		} catch (\Exception $e) {
			$diagnostic['database'] = [
				'status' => 'error',
				'error' => $e->getMessage(),
			];
		}

		return $this->json($diagnostic, Response::HTTP_OK, [], ['json_encode_options' => JSON_PRETTY_PRINT]);
	}

	#[Route('/authentification-test', name: 'diagnostic_authentification_test')]
	public function authentificationTest(Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Test avec différents user_ids
		$testResults = [];
		$testUserIds = [1, 2, 3, 4, 5];

		foreach ($testUserIds as $testUserId) {
			$testResults[$testUserId] = $this->testUserAuthentification($testUserId, $session);
		}

		return $this->json([
			'timestamp' => date('Y-m-d H:i:s'),
			'current_session' => [
				'user_id' => $session->get('user_id'),
				'user_id_type' => gettype($session->get('user_id')),
				'all_session_data' => $session->all(),
			],
			'test_results' => $testResults,
		], Response::HTTP_OK, [], ['json_encode_options' => JSON_PRETTY_PRINT]);
	}

	#[Route('/api-test/{userId}', name: 'diagnostic_api_test')]
	public function apiTest(int $userId, Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Tester l'API avec différentes méthodes d'authentification
		$tests = [
			'session_get' => [
				'description' => 'Test avec session get',
				'user_id' => $session->get('user_id'),
				'user_id_type' => gettype($session->get('user_id')),
			],
			'parameter_direct' => [
				'description' => 'Test avec paramètre direct',
				'user_id' => $userId,
				'user_id_type' => gettype($userId),
			],
			'parameter_string' => [
				'description' => 'Test avec paramètre string',
				'user_id' => (string)$userId,
				'user_id_type' => gettype((string)$userId),
			],
		];

		foreach ($tests as $key => &$test) {
			try {
				// Test API call
				$apiUrl = '/api/annonces/prestataires/4/propositions?user_id=' . $test['user_id'];
				$apiResult = $this->apiClient->get($apiUrl);

				$test['api_result'] = $apiResult;
				$test['api_status'] = $apiResult['status'] ?? 'unknown';

				// Test direct database query
				$user = $this->entityManager->getRepository(COMPTE::class)->find($test['user_id']);
				$test['database_user_found'] = $user !== null;
				$test['database_user_id'] = $user ? $user->getId() : null;
				$test['database_user_type'] = $user ? gettype($user->getId()) : null;
			} catch (\Exception $e) {
				$test['error'] = $e->getMessage();
				$test['api_status'] = 'error';
			}
		}

		return $this->json([
			'timestamp' => date('Y-m-d H:i:s'),
			'tested_user_id' => $userId,
			'tests' => $tests,
		], Response::HTTP_OK, [], ['json_encode_options' => JSON_PRETTY_PRINT]);
	}

	#[Route('/annonces-filtrage-test', name: 'diagnostic_annonces_filtrage_test')]
	public function annoncesFiltragTest(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['error' => 'Utilisateur non connecté'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// Test direct en base de données
		$annoncesDirectDB = $this->annoncesPrestataireRepository->findAll();

		// Test via API
		$apiResult = $this->apiClient->get('/api/annonces/prestataires/debug-all');

		$results = [
			'timestamp' => date('Y-m-d H:i:s'),
			'user_id' => $userId,
			'user_id_type' => gettype($userId),
			'direct_db' => [
				'total_annonces' => count($annoncesDirectDB),
				'sample_annonces' => [],
			],
			'api_result' => $apiResult,
			'filtrage_tests' => [],
		];

		// Analyser les 5 premières annonces
		foreach (array_slice($annoncesDirectDB, 0, 5) as $annonce) {
			$annonceParent = $annonce->getAnnonceParent();
			$auteur = $annonceParent->getAuteur();

			$results['direct_db']['sample_annonces'][] = [
				'id' => $annonce->getId(),
				'parent_id' => $annonceParent->getId(),
				'auteur_id' => $auteur->getId(),
				'auteur_id_type' => gettype($auteur->getId()),
				'titre' => $annonceParent->getTitre(),
				'statut' => $annonceParent->getStatut(),
				'comparison_strict' => $auteur->getId() === $userId,
				'comparison_loose' => $auteur->getId() == $userId,
				'comparison_string' => $auteur->getId() == (string)$userId,
				'comparison_int' => $auteur->getId() == (int)$userId,
			];
		}

		// Test de filtrage avec API
		if ($apiResult && $apiResult['status'] === 'success') {
			$apiAnnonces = $apiResult['data'];

			foreach (array_slice($apiAnnonces, 0, 5) as $annonce) {
				$results['filtrage_tests'][] = [
					'annonce_id' => $annonce['id'],
					'auteur_id' => $annonce['auteur']['id'],
					'auteur_id_type' => gettype($annonce['auteur']['id']),
					'comparison_strict' => $annonce['auteur']['id'] === $userId,
					'comparison_loose' => $annonce['auteur']['id'] == $userId,
					'comparison_string' => $annonce['auteur']['id'] == (string)$userId,
					'comparison_int' => $annonce['auteur']['id'] == (int)$userId,
				];
			}
		}

		return $this->json($results, Response::HTTP_OK, [], ['json_encode_options' => JSON_PRETTY_PRINT]);
	}

	private function testUserAuthentification(int $userId, $session): array
	{
		$result = [
			'user_id' => $userId,
			'user_id_type' => gettype($userId),
		];

		try {
			// Test database
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			$result['database'] = [
				'user_exists' => $user !== null,
				'user_id' => $user ? $user->getId() : null,
				'user_email' => $user ? $user->getEmail() : null,
			];

			// Test API
			$apiResult = $this->apiClient->get('/api/users/' . $userId);
			$result['api'] = [
				'status' => $apiResult['status'] ?? 'unknown',
				'success' => ($apiResult['status'] ?? '') === 'success',
				'data' => $apiResult['data'] ?? null,
			];

			// Test session comparison
			$sessionUserId = $session->get('user_id');
			$result['session_comparison'] = [
				'session_user_id' => $sessionUserId,
				'session_user_id_type' => gettype($sessionUserId),
				'strict_equal' => $sessionUserId === $userId,
				'loose_equal' => $sessionUserId == $userId,
				'string_equal' => $sessionUserId == (string)$userId,
				'int_equal' => $sessionUserId == (int)$userId,
			];
		} catch (\Exception $e) {
			$result['error'] = $e->getMessage();
		}

		return $result;
	}
}
