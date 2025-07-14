<?php

/**
 * 🧪 SCRIPT DE TEST : Vérifier l'API des propositions
 * 
 * Ce script teste l'API pour voir si elle retourne bien les propositions.
 * Usage: php test_propositions.php [annoncePrestatairesId] [userId]
 */

// Configuration
$baseUrl = 'http://localhost'; // Ajustez selon votre config
$annonceId = $argv[1] ?? null;
$userId = $argv[2] ?? null;

if (!$annonceId || !$userId) {
	echo "Usage: php test_propositions.php [annoncePrestatairesId] [userId]\n";
	echo "Exemple: php test_propositions.php 1 5\n";
	exit(1);
}

echo "🧪 TEST API PROPOSITIONS\n";
echo "=======================\n";
echo "Base URL: $baseUrl\n";
echo "Annonce Prestataires ID: $annonceId\n";
echo "User ID: $userId\n\n";

// Test 1: Récupérer une annonce générale pour obtenir les infos
echo "📋 Test 1: Récupération de l'annonce générale...\n";
$url1 = "$baseUrl/api/annonces/$annonceId";
echo "URL: $url1\n";

$response1 = @file_get_contents($url1);
if ($response1 === false) {
	echo "❌ Erreur: Impossible de contacter l'API\n";
	exit(1);
}

$data1 = json_decode($response1, true);
echo "Réponse: " . json_encode($data1, JSON_PRETTY_PRINT) . "\n\n";

if ($data1['status'] !== 'success') {
	echo "❌ Erreur: L'annonce n'existe pas ou erreur API\n";
	exit(1);
}

$annonce = $data1['data'];
$specializedId = $annonce['specialized_id'] ?? null;

if (!$specializedId) {
	echo "❌ Erreur: Pas de specialized_id dans l'annonce\n";
	exit(1);
}

echo "✅ Annonce trouvée: " . $annonce['titre'] . "\n";
echo "Type: " . $annonce['type'] . "\n";
echo "Specialized ID: $specializedId\n\n";

// Test 2: Récupérer les propositions avec le specialized_id
echo "📋 Test 2: Récupération des propositions...\n";
$url2 = "$baseUrl/api/annonces/prestataires/$specializedId/propositions?user_id=$userId";
echo "URL: $url2\n";

$response2 = @file_get_contents($url2);
if ($response2 === false) {
	echo "❌ Erreur: Impossible de contacter l'API des propositions\n";
	exit(1);
}

$data2 = json_decode($response2, true);
echo "Réponse: " . json_encode($data2, JSON_PRETTY_PRINT) . "\n\n";

if ($data2['status'] !== 'success') {
	echo "❌ Erreur API propositions: " . ($data2['message'] ?? 'Erreur inconnue') . "\n";
	exit(1);
}

$propositions = $data2['data']['propositions'] ?? [];
$total = $data2['total'] ?? 0;

echo "✅ Propositions récupérées avec succès!\n";
echo "Nombre total: $total\n";

if (empty($propositions)) {
	echo "ℹ️  Aucune proposition trouvée pour cette annonce\n";
} else {
	echo "📋 Détail des propositions:\n";
	foreach ($propositions as $i => $prop) {
		echo "  Proposition " . ($i + 1) . ":\n";
		echo "    ID: " . $prop['id'] . "\n";
		echo "    Statut: " . $prop['statut'] . "\n";
		echo "    Prix: " . $prop['prix_propose'] . "€\n";
		echo "    Prestataire: " . $prop['prestataire']['nom'] . " " . $prop['prestataire']['prenom'] . "\n";
		echo "    Date: " . $prop['timestamp'] . "\n\n";
	}
}

echo "🎉 Test terminé avec succès!\n";
