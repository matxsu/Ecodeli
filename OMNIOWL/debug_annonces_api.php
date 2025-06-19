<?php
// ✅ SCRIPT DE DEBUG POUR TESTER L'API ANNONCES

// Chargement de l'autoloader Symfony
require_once __DIR__ . '/vendor/autoload.php';

// Récupération du kernel Symfony
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Création d'un environnement minimal pour tester
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/debug';
$_SERVER['SCRIPT_NAME'] = '/debug';

// Boot du kernel
$kernel = new \App\Kernel('dev', true);
$kernel->boot();

// Récupération du container
$container = $kernel->getContainer();

echo "🔍 === DEBUG API ANNONCES ===\n\n";

try {
	// Test 1: Vérifier l'API sans user_id
	echo "📌 Test 1: API sans user_id\n";
	$controller = $container->get('App\Controller\Api\AnnoncesApiController');
	$request = new Request();
	$response = $controller->index($request);
	$data = json_decode($response->getContent(), true);

	echo "Status: " . ($data['status'] ?? 'null') . "\n";
	echo "Data count: " . (isset($data['data']) ? count($data['data']) : 'null') . "\n";
	echo "Raw response: " . substr($response->getContent(), 0, 200) . "...\n\n";

	// Test 2: Avec un user_id (changez l'ID selon vos données)
	echo "📌 Test 2: API avec user_id=1\n";
	$request2 = new Request();
	$request2->query->set('user_id', '1');
	$response2 = $controller->index($request2);
	$data2 = json_decode($response2->getContent(), true);

	echo "Status: " . ($data2['status'] ?? 'null') . "\n";
	echo "Data count: " . (isset($data2['data']) ? count($data2['data']) : 'null') . "\n";
	echo "Raw response: " . substr($response2->getContent(), 0, 500) . "...\n\n";

	// Test 3: Vérifier UserAPI
	echo "📌 Test 3: UserAPI pour user_id=1\n";
	$userController = $container->get('App\Controller\Api\UserApiController');
	$userResponse = $userController->show(1);
	$userData = json_decode($userResponse->getContent(), true);

	echo "User Status: " . ($userData['status'] ?? 'null') . "\n";
	echo "User Data: " . (isset($userData['data']) ? 'Present' : 'Null') . "\n";
	echo "User Raw: " . substr($userResponse->getContent(), 0, 300) . "...\n\n";

	// Test 4: Vérifier les entités directement
	echo "📌 Test 4: Vérification directe en base\n";
	$em = $container->get('doctrine.orm.entity_manager');

	$compteCount = $em->getRepository('App\Entity\COMPTE')->createQueryBuilder('c')
		->select('count(c.id)')
		->getQuery()
		->getSingleScalarResult();
	echo "Nombre de comptes: $compteCount\n";

	$annoncesCount = $em->getRepository('App\Entity\ANNONCES')->createQueryBuilder('a')
		->select('count(a.id)')
		->getQuery()
		->getSingleScalarResult();
	echo "Nombre d'annonces: $annoncesCount\n";

	// Vérifier si user_id=1 existe
	$user1 = $em->getRepository('App\Entity\COMPTE')->find(1);
	echo "User ID 1 existe: " . ($user1 ? 'Oui' : 'Non') . "\n";

	if ($user1) {
		$annoncesUser1 = $em->getRepository('App\Entity\ANNONCES')->findBy(['auteur' => $user1]);
		echo "Annonces pour user 1: " . count($annoncesUser1) . "\n";
	}
} catch (\Exception $e) {
	echo "❌ ERREUR: " . $e->getMessage() . "\n";
	echo "Fichier: " . $e->getFile() . "\n";
	echo "Ligne: " . $e->getLine() . "\n";
	echo "Trace: " . $e->getTraceAsString() . "\n";
}

echo "\n🔍 === FIN DEBUG ===\n";
