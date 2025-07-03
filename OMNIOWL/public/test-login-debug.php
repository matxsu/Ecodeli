<?php

/**
 * Script de debug pour tester la connexion
 * Identifie les problèmes d'authentification
 */

echo "<h1>🔐 Test Debug Connexion</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test { border: 1px solid #ddd; margin: 20px 0; padding: 15px; border-radius: 5px; }
    .success { border-left: 4px solid #28a745; background-color: #d4edda; }
    .error { border-left: 4px solid #dc3545; background-color: #f8d7da; }
    .warning { border-left: 4px solid #ffc107; background-color: #fff3cd; }
    .info { border-left: 4px solid #17a2b8; background-color: #d1ecf1; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

$API_BASE = 'http://192.168.1.212:727';

/**
 * Test de connexion avec les identifiants fournis
 */
function testLogin($email, $password)
{
	global $API_BASE;

	echo "<div class='test info'>";
	echo "<h3>🔐 Test de Connexion</h3>";
	echo "<p><strong>Email:</strong> {$email}</p>";
	echo "<p><strong>Mot de passe:</strong> " . str_repeat('*', strlen($password)) . "</p>";

	$loginData = [
		'email' => $email,
		'password' => $password
	];

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $API_BASE . '/api/auth/login');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Content-Type: application/json',
		'Accept: application/json'
	]);
	curl_setopt($ch, CURLOPT_HEADER, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);
	curl_setopt($ch, CURLOPT_VERBOSE, true);

	$startTime = microtime(true);
	$response = curl_exec($ch);
	$endTime = microtime(true);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
	$headers = substr($response, 0, $headerSize);
	$body = substr($response, $headerSize);
	$error = curl_error($ch);
	curl_close($ch);

	$responseTime = round(($endTime - $startTime) * 1000, 2);

	echo "<p><strong>Temps de réponse:</strong> {$responseTime}ms</p>";
	echo "<p><strong>Code HTTP:</strong> {$httpCode}</p>";

	if ($error) {
		echo "<div class='test error'>";
		echo "<h4>❌ Erreur cURL</h4>";
		echo "<p>{$error}</p>";
		echo "</div>";
		return false;
	}

	// Extraire les cookies
	preg_match_all('/^Set-Cookie:\s*([^;]*)/mi', $headers, $matches);
	$cookies = [];
	foreach ($matches[1] as $match) {
		$cookies[] = $match;
	}

	echo "<h4>📋 Headers de réponse:</h4>";
	echo "<pre>" . htmlspecialchars($headers) . "</pre>";

	echo "<h4>🍪 Cookies reçus:</h4>";
	if (empty($cookies)) {
		echo "<p>Aucun cookie reçu</p>";
	} else {
		foreach ($cookies as $cookie) {
			echo "<p>" . htmlspecialchars($cookie) . "</p>";
		}
	}

	echo "<h4>📄 Corps de la réponse:</h4>";
	echo "<pre>" . htmlspecialchars($body) . "</pre>";

	if ($httpCode === 200) {
		$data = json_decode($body, true);
		if ($data && $data['status'] === 'success') {
			echo "<div class='test success'>";
			echo "<h4>✅ Connexion réussie!</h4>";
			echo "<p><strong>User ID:</strong> " . ($data['data']['user']['id'] ?? 'N/A') . "</p>";
			echo "<p><strong>Nom:</strong> " . ($data['data']['user']['nom'] ?? 'N/A') . "</p>";
			echo "<p><strong>Email:</strong> " . ($data['data']['user']['email'] ?? 'N/A') . "</p>";
			echo "</div>";

			// Test avec les cookies reçus
			testWithCookies($cookies);

			return true;
		} else {
			echo "<div class='test error'>";
			echo "<h4>❌ Connexion échouée</h4>";
			echo "<p><strong>Message:</strong> " . ($data['message'] ?? 'Erreur inconnue') . "</p>";
			echo "</div>";
			return false;
		}
	} else {
		echo "<div class='test error'>";
		echo "<h4>❌ Erreur HTTP {$httpCode}</h4>";
		echo "<p>La requête a échoué avec le code {$httpCode}</p>";
		echo "</div>";
		return false;
	}

	echo "</div>";
}

/**
 * Test avec les cookies de session
 */
function testWithCookies($cookies)
{
	global $API_BASE;

	if (empty($cookies)) {
		echo "<div class='test warning'>";
		echo "<h4>⚠️ Aucun cookie pour tester</h4>";
		echo "</div>";
		return;
	}

	echo "<div class='test info'>";
	echo "<h3>🍪 Test avec Cookies</h3>";

	$cookieHeader = implode('; ', $cookies);

	// Test de l'API users avec authentification
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $API_BASE . '/api/users');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Accept: application/json',
		'Cookie: ' . $cookieHeader
	]);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);

	$startTime = microtime(true);
	$response = curl_exec($ch);
	$endTime = microtime(true);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	$responseTime = round(($endTime - $startTime) * 1000, 2);

	echo "<p><strong>Test API /api/users:</strong></p>";
	echo "<p>Code HTTP: {$httpCode}</p>";
	echo "<p>Temps: {$responseTime}ms</p>";

	if ($httpCode === 200) {
		echo "<div class='test success'>";
		echo "<h4>✅ API accessible avec authentification</h4>";
		echo "</div>";
	} else {
		echo "<div class='test error'>";
		echo "<h4>❌ API non accessible (HTTP {$httpCode})</h4>";
		echo "</div>";
	}

	echo "</div>";
}

