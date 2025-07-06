<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;

class ApiClientService
{
    private HttpClientInterface $httpClient;
    private string $baseUrl;
    private RequestStack $requestStack;
    private int $timeout;

    public function __construct(HttpClientInterface $httpClient, RequestStack $requestStack)
    {
        $this->httpClient = $httpClient;
        $this->requestStack = $requestStack;
        $this->baseUrl = 'http://localhost:727';/*'http://192.168.1.212:727';*/ // Même URL que ROOT_SERVER
        $this->timeout = 60; // ✅ NOUVEAU : Timeout augmenté à 60s pour éviter les timeouts de connexion
    }

    /**
     * Effectue une requête GET vers l'API
     */
    public function get(string $endpoint, array $queryParams = []): array
    {
        try {
            $url = $this->baseUrl . $endpoint;
            if (!empty($queryParams)) {
                $url .= '?' . http_build_query($queryParams);
            }

            $options = [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'timeout' => $this->timeout,
            ];

            // ✅ NOUVEAU : Ajouter les cookies de session pour l'authentification
            $this->addSessionCookies($options);

            $response = $this->httpClient->request('GET', $url, $options);

            return $this->handleResponse($response);
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'API request failed: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Effectue une requête POST vers l'API
     */
    public function post(string $endpoint, array $data = []): array
    {
        try {
            $options = [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $data,
                'timeout' => $this->timeout,
            ];

            // ✅ NOUVEAU : Ajouter les cookies de session pour l'authentification
            $this->addSessionCookies($options);

            $response = $this->httpClient->request('POST', $this->baseUrl . $endpoint, $options);

            return $this->handleResponse($response);
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'API request failed: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Effectue une requête PUT vers l'API
     */
    public function put(string $endpoint, array $data = []): array
    {
        try {
            $options = [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $data,
                'timeout' => $this->timeout,
            ];

            // ✅ NOUVEAU : Ajouter les cookies de session pour l'authentification
            $this->addSessionCookies($options);

            $response = $this->httpClient->request('PUT', $this->baseUrl . $endpoint, $options);

            return $this->handleResponse($response);
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'API request failed: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Effectue une requête DELETE vers l'API
     */
    public function delete(string $endpoint): array
    {
        try {
            $options = [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'timeout' => $this->timeout,
            ];

            // ✅ NOUVEAU : Ajouter les cookies de session pour l'authentification
            $this->addSessionCookies($options);

            $response = $this->httpClient->request('DELETE', $this->baseUrl . $endpoint, $options);

            return $this->handleResponse($response);
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'API request failed: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Ajoute les cookies de session aux options de requête pour l'authentification
     */
    private function addSessionCookies(array &$options): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request && $request->cookies->count() > 0) {
            $cookieHeader = '';
            foreach ($request->cookies->all() as $name => $value) {
                if ($cookieHeader !== '') {
                    $cookieHeader .= '; ';
                }
                $cookieHeader .= $name . '=' . $value;
            }

            if ($cookieHeader !== '') {
                $options['headers']['Cookie'] = $cookieHeader;
            }
        }
    }

    /**
     * Traite la réponse de l'API
     */
    private function handleResponse($response): array
    {
        $statusCode = $response->getStatusCode();
        $content = $response->getContent();

        // Tenter de décoder le JSON
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status' => 'error',
                'message' => 'Invalid JSON response from API',
                'data' => null,
                'raw_response' => $content
            ];
        }

        // Si l'API retourne une structure, on la garde
        if (isset($data['status'])) {
            return $data;
        }

        // Sinon, on encapsule dans notre format standard
        return [
            'status' => ($statusCode >= 200 && $statusCode < 300) ? 'success' : 'error',
            'message' => ($statusCode >= 200 && $statusCode < 300) ? 'Request successful' : 'Request failed',
            'data' => $data,
            'http_code' => $statusCode
        ];
    }

    /**
     * Test la connectivité vers l'API
     */
    public function testConnectivity(): array
    {
        try {
            // Essayer de se connecter à l'API
            $response = $this->httpClient->request('GET', $this->baseUrl . '/api/health', [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'timeout' => 10,
            ]);

            return $this->handleResponse($response);
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Connection failed: ' . $e->getMessage(),
                'data' => null,
                'error_type' => get_class($e)
            ];
        }
    }

    /**
     * Test complet de l'API - vérifie plusieurs endpoints
     */
    public function runDiagnostics(): array
    {
        $results = [
            'overall_status' => 'success',
            'base_url' => $this->baseUrl,
            'timestamp' => date('Y-m-d H:i:s'),
            'tests' => []
        ];

        // Test 1: Health check
        $healthResult = $this->testConnectivity();
        $results['tests']['health'] = $healthResult;

        if ($healthResult['status'] !== 'success') {
            $results['overall_status'] = 'error';
        }

        // Test 2: API index
        try {
            $apiIndexResult = $this->get('/api');
            $results['tests']['api_index'] = $apiIndexResult;

            if ($apiIndexResult['status'] !== 'success') {
                $results['overall_status'] = 'error';
            }
        } catch (\Exception $e) {
            $results['tests']['api_index'] = [
                'status' => 'error',
                'message' => 'API index failed: ' . $e->getMessage()
            ];
            $results['overall_status'] = 'error';
        }

        // Test 3: Users endpoint (sans authentification)
        try {
            $usersResult = $this->get('/api/users');
            $results['tests']['users_endpoint'] = [
                'status' => $usersResult['status'],
                'message' => $usersResult['message'] ?? 'Users endpoint test',
                'accessible' => true
            ];
        } catch (\Exception $e) {
            $results['tests']['users_endpoint'] = [
                'status' => 'error',
                'message' => 'Users endpoint failed: ' . $e->getMessage(),
                'accessible' => false
            ];
        }

        return $results;
    }
}
