<?php
// Debug détaillé du processus de connexion
// Reproduit exactement ce que fait HomeController.login()

session_start();

function debugLogin($email, $password)
{
	$results = [];

	// Étape 1 : Vérification des paramètres
	$results['step1'] = [
		'title' => 'Vérification des paramètres',
		'email' => $email,
		'password' => $password ? '***' : 'vide',
		'status' => (!empty($email) && !empty($password)) ? 'success' : 'error'
	];

	if (!$email || !$password) {
		$results['step1']['error'] = 'Email et mot de passe requis';
		return $results;
	}

	// Étape 2 : Appel API
	$results['step2'] = [
		'title' => 'Appel API /api/auth/login',
		'url' => 'http://192.168.1.212:727/api/auth/login',
		'method' => 'POST'
	];

	try {
		$startTime = microtime(true);

		$postData = json_encode([
			'email' => $email,
			'password' => $password
		]);

		// Utiliser cURL comme le fait Symfony HttpClient
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/api/auth/login');
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 30);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Accept: application/json'
		]);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		$results['step2']['http_code'] = $httpCode;
		if ($curlError) {
			$results['step2']['curl_error'] = $curlError;
		}
		$endTime = microtime(true);

		$results['step2']['response_time'] = round(($endTime - $startTime) * 1000, 2) . 'ms';
		$results['step2']['raw_response'] = $response;

		if ($response === false) {
			$results['step2']['status'] = 'error';
			$results['step2']['error'] = 'Échec de la requête HTTP';
			return $results;
		}

		$data = json_decode($response, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			$results['step2']['status'] = 'error';
			$results['step2']['error'] = 'Réponse JSON invalide: ' . json_last_error_msg();
			return $results;
		}

		$results['step2']['status'] = 'success';
		$results['step2']['data'] = $data;
	} catch (Exception $e) {
		$results['step2']['status'] = 'error';
		$results['step2']['error'] = 'Exception: ' . $e->getMessage();
		return $results;
	}

	// Étape 3 : Vérification de la réponse
	$results['step3'] = [
		'title' => 'Vérification de la réponse API'
	];

	if (!isset($data['status'])) {
		$results['step3']['status'] = 'error';
		$results['step3']['error'] = 'Réponse API sans status';
		return $results;
	}

	if ($data['status'] !== 'success') {
		$results['step3']['status'] = 'error';
		$results['step3']['error'] = 'API retourne: ' . ($data['message'] ?? 'Erreur inconnue');
		return $results;
	}

	if (!isset($data['data']['user'])) {
		$results['step3']['status'] = 'error';
		$results['step3']['error'] = 'Données utilisateur manquantes';
		$results['step3']['data_structure'] = $data;
		return $results;
	}

	$results['step3']['status'] = 'success';
	$results['step3']['user_data'] = $data['data']['user'];

	// Étape 4 : Gestion de la session
	$results['step4'] = [
		'title' => 'Gestion de la session'
	];

	try {
		$userData = $data['data']['user'];

		// Simuler ce que fait HomeController
		$_SESSION['user_id'] = $userData['id'];
		$_SESSION['user_email'] = $userData['email'];
		$_SESSION['user_name'] = $userData['prenom'] . ' ' . $userData['nom'];
		$_SESSION['user_available_types'] = $userData['available_types'];
		$_SESSION['user_data_json'] = json_encode($userData);

		$results['step4']['status'] = 'success';
		$results['step4']['session_data'] = [
			'user_id' => $_SESSION['user_id'],
			'user_email' => $_SESSION['user_email'],
			'user_name' => $_SESSION['user_name'],
			'user_available_types' => $_SESSION['user_available_types']
		];
	} catch (Exception $e) {
		$results['step4']['status'] = 'error';
		$results['step4']['error'] = 'Erreur session: ' . $e->getMessage();
		return $results;
	}

	// Étape 5 : Test de redirection
	$results['step5'] = [
		'title' => 'Test de redirection vers dashboard'
	];

	try {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, 'http://192.168.1.212:727/dashboard/selection');
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			'Cookie: PHPSESSID=' . session_id()
		]);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
		curl_close($ch);

		$results['step5']['http_code'] = $httpCode;
		$results['step5']['final_url'] = $finalUrl;

		if (strpos($finalUrl, '/dashboard') !== false) {
			$results['step5']['status'] = 'success';
			$results['step5']['message'] = 'Redirection vers dashboard réussie';
		} else {
			$results['step5']['status'] = 'error';
			$results['step5']['message'] = 'Redirection vers: ' . $finalUrl;
		}
	} catch (Exception $e) {
		$results['step5']['status'] = 'error';
		$results['step5']['error'] = 'Erreur test redirection: ' . $e->getMessage();
	}

	return $results;
}

