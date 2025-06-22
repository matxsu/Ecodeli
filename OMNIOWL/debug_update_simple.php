<?php
require_once 'vendor/autoload.php';

use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

$kernel = new Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

// Simuler une requête PUT vers l'API
$data = [
	'titre' => 'Test Modification',
	'description' => 'Description modifiée',
	'prix' => 150.00,
	'date_heure_debut' => '2024-01-15 10:00:00',
	'lieu_depart' => 2,
	'lieu_arrivee' => 3,
	'type_prestation' => 4
];

echo "<h2>Test direct de l'API de mise à jour</h2>";
echo "<h3>Données à envoyer:</h3>";
echo "<pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";

$request = Request::create(
	'/api/annonces/7', // Remplacez 7 par l'ID de votre annonce
	'PUT',
	[],
	[],
	[],
	['CONTENT_TYPE' => 'application/json'],
	json_encode($data)
);

try {
	$response = $kernel->handle($request);
	echo "<h3>Réponse de l'API:</h3>";
	echo "<pre>Status Code: " . $response->getStatusCode() . "</pre>";
	echo "<pre>" . $response->getContent() . "</pre>";
} catch (Exception $e) {
	echo "<h3>Erreur:</h3>";
	echo "<pre>" . $e->getMessage() . "</pre>";
	echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
