<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->loadEnv(__DIR__ . '/../.env');

$kernel = new Kernel($_ENV['APP_ENV'], (bool) $_ENV['APP_DEBUG']);
$kernel->boot();

$container = $kernel->getContainer();
$entityManager = $container->get('doctrine.orm.entity_manager');

// Récupérer l'utilisateur avec l'ID 3
$userRepository = $entityManager->getRepository('App\Entity\COMPTE');
$user = $userRepository->find(3);

if (!$user) {
	echo "Utilisateur avec l'ID 3 non trouvé\n";
	exit;
}

echo "=== INFORMATIONS UTILISATEUR ID 3 ===\n";
echo "ID: " . $user->getId() . "\n";
echo "Email: " . $user->getEmail() . "\n";
echo "Nom: " . $user->getNom() . "\n";
echo "Prénom: " . $user->getPrenom() . "\n";
echo "\n=== RÔLES ACTUELS ===\n";

// Vérifier chaque rôle
$particulier = $user->getParticulier();
echo "Particulier: " . ($particulier ? "OUI (ID: " . $particulier->getId() . ")" : "NON") . "\n";

$prestataire = $user->getPrestataire();
echo "Prestataire: " . ($prestataire ? "OUI (ID: " . $prestataire->getId() . ")" : "NON") . "\n";

$livreur = $user->getLivreur();
echo "Livreur: " . ($livreur ? "OUI (ID: " . $livreur->getId() . ")" : "NON") . "\n";

$commercant = $user->getCommercant();
echo "Commerçant: " . ($commercant ? "OUI (ID: " . $commercant->getId() . ")" : "NON") . "\n";

$admin = $user->getAdmin();
echo "Admin: " . ($admin ? "OUI (ID: " . $admin->getId() . ")" : "NON") . "\n";

echo "\n=== VÉRIFICATION DANS LA BASE DE DONNÉES ===\n";

// Vérification directe dans la base
$connection = $entityManager->getConnection();

// Compter les enregistrements dans chaque table de rôle
$tables = ['particulier', 'prestataire', 'livreur', 'commercant', 'admin'];

foreach ($tables as $table) {
	$sql = "SELECT COUNT(*) as count FROM $table WHERE compte_id = ?";
	$result = $connection->executeQuery($sql, [3]);
	$count = $result->fetchOne();
	echo "Table $table: $count enregistrement(s)\n";
}

echo "\n=== DÉTAILS DES RÔLES ===\n";

foreach ($tables as $table) {
	$sql = "SELECT * FROM $table WHERE compte_id = ?";
	$result = $connection->executeQuery($sql, [3]);
	$data = $result->fetchAllAssociative();

	if (!empty($data)) {
		echo "--- Table $table ---\n";
		foreach ($data as $row) {
			foreach ($row as $column => $value) {
				echo "$column: $value\n";
			}
			echo "\n";
		}
	}
}