// Exécuter le test
$email = 'admin@test.com';
$password = 'password123';
$results = debugLogin($email, $password);

?>
<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Debug Login Détaillé</title>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			max-width: 1000px;
			margin: 0 auto;
			padding: 20px;
			background-color: #f8f9fa;
		}

		h1 {
			color: #2c3e50;
			text-align: center;
			margin-bottom: 30px;
		}

		.step {
			background: white;
			margin: 20px 0;
			padding: 20px;
			border-radius: 8px;
			box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
		}

		.step-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 15px;
		}

		.step-title {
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

		.content {
			background-color: #f8f9fa;
			border: 1px solid #e9ecef;
			border-radius: 4px;
			padding: 15px;
			font-family: monospace;
			font-size: 0.9em;
			white-space: pre-wrap;
			overflow-x: auto;
		}

		.summary {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			color: white;
			padding: 20px;
			border-radius: 8px;
			margin-bottom: 20px;
			text-align: center;
		}

		.error-highlight {
			background-color: #fff3cd;
			border: 1px solid #ffeaa7;
			padding: 10px;
			border-radius: 4px;
			margin: 10px 0;
		}
	</style>
</head>

<body>
	<h1>🔍 Debug Login Détaillé</h1>

	<div class="summary">
		<h2>🎯 Objectif</h2>
		<p>Reproduire exactement le processus de connexion du HomeController pour identifier où il échoue.</p>
		<p><strong>Test avec :</strong> <?php echo $email; ?> / <?php echo $password ? '***' : 'vide'; ?></p>
	</div>

	<?php foreach ($results as $stepKey => $step): ?>
		<div class="step">
			<div class="step-header">
				<span class="step-title"><?php echo htmlspecialchars($step['title']); ?></span>
				<span class="status <?php echo $step['status'] ?? 'unknown'; ?>">
					<?php echo ($step['status'] ?? 'unknown') === 'success' ? '✅ SUCCESS' : '❌ ERROR'; ?>
				</span>
			</div>

			<?php if (isset($step['error'])): ?>
				<div class="error-highlight">
					<strong>Erreur :</strong> <?php echo htmlspecialchars($step['error']); ?>
				</div>
			<?php endif; ?>

			<div class="content">
				<?php echo htmlspecialchars(json_encode($step, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?>
			</div>
		</div>
	<?php endforeach; ?>

	<div class="step">
		<div class="step-header">
			<span class="step-title">🔧 Recommandations</span>
		</div>
		<div class="content">
			<?php
			$successCount = 0;
			$totalSteps = count($results);

			foreach ($results as $step) {
				if (isset($step['status']) && $step['status'] === 'success') {
					$successCount++;
				}
			}

			echo "Étapes réussies : {$successCount}/{$totalSteps}\n\n";

			if ($successCount === $totalSteps) {
				echo "🎉 Tous les tests sont réussis !\n";
				echo "Le processus de connexion fonctionne correctement.\n";
				echo "Le problème pourrait être dans l'interface utilisateur ou les redirections Symfony.\n";
			} else {
				echo "❌ Des étapes ont échoué.\n";
				echo "Vérifiez les erreurs ci-dessus pour identifier le problème.\n";
			}
			?>
		</div>
	</div>
</body>

</html>