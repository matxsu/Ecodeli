<?php

/**
 * Script de debug pour tester l'authentification API
 * Vérifie les cookies de session et les réponses HTTP
 */

echo "<h1>🔐 Test Debug Authentification API</h1>";
echo "<style>body { font-family: Arial, sans-serif; margin: 20px; } .success { color: green; } .error { color: red; } .info { color: blue; } .warning { color: orange; }</style>";

$API_BASE = 'http://192.168.1.212:727';

/**
 * Test avec authentification
 */
function testWithAuth($endpoint, $name, $email = 'mr.elattar.hicham@gmail.com', $password = 'azerty123')
{
	global $API_BASE;

	echo "<h3>🔐 Test Authentifié: {$name}</h3>";

	// Étape 1: Login pour obtenir les cookies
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

	$response = curl_exec($ch);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
	$headers = substr($response, 0, $headerSize);
	$body = substr($response, $headerSize);
	curl_close($ch);

	// Extraire les cookies
	preg_match_all('/^Set-Cookie:\s*([^;]*)/mi', $headers, $matches);
	$cookies = [];
	foreach ($matches[1] as $match) {
		$cookies[] = $match;
	}

	if ($httpCode === 200) {
		$loginResult = json_decode($body, true);
		if ($loginResult && $loginResult['status'] === 'success') {
			echo "<p class='success'>✅ Login réussi</p>";
			echo "<p class='info'>User ID: " . ($loginResult['data']['user']['id'] ?? 'N/A') . "</p>";

			// Étape 2: Test de l'endpoint avec les cookies
			$cookieHeader = implode('; ', $cookies);
			echo "<p class='info'>Cookies: " . substr($cookieHeader, 0, 100) . "...</p>";

			$ch2 = curl_init();
			curl_setopt($ch2, CURLOPT_URL, $API_BASE . $endpoint);
			curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch2, CURLOPT_HTTPHEADER, [
				'Accept: application/json',
				'Cookie: ' . $cookieHeader
			]);
			curl_setopt($ch2, CURLOPT_TIMEOUT, 10);

			$startTime = microtime(true);
			$response2 = curl_exec($ch2);
			$endTime = microtime(true);
			$httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
			curl_close($ch2);

			$responseTime = round(($endTime - $startTime) * 1000, 2);

			if ($httpCode2 === 200) {
				$data = json_decode($response2, true);
				echo "<p class='success'>✅ {$name}: OK ({$responseTime}ms)</p>";
				if (isset($data['data']) && is_array($data['data'])) {
					echo "<p class='info'>Données reçues: " . count($data['data']) . " éléments</p>";
				}
				return true;
			} else {
				echo "<p class='error'>❌ {$name}: HTTP {$httpCode2} ({$responseTime}ms)</p>";
				echo "<p class='warning'>Réponse: " . substr($response2, 0, 200) . "...</p>";
				return false;
			}
		} else {
			echo "<p class='error'>❌ Login échoué: " . ($loginResult['message'] ?? 'Erreur inconnue') . "</p>";
			return false;
		}
	} else {
		echo "<p class='error'>❌ Erreur login: HTTP {$httpCode}</p>";
		return false;
	}
}

/**
 * Test sans authentification
 */
function testWithoutAuth($endpoint, $name)
{
	global $API_BASE;

	echo "<h3>🌐 Test Public: {$name}</h3>";

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $API_BASE . $endpoint);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, [
		'Accept: application/json'
	]);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);

	$startTime = microtime(true);
	$response = curl_exec($ch);
	$endTime = microtime(true);
	$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	$responseTime = round(($endTime - $startTime) * 1000, 2);

	if ($httpCode === 200) {
		$data = json_decode($response, true);
		echo "<p class='success'>✅ {$name}: OK ({$responseTime}ms)</p>";
		if (isset($data['data']) && is_array($data['data'])) {
			echo "<p class='info'>Données reçues: " . count($data['data']) . " éléments</p>";
		}
		return true;
	} elseif ($httpCode === 401) {
		echo "<p class='warning'>⚠️ {$name}: HTTP 401 - Authentification requise ({$responseTime}ms)</p>";
		return false;
	} else {
		echo "<p class='error'>❌ {$name}: HTTP {$httpCode} ({$responseTime}ms)</p>";
		return false;
	}
}

