<?php
// Test simple de l'API de rôles
session_start();

// Simuler une session admin (remplacez par un vrai ID admin)
$_SESSION['user_id'] = 1; // Remplacez par un ID d'admin existant

// Test data
$userId = 2; // ID de l'utilisateur à modifier (remplacez par un ID existant)
$role = 'prestataire';
$action = 'activate';

// Simulation de l'appel
$url = "http://localhost/dashboard/admin/user/$userId/toggle-role/$role";

$postData = ['action' => $action];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
	'X-Requested-With: XMLHttpRequest'
]);

// Include session cookies if needed
$cookieHeader = '';
foreach ($_COOKIE as $name => $value) {
	$cookieHeader .= "$name=$value; ";
}
if ($cookieHeader) {
	curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge(
		curl_getopt($ch, CURLOPT_HTTPHEADER) ?: [],
		["Cookie: " . rtrim($cookieHeader, '; ')]
	));
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response: $response\n";
