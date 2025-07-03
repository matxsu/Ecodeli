<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function testApiCall($method, $description)
{
	$data = [
		'email' => 'admin@test.com',
		'password' => 'test123'
	];

	$postData = json_encode($data);
	$startTime = microtime(true);

	$result = [
		'method' => $method,
		'description' => $description,
		'url' => 'http://192.168.1.212:727/api/auth/login',
		'post_data' => $data
	];

	try {
		if ($method === 'curl') {
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/api/auth/login');
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			curl_setopt($ch, CURLOPT_HTTPHEADER, [
				'Content-Type: application/json',
				'Accept: application/json'
			]);

			$response = curl_exec($ch);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$curlError = curl_error($ch);
			curl_close($ch);

			$result['http_code'] = $httpCode;
			$result['curl_error'] = $curlError ?: null;
		} elseif ($method === 'file_get_contents') {
			$context = stream_context_create([
				'http' => [
					'method' => 'POST',
					'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
					'content' => $postData,
					'timeout' => 10
				]
			]);

			$response = file_get_contents('http://192.168.1.212:727/api/auth/login', false, $context);
			$result['http_response_header'] = $http_response_header ?? null;
		} elseif ($method === 'direct_api') {
			// Test direct sur l'API sans passer par HTTP
			$response = file_get_contents('http://192.168.1.212:727/api/auth/login?' . http_build_query($data));
		}

		$endTime = microtime(true);
		$result['response_time'] = round(($endTime - $startTime) * 1000, 2) . 'ms';

		if ($response === false) {
			$result['status'] = 'error';
			$result['error'] = 'Échec de la requête';
		} else {
			$result['status'] = 'success';
			$result['response_length'] = strlen($response);

			// Essayer de décoder la réponse JSON
			$jsonResponse = json_decode($response, true);
			if ($jsonResponse) {
				$result['json_valid'] = true;
				$result['response_data'] = $jsonResponse;
			} else {
				$result['json_valid'] = false;
				$result['raw_response'] = substr($response, 0, 200) . (strlen($response) > 200 ? '...' : '');
			}
		}
	} catch (Exception $e) {
		$result['status'] = 'error';
		$result['error'] = $e->getMessage();
	}

	return $result;
}

// Test avec différentes méthodes
$tests = [
	testApiCall('curl', 'Test avec cURL (comme Symfony HttpClient)'),
	testApiCall('file_get_contents', 'Test avec file_get_contents'),
];

// Test de connectivité de base
$connectivity = [
	'server_reachable' => false,
	'api_endpoint_exists' => false
];

// Test ping du serveur
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_NOBODY, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 400) {
	$connectivity['server_reachable'] = true;
}

// Test endpoint API
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/api/auth/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_NOBODY, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 500) {
	$connectivity['api_endpoint_exists'] = true;
}

$result = [
	'timestamp' => date('Y-m-d H:i:s'),
	'connectivity' => $connectivity,
	'tests' => $tests,
	'summary' => [
		'total_tests' => count($tests),
		'successful_tests' => count(array_filter($tests, function ($test) {
			return $test['status'] === 'success';
		})),
		'failed_tests' => count(array_filter($tests, function ($test) {
			return $test['status'] === 'error';
		}))
	]
];

echo json_encode($result, JSON_PRETTY_PRINT);