/**
 * Test de connectivité générale
 */
function testConnectivity()
{
	global $API_BASE;

	echo "<div class='test info'>";
	echo "<h3>🌐 Test de Connectivité</h3>";

	$endpoints = [
		'/api' => 'Index API',
		'/api/auth/login' => 'Login API',
		'/api/users' => 'Users API',
		'/api/annonces' => 'Annonces API'
	];

	foreach ($endpoints as $endpoint => $name) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $API_BASE . $endpoint);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 5);
		curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

		$startTime = microtime(true);
		$response = curl_exec($ch);
		$endTime = microtime(true);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		$responseTime = round(($endTime - $startTime) * 1000, 2);

		$statusClass = $httpCode < 400 ? 'success' : 'error';
		$statusIcon = $httpCode < 400 ? '✅' : '❌';

		echo "<div class='test {$statusClass}'>";
		echo "<h4>{$statusIcon} {$name}</h4>";
		echo "<p>URL: {$endpoint}</p>";
		echo "<p>Code HTTP: {$httpCode}</p>";
		echo "<p>Temps: {$responseTime}ms</p>";
		echo "</div>";
	}

	echo "</div>";
}

// Tests
echo "<div class='test info'>";
echo "<h2>🧪 Tests de Debug Connexion</h2>";
echo "<p>Ce script teste la connectivité et l'authentification de l'API.</p>";
echo "</div>";

// Test de connectivité générale
testConnectivity();

// Test de connexion avec les identifiants par défaut
$defaultEmail = 'mr.elattar.hicham@gmail.com';
$defaultPassword = 'azerty123';

testLogin($defaultEmail, $defaultPassword);

// Formulaire pour tester d'autres identifiants
echo "<div class='test info'>";
echo "<h3>🔧 Tester d'autres identifiants</h3>";
echo "<form method='post' style='margin: 20px 0;'>";
echo "<p><label>Email: <input type='email' name='email' value='{$defaultEmail}' required></label></p>";
echo "<p><label>Mot de passe: <input type='password' name='password' value='{$defaultPassword}' required></label></p>";
echo "<p><button type='submit'>Tester la connexion</button></p>";
echo "</form>";
echo "</div>";

// Traitement du formulaire
if ($_POST) {
	$email = $_POST['email'] ?? '';
	$password = $_POST['password'] ?? '';

	if ($email && $password) {
		echo "<hr>";
		testLogin($email, $password);
	}
}

// Recommandations
echo "<div class='test info'>";
echo "<h2>🎯 Recommandations</h2>";
echo "<ol>";
echo "<li><strong>Vérifiez les logs serveur:</strong> Regardez les logs PHP pour les erreurs</li>";
echo "<li><strong>Testez l'API directement:</strong> Utilisez Postman ou curl</li>";
echo "<li><strong>Vérifiez la base de données:</strong> Les utilisateurs existent-ils ?</li>";
echo "<li><strong>Vérifiez les sessions:</strong> Les cookies sont-ils correctement configurés ?</li>";
echo "</ol>";

echo "<h3>🔗 Liens utiles</h3>";
echo "<p>";
echo "<a href='/api' target='_blank'>Test API Index</a> | ";
echo "<a href='/test-refactorisation.html' target='_blank'>Test Refactorisation</a> | ";
echo "<a href='/test-auth-debug.php' target='_blank'>Test Auth Debug</a>";
echo "</p>";
echo "</div>";