// Tests
echo "<div style='border: 1px solid #ccc; padding: 15px; margin: 20px 0;'>";
echo "<h2>🧪 Tests d'Authentification</h2>";

$successCount = 0;
$totalTests = 0;

// Test 1: Types Prestation avec authentification
$totalTests++;
if (testWithAuth('/api/types-prestation', 'Types Prestation (Auth)')) {
	$successCount++;
}

// Test 2: Types Prestation sans authentification (route publique)
$totalTests++;
if (testWithoutAuth('/api/types-prestation/public', 'Types Prestation (Public)')) {
	$successCount++;
}

// Test 3: Users API avec authentification
$totalTests++;
if (testWithAuth('/api/users', 'Users API (Auth)')) {
	$successCount++;
}

// Test 4: Annonces API avec authentification
$totalTests++;
if (testWithAuth('/api/annonces', 'Annonces API (Auth)')) {
	$successCount++;
}

echo "<p><strong>Résumé: {$successCount}/{$totalTests} tests réussis</strong></p>";
echo "</div>";

// Analyse des entités
echo "<div style='border: 1px solid #ccc; padding: 15px; margin: 20px 0;'>";
echo "<h2>📊 Analyse des Entités</h2>";

echo "<h3>🔍 Structure TYPESPRESTATION</h3>";
echo "<ul>";
echo "<li><strong>Relation:</strong> ManyToOne avec COMPTE via compte_submit</li>";
echo "<li><strong>Champs:</strong> id, nom, description, compte_submit</li>";
echo "<li><strong>Logique:</strong> Un type de prestation peut être créé par un utilisateur</li>";
echo "</ul>";

echo "<h3>🔍 Structure COMPTE</h3>";
echo "<ul>";
echo "<li><strong>Entité principale:</strong> Utilisateur avec authentification</li>";
echo "<li><strong>Relations:</strong> OneToOne avec PARTICULIER, LIVREUR, PRESTATAIRE, etc.</li>";
echo "<li><strong>Authentification:</strong> Via session PHP (user_id)</li>";
echo "</ul>";

echo "<h3>🎯 Problème Identifié</h3>";
echo "<p class='warning'>L'API types-prestation forçait l'authentification même pour la liste publique.</p>";
echo "<p class='info'>✅ <strong>Solution:</strong> Route publique ajoutée à /api/types-prestation/public</p>";
echo "</div>";

// Recommandations
echo "<div style='border: 1px solid #28a745; padding: 15px; margin: 20px 0; background-color: #d4edda;'>";
echo "<h2>✅ Corrections Appliquées</h2>";
echo "<ol>";
echo "<li><strong>Route publique ajoutée:</strong> /api/types-prestation/public (sans auth)</li>";
echo "<li><strong>Route principale modifiée:</strong> /api/types-prestation (auth optionnelle)</li>";
echo "<li><strong>Tests mis à jour:</strong> Utilisent maintenant la route publique</li>";
echo "<li><strong>Logique améliorée:</strong> Distinction entre accès public et privé</li>";
echo "</ol>";

echo "<h3>🚀 Prochaines étapes</h3>";
echo "<p>Testez maintenant <a href='test-refactorisation.html' target='_blank'>test-refactorisation.html</a> - vous devriez voir :</p>";
echo "<ul>";
echo "<li>✅ Types Prestation API (Public): OK</li>";
echo "<li>✅ Connectivité: 4/4 succès</li>";
echo "<li>✅ Taux de réussite: 100%</li>";
echo "</ul>";
echo "</div>";
