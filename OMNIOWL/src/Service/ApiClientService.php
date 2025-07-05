<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\Response;

class ApiClientService
{
    private HttpClientInterface $httpClient;
    private string $baseUrl;

    public function __construct(HttpClientInterface $httpClient)
    {
        $this->httpClient = $httpClient;
        $this->baseUrl = 'http://192.168.2.128:727'; // URL mise à jour pour correspondre à votre réseau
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

            // 🐛 DEBUG: Log de la requête
            error_log("🌐 [API CLIENT] GET request to: $url");

            $response = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'timeout' => 30,
            ]);

            return $this->handleResponse($response);
        } catch (\Exception $e) {
            error_log("🚨 [API CLIENT] GET error: " . $e->getMessage() . " for URL: $url");
            return [
                'status' => 'error',
                'message' => 'API request failed: ' . $e->getMessage(),
                'data' => null,
                'url' => $url
            ];
        }
    }

    /**
     * Effectue une requête POST vers l'API
     */
    public function post(string $endpoint, array $data = []): array
    {
        try {
            $response = $this->httpClient->request('POST', $this->baseUrl . $endpoint, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $data,
                'timeout' => 30,
            ]);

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
            $response = $this->httpClient->request('PUT', $this->baseUrl . $endpoint, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'json' => $data,
                'timeout' => 30,
            ]);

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
            $response = $this->httpClient->request('DELETE', $this->baseUrl . $endpoint, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'timeout' => 30,
            ]);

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
}
