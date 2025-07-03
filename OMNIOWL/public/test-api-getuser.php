<?php
// Test spécifique pour l'endpoint /api/users/{id}
// Créé pour debugger le problème de connexion

$testResults = [];

// 1. Test direct de l'endpoint API
$testResults[] = [
	'test' => 'Direct API Call /api/users/4',
	'description' => 'Appel direct à l\'endpoint API pour récupérer l\'utilisateur ID 4',
	'result' => testDirectApiCall()
];

// 2. Test via cURL avec headers
$testResults[] = [
	'test' => 'cURL with Headers',
	'description' => 'Test avec headers spécifiques pour simuler ApiClientService',
	'result' => testCurlWithHeaders()
];

// 3. Test de la réponse de l'API de base
$testResults[] = [
	'test' => 'Base API Response',
	'description' => 'Vérification que l\'API répond correctement',
	'result' => testBaseApi()
];

function testDirectApiCall()
{
	try {
		$url = 'http://192.168.1.212:727/api/users/4';
		$context = stream_context_create([
			'http' => [
				'method' => 'GET',
				'header' => [
					'Accept: application/json',
					'Content-Type: application/json',
					'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
				],
				'timeout' => 10
			]
		]);

		$response = file_get_contents($url, false, $context);

		if ($response === false) {
			return ['status' => 'error', 'message' => 'Failed to get response'];
		}

		$data = json_decode($response, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			return ['status' => 'error', 'message' => 'Invalid JSON response', 'raw' => substr($response, 0, 500)];
		}

		return [
			'status' => 'success',
			'data' => $data,
			'response_size' => strlen($response)
		];
	} catch (Exception $e) {
		return ['status' => 'error', 'message' => $e->getMessage()];
	}
}

function testCurlWithHeaders()
{
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/api/users/4');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Accept: application/json',
		'Content-Type: application/json',
		'X-Internal-Request: true',
		'User-Agent: ApiClientService/1.0'
	]);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$error = curl_error($ch);
	curl_close($ch);

	if ($error) {
		return ['status' => 'error', 'message' => 'cURL error: ' . $error];
	}

	if ($httpCode !== 200) {
		return ['status' => 'error', 'message' => 'HTTP error: ' . $httpCode, 'response' => substr($response, 0, 500)];
	}

	$data = json_decode($response, true);

	if (json_last_error() !== JSON_ERROR_NONE) {
		return ['status' => 'error', 'message' => 'Invalid JSON response', 'raw' => substr($response, 0, 500)];
	}

	return [
		'status' => 'success',
		'http_code' => $httpCode,
		'data' => $data,
		'response_size' => strlen($response)
	];
}

function testBaseApi()
{
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/api');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, 5);

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$error = curl_error($ch);
	curl_close($ch);

	if ($error) {
		return ['status' => 'error', 'message' => 'cURL error: ' . $error];
	}

	$data = json_decode($response, true);

	return [
		'status' => 'success',
		'http_code' => $httpCode,
		'data' => $data,
		'response_size' => strlen($response)
	];
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Test API GetUser - Debug</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			max-width: 1200px;
			margin: 0 auto;
			padding: 20px;
			background-color: #f8f9fa;
		}

		h1 {
			color: #2c3e50;
			text-align: center;
			margin-bottom: 30px;
		}

		.test-container {
			background: white;
			margin: 20px 0;
			padding: 20px;
			border-radius: 8px;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
		}

		.test-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 15px;
		}

		.test-title {
			font-size: 1.2em;
			font-weight: bold;
			color: #34495e;
		}

		.status {
			padding: 5px 12px;
			border-radius: 20px;
			font-size: 0.9em;
			font-weight: bold;
		}

		.status.success {
			background-color: #d4edda;
			color: #155724;
		}

		.status.error {
			background-color: #f8d7da;
			color: #721c24;
		}

		.test-description {
			color: #666;
			margin-bottom: 15px;
			font-style: italic;
		}

		.result {
			background-color: #f8f9fa;
			border: 1px solid #e9ecef;
			border-radius: 4px;
			padding: 15px;
			font-family: monospace;
			font-size: 0.9em;
			white-space: pre-wrap;
			overflow-x: auto;
		}

		.timestamp {
			text-align: center;
			color: #6c757d;
			font-size: 0.9em;
			margin-top: 20px;
		}

		.highlight {
			background-color: #fff3cd;
			padding: 2px 4px;
			border-radius: 3px;
		}
	</style>
</head>

<body>
	<h1>🔍 Test API GetUser - Debug du Problème de Connexion</h1>

	<div class="timestamp">
		<strong>Exécuté le :</strong> <?php echo date('d/m/Y à H:i:s'); ?>
	</div>

	<?php foreach ($testResults as $test): ?>
		<div class="test-container">
			<div class="test-header">
				<span class="test-title"><?php echo htmlspecialchars($test['test']); ?></span>
				<span class="status <?php echo $test['result']['status']; ?>">
					<?php echo $test['result']['status'] === 'success' ? '✅ SUCCESS' : '❌ ERROR'; ?>
				</span>
			</div>

			<div class="test-description">
				<?php echo htmlspecialchars($test['description']); ?>
			</div>

			<div class="result">
				<?php echo htmlspecialchars(json_encode($test['result'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?>
			</div>
		</div>
	<?php endforeach; ?>

	<div class="test-container">
		<div class="test-header">
			<span class="test-title">📋 Instructions</span>
		</div>
		<div class="test-description">
			Ce test permet de vérifier si l'endpoint <span class="highlight">/api/users/4</span> fonctionne correctement.
			<br><br>
			<strong>Points à vérifier :</strong>
			<ul>
				<li>L'endpoint retourne-t-il bien les données de l'utilisateur ID 4 ?</li>
				<li>Y a-t-il des erreurs HTTP (404, 500, etc.) ?</li>
				<li>La structure JSON est-elle correcte ?</li>
				<li>Les données utilisateur contiennent-elles les champs requis ?</li>
			</ul>
		</div>
	</div>
</body>

</html>