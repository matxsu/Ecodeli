<?php
// Test direct de la route d'update
$url = 'http://localhost/annonces/7/update/prestation';

$data = [
	'titre' => 'Test titre',
	'description' => 'Test description',
	'prix' => 50.0,
	'date_debut' => '2024-01-01 10:00:00',
	'lieu_depart' => 2,
	'type_prestation' => 2
];

$options = [
	'http' => [
		'header' => [
			"Content-type: application/json",
			"X-Requested-With: XMLHttpRequest"
		],
		'method' => 'POST',
		'content' => json_encode($data)
	]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "Response: " . $result . "\n";
echo "HTTP Response Headers: " . print_r($http_response_header, true) . "\n";
