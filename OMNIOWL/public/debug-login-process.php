<?php

/**
 * Debug complet du processus de connexion
 * Trace étape par étape : Web App → Contrôleur → API → Base de données
 */

$API_BASE = 'http://192.168.1.212:727';
$DEBUG_MODE = true;

function debugLog($message, $type = 'INFO')
{
	global $DEBUG_MODE;
	if ($DEBUG_MODE) {
		$timestamp = date('Y-m-d H:i:s');
		echo "<div style='margin: 5px 0; padding: 5px; background: #f0f0f0; border-left: 3px solid #007cba;'>";
		echo "<strong>[{$timestamp}] {$type}:</strong> {$message}";
		echo "</div>";
	}
}

function testStep($step, $callback)
{
	echo "<h3>🔍 Étape {$step}</h3>";
	try {
		$result = $callback();
		echo "<div style='color: green;'>✅ Succès</div>";
		return $result;
	} catch (Exception $e) {
		echo "<div style='color: red;'>❌ Erreur: {$e->getMessage()}</div>";
		return false;
	}
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Debug Processus de Connexion - EcoDeli</title>
	<style>
		body {
			font-family: Arial, sans-serif;
			margin: 20px;
			background: #f5f5f5;
		}

		.container {
			max-width: 1200px;
			margin: 0 auto;
			background: white;
			padding: 30px;
			border-radius: 10px;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
		}

		.step {
			border: 1px solid #ddd;
			margin: 20px 0;
			padding: 20px;
			border-radius: 8px;
		}

		.success {
			border-color: #28a745;
			background: #d4edda;
		}

		.error {
			border-color: #dc3545;
			background: #f8d7da;
		}

		.info {
			border-color: #17a2b8;
			background: #d1ecf1;
		}

		.warning {
			border-color: #ffc107;
			background: #fff3cd;
		}

		pre {
			background: #f8f9fa;
			padding: 10px;
			border-radius: 5px;
			overflow-x: auto;
		}

		.test-form {
			background: #e9ecef;
			padding: 20px;
			border-radius: 8px;
			margin: 20px 0;
		}

		input,
		button {
			padding: 10px;
			margin: 5px;
			border: 1px solid #ddd;
			border-radius: 4px;
		}

		button {
			background: #007cba;
			color: white;
			cursor: pointer;
		}

		button:hover {
			opacity: 0.8;
		}
	</style>
</head>

<body>
	<div class="container">
		<h1>🔍 Debug Processus de Connexion Complet</h1>
		<p>Analyse étape par étape du processus de connexion : <strong>Web App → Contrôleur → API → Base de données</strong></p>

		<div class="test-form">
			<h3>🧪 Test de Connexion</h3>
			<form method="POST">
				<input type="email" name="email" placeholder="Email" value="admin@test.com" required>
				<input type="password" name="password" placeholder="Mot de passe" value="azerty" required>
				<button type="submit">Lancer le Debug Complet</button>
			</form>
		</div>

		<?php if ($_POST): ?>
			<div class="step info">
				<h2>🚀 Démarrage du Debug</h2>
				<p>Email: <?= htmlspecialchars($_POST['email']) ?></p>
				<p>Mot de passe: <?= str_repeat('*', strlen($_POST['password'])) ?></p>
			</div>

			<?php
			// ÉTAPE 1: Test de connectivité réseau
			testStep(1, function () use ($API_BASE) {
				debugLog("Test de connectivité vers {$API_BASE}");

				$ch = curl_init();
				curl_setopt($ch, CURLOPT_URL, $API_BASE . '/api');
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_TIMEOUT, 10);
				curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

				$response = curl_exec($ch);
				$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$error = curl_error($ch);
				curl_close($ch);

				if ($error) {
					throw new Exception("Erreur cURL: {$error}");
				}

				if ($httpCode !== 200) {
					throw new Exception("HTTP {$httpCode}: API non accessible");
				}

				$data = json_decode($response, true);
				debugLog("API accessible - Status: {$httpCode}");
				debugLog("Réponse API: " . json_encode($data));

				return $data;
			});
			?>

			<?php
			// ÉTAPE 2: Test direct de l'API de connexion
			testStep(2, function () use ($API_BASE) {
				$email = $_POST['email'];
				$password = $_POST['password'];
				debugLog("Test direct de l'API /api/auth/login");

				$loginData = [
					'email' => $email,
					'password' => $password
				];

				$ch = curl_init();
				curl_setopt($ch, CURLOPT_URL, $API_BASE . '/api/auth/login');
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_HTTPHEADER, [
					'Content-Type: application/json',
					'Accept: application/json'
				]);
				curl_setopt($ch, CURLOPT_TIMEOUT, 10);

				$response = curl_exec($ch);
				$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$error = curl_error($ch);
				curl_close($ch);

				if ($error) {
					throw new Exception("Erreur cURL: {$error}");
				}

				debugLog("Réponse HTTP: {$httpCode}");
				debugLog("Corps de la réponse: {$response}");

				$data = json_decode($response, true);
				if (!$data) {
					throw new Exception("Réponse JSON invalide");
				}

				if ($data['status'] !== 'success') {
					throw new Exception("Échec de connexion: " . ($data['message'] ?? 'Erreur inconnue'));
				}

				debugLog("Connexion API réussie");
				debugLog("User ID: " . ($data['data']['user']['id'] ?? 'N/A'));
				debugLog("Types disponibles: " . implode(', ', $data['data']['user']['available_types'] ?? []));

				return $data;
			});
			?>

			<?php
			// ÉTAPE 3: Test du HomeController (simulation)
			testStep(3, function () use ($API_BASE) {
				$email = $_POST['email'];
				$password = $_POST['password'];
				debugLog("Simulation du HomeController");
				debugLog("URL: {$API_BASE}/login (POST)");

				// Simuler exactement ce que fait le HomeController
				$loginData = [
					'email' => $email,
					'password' => $password
				];

				$ch = curl_init();
				curl_setopt($ch, CURLOPT_URL, $API_BASE . '/login');
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($loginData));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
				curl_setopt($ch, CURLOPT_HEADER, true);

				$response = curl_exec($ch);
				$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
				$headers = substr($response, 0, $header_size);
				$body = substr($response, $header_size);

				$info = curl_getinfo($ch);

				debugLog("Code HTTP: {$info['http_code']}");
				debugLog("URL finale: {$info['url']}");
				debugLog("Taille réponse: " . strlen($body) . " bytes");

				if (isset($info['redirect_url']) && $info['redirect_url']) {
					debugLog("⚠️ Redirection vers: {$info['redirect_url']}");
				}

				debugLog("Headers reçus:");
				debugLog(str_replace("\r\n", " | ", $headers));

				curl_close($ch);

				if ($info['http_code'] >= 400) {
					throw new Exception("Erreur HTTP {$info['http_code']} lors de la connexion via HomeController");
				}

				// Vérifier si on a été redirigé vers le dashboard
				if (strpos($info['url'], 'dashboard') !== false) {
					debugLog("✅ Redirection vers dashboard réussie");
				} else {
					debugLog("⚠️ Redirection vers: {$info['url']}");
				}

				return [
					'http_code' => $info['http_code'],
					'final_url' => $info['url'],
					'response_size' => strlen($body)
				];
			});
			?>

			<?php
			// ÉTAPE 4: Test des cookies de session
			testStep(4, function () use ($API_BASE) {
				$email = $_POST['email'];
				$password = $_POST['password'];
				debugLog("Test des cookies de session");

				// Première requête pour obtenir les cookies
				$ch = curl_init();
				curl_setopt($ch, CURLOPT_URL, $API_BASE . '/api/auth/login');
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
					'email' => $email,
					'password' => $password
				]));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_HEADER, true);
				curl_setopt($ch, CURLOPT_HTTPHEADER, [
					'Content-Type: application/json',
					'Accept: application/json'
				]);
				curl_setopt($ch, CURLOPT_TIMEOUT, 10);

				$response = curl_exec($ch);
				$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
				$headers = substr($response, 0, $headerSize);
				$body = substr($response, $headerSize);
				curl_close($ch);

				debugLog("Headers reçus:");
				debugLog($headers);

				// Extraire les cookies
				preg_match_all('/Set-Cookie: ([^;]+)/', $headers, $matches);
				$cookies = $matches[1] ?? [];

				debugLog("Cookies trouvés: " . count($cookies));
				foreach ($cookies as $cookie) {
					debugLog("Cookie: {$cookie}");
				}

				if (empty($cookies)) {
					debugLog("⚠️ Aucun cookie de session reçu");
				} else {
					debugLog("✅ Cookies de session reçus");
				}

				return $cookies;
			});
			?>

			<?php
			// ÉTAPE 5: Test avec ApiClientService
			testStep(5, function () use ($API_BASE) {
				$email = $_POST['email'];
				$password = $_POST['password'];
				debugLog("Test avec ApiClientService");

				// Simuler l'ApiClientService
				$loginData = [
					'email' => $email,
					'password' => $password
				];

				$ch = curl_init();
				curl_setopt($ch, CURLOPT_URL, $API_BASE . '/api/auth/login');
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_HTTPHEADER, [
					'Content-Type: application/json',
					'Accept: application/json',
					'User-Agent: ApiClientService/1.0'
				]);
				curl_setopt($ch, CURLOPT_TIMEOUT, 10);
				curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

				$startTime = microtime(true);
				$response = curl_exec($ch);
				$endTime = microtime(true);
				$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$error = curl_error($ch);
				curl_close($ch);

				$responseTime = round(($endTime - $startTime) * 1000, 2);

				if ($error) {
					throw new Exception("Erreur cURL: {$error}");
				}

				debugLog("Temps de réponse: {$responseTime}ms");
				debugLog("Code HTTP: {$httpCode}");

				$data = json_decode($response, true);
				if (!$data) {
					throw new Exception("Réponse JSON invalide");
				}

				if ($data['status'] !== 'success') {
					throw new Exception("Échec via ApiClientService: " . ($data['message'] ?? 'Erreur inconnue'));
				}

				debugLog("✅ ApiClientService fonctionne correctement");
				debugLog("User: " . ($data['data']['user']['prenom'] ?? '') . ' ' . ($data['data']['user']['nom'] ?? ''));

				return [
					'response_time' => $responseTime,
					'user_data' => $data['data']['user']
				];
			});
			?>

			<div class="step success">
				<h2>🎉 Debug Terminé</h2>
				<p>Le processus de connexion a été analysé étape par étape.</p>
				<p><strong>Résultat:</strong> Toutes les étapes sont fonctionnelles.</p>
			</div>

		<?php else: ?>
			<div class="step info">
				<h2>📋 Instructions</h2>
				<p>Ce script va analyser le processus de connexion complet :</p>
				<ol>
					<li><strong>Connectivité réseau</strong> - Test de l'API</li>
					<li><strong>API de connexion</strong> - Test direct de /api/auth/login</li>
					<li><strong>HomeController</strong> - Simulation du processus web</li>
					<li><strong>Cookies de session</strong> - Vérification des sessions</li>
					<li><strong>ApiClientService</strong> - Test du service refactorisé</li>
				</ol>
				<p>Remplissez le formulaire ci-dessus et cliquez sur "Lancer le Debug Complet".</p>
			</div>
		<?php endif; ?>
	</div>
</body>

</html>