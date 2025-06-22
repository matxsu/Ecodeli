<?php
// Script de debug temporaire pour tester les relations
echo "<h2>Debug des relations d'annonces</h2>";

// Test 1: Vérifier l'annonce ID 7
$annonceId = 7;
echo "<h3>1. État actuel de l'annonce $annonceId:</h3>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://192.168.1.212:727/api/annonces/$annonceId");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<pre>Code HTTP: $httpCode</pre>";
if ($response) {
	$data = json_decode($response, true);
	echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";

	if (isset($data['data']['specialized_id'])) {
		$specializedId = $data['data']['specialized_id'];
		echo "<h3>2. ID spécialisé trouvé: $specializedId</h3>";

		// Test 2: Essayer de modifier le type de prestation
		echo "<h3>3. Test de modification du type de prestation:</h3>";

		$updateData = [
			'titre' => 'Test modification relation',
			'description' => 'Description test',
			'prix' => 25.99,
			'date_heure_debut' => '2024-01-25 10:00:00',
			'lieu_depart_id' => 1,
			'type_prestation_id' => 2  // Changer vers ID 2
		];

		echo "<pre>Données à envoyer: " . json_encode($updateData, JSON_PRETTY_PRINT) . "</pre>";

		$ch2 = curl_init();
		curl_setopt($ch2, CURLOPT_URL, "http://192.168.1.212:727/api/annonces/prestataires/$specializedId");
		curl_setopt($ch2, CURLOPT_CUSTOMREQUEST, 'PUT');
		curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($updateData));
		curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch2, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json'
		]);

		$updateResponse = curl_exec($ch2);
		$updateHttpCode = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
		curl_close($ch2);

		echo "<pre>Code HTTP modification: $updateHttpCode</pre>";
		echo "<pre>Réponse: $updateResponse</pre>";

		// Test 3: Vérifier l'état après modification
		echo "<h3>4. État après modification:</h3>";

		$ch3 = curl_init();
		curl_setopt($ch3, CURLOPT_URL, "http://192.168.1.212:727/api/annonces/$annonceId");
		curl_setopt($ch3, CURLOPT_RETURNTRANSFER, true);
		$afterResponse = curl_exec($ch3);
		curl_close($ch3);

		$afterData = json_decode($afterResponse, true);
		echo "<pre>" . json_encode($afterData, JSON_PRETTY_PRINT) . "</pre>";
	} else {
		echo "<p><strong>❌ Pas d'ID spécialisé trouvé!</strong></p>";
	}
} else {
	echo "<p><strong>❌ Pas de réponse de l'API!</strong></p>";
}
