<?php
// Script de debug pour tester l'API de mise à jour
echo "<h2>Test de l'API de mise à jour d'annonce</h2>";

// Données de test
$data = [
	'titre' => 'Test Modification API',
	'description' => 'Description modifiée via test direct',
	'prix' => 175.50,
	'date_heure_debut' => '2024-01-20 14:00:00',
	'lieu_depart' => 2,
	'lieu_arrivee' => 3,
	'type_prestation' => 4
];

$annonceId = 7; // Changez selon votre annonce

echo "<h3>Données à envoyer:</h3>";
echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";

// Utiliser cURL pour appeler l'API
$url = 'http://localhost:8000/api/annonces/' . $annonceId; // Adaptez l'URL
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
	'Content-Type: application/json',
	'Content-Length: ' . strlen(json_encode($data))
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<h3>Résultat:</h3>";
echo "<pre>Code HTTP: " . $httpCode . "</pre>";

if ($error) {
	echo "<pre>Erreur cURL: " . $error . "</pre>";
} else {
	echo "<pre>Réponse: " . $response . "</pre>";
}

// Test aussi avec une requête GET pour voir l'état actuel
echo "<h3>État actuel de l'annonce (GET):</h3>";
$getUrl = 'http://localhost:8000/api/annonces/' . $annonceId;
$getCh = curl_init();
curl_setopt($getCh, CURLOPT_URL, $getUrl);
curl_setopt($getCh, CURLOPT_RETURNTRANSFER, true);
$getResponse = curl_exec($getCh);
$getHttpCode = curl_getinfo($getCh, CURLINFO_HTTP_CODE);
curl_close($getCh);

echo "<pre>Code HTTP GET: " . $getHttpCode . "</pre>";
echo "<pre>Données actuelles: " . $getResponse . "</pre>";
