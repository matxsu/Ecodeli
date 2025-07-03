<?php

/**
 * Script de comparaison des performances
 * Compare les versions originales et refactorisées
 */

echo "<h1>⚡ Comparaison des Performances - Original vs Refactorisé</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .comparison { border: 1px solid #ddd; margin: 20px 0; padding: 15px; border-radius: 5px; }
    .original { border-left: 4px solid #dc3545; }
    .refactored { border-left: 4px solid #28a745; }
    .better { background-color: #d4edda; }
    .worse { background-color: #f8d7da; }
    .metric { display: inline-block; margin: 10px; padding: 10px; background: #f8f9fa; border-radius: 3px; }
    .winner { font-weight: bold; color: #28a745; }
    .loser { color: #dc3545; }
</style>";

$API_BASE = 'http://192.168.1.212:727';
$iterations = 5;

/**
 * Test de performance pour une URL donnée
 */
function testPerformance($url, $name)
{
	global $API_BASE;

	$times = [];
	$successes = 0;

	for ($i = 0; $i < 5; $i++) {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $API_BASE . $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

		$startTime = microtime(true);
		$response = curl_exec($ch);
		$endTime = microtime(true);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		$time = round(($endTime - $startTime) * 1000, 2);
		$times[] = $time;

		if ($httpCode === 200) {
			$successes++;
		}
	}

	$avgTime = array_sum($times) / count($times);
	$minTime = min($times);
	$maxTime = max($times);

	return [
		'name' => $name,
		'avg_time' => $avgTime,
		'min_time' => $minTime,
		'max_time' => $maxTime,
		'successes' => $successes,
		'total' => count($times),
		'times' => $times
	];
}

// Tests à effectuer
$tests = [
	['/api', 'Index API'],
	['/api/users', 'Users API'],
	['/api/annonces', 'Annonces API'],
	['/api/types-prestation/public', 'Types Prestation API (Public)'],
	['/debug/annonces-api', 'Debug Original'],
	['/debug-refactored/annonces-api', 'Debug Refactorisé']
];

echo "<div class='comparison'>";
echo "<h2>🧪 Tests de Performance</h2>";
echo "<p>Nombre d'itérations par test: {$iterations}</p>";

$results = [];

foreach ($tests as $test) {
	$result = testPerformance($test[0], $test[1]);
	$results[] = $result;

	$statusClass = $result['successes'] === $result['total'] ? 'better' : 'worse';

	echo "<div class='comparison {$statusClass}'>";
	echo "<h3>{$result['name']}</h3>";
	echo "<div class='metric'>⏱️ Moyenne: <span class='" . ($result['avg_time'] < 50 ? 'winner' : 'loser') . "'>{$result['avg_time']}ms</span></div>";
	echo "<div class='metric'>📊 Min: {$result['min_time']}ms</div>";
	echo "<div class='metric'>📈 Max: {$result['max_time']}ms</div>";
	echo "<div class='metric'>✅ Succès: {$result['successes']}/{$result['total']}</div>";
	echo "</div>";
}

echo "</div>";

// Comparaison directe
echo "<div class='comparison'>";
echo "<h2>📊 Comparaison Directe</h2>";

$originalDebug = null;
$refactoredDebug = null;

foreach ($results as $result) {
	if ($result['name'] === 'Debug Original') {
		$originalDebug = $result;
	} elseif ($result['name'] === 'Debug Refactorisé') {
		$refactoredDebug = $result;
	}
}

if ($originalDebug && $refactoredDebug) {
	$diff = $refactoredDebug['avg_time'] - $originalDebug['avg_time'];
	$overhead = ($diff / $originalDebug['avg_time']) * 100;

	echo "<div class='metric'>";
	echo "<strong>Original:</strong> {$originalDebug['avg_time']}ms<br>";
	echo "<strong>Refactorisé:</strong> {$refactoredDebug['avg_time']}ms<br>";
	echo "<strong>Différence:</strong> " . ($diff > 0 ? '+' : '') . "{$diff}ms<br>";
	echo "<strong>Overhead:</strong> " . ($overhead > 0 ? '+' : '') . round($overhead, 1) . "%";
	echo "</div>";

	if ($overhead < 50) {
		echo "<p class='winner'>✅ Overhead acceptable (< 50%)</p>";
	} else {
		echo "<p class='loser'>⚠️ Overhead élevé (> 50%)</p>";
	}
}

echo "</div>";

// Recommandations
echo "<div class='comparison'>";
echo "<h2>🎯 Recommandations</h2>";

$apiSuccess = 0;
$totalApiTests = 0;

foreach ($results as $result) {
	if (strpos($result['name'], 'API') !== false) {
		$totalApiTests++;
		if ($result['successes'] === $result['total']) {
			$apiSuccess++;
		}
	}
}

echo "<p><strong>Connectivité API:</strong> {$apiSuccess}/{$totalApiTests} endpoints fonctionnels</p>";

if ($apiSuccess === $totalApiTests) {
	echo "<p class='winner'>✅ Tous les endpoints API fonctionnent correctement</p>";
} else {
	echo "<p class='loser'>❌ Certains endpoints API ont des problèmes</p>";
}

echo "<h3>🚀 Prochaines étapes</h3>";
echo "<ol>";
echo "<li>Testez les contrôleurs refactorisés en production</li>";
echo "<li>Surveillez les logs de performance</li>";
echo "<li>Optimisez si l'overhead est trop élevé</li>";
echo "<li>Migrez progressivement les autres contrôleurs</li>";
echo "</ol>";

echo "</div>";

// Liens utiles
echo "<div class='comparison'>";
echo "<h2>🔗 Liens Utiles</h2>";
echo "<p>";
echo "<a href='/test-refactorisation.html' target='_blank'>🧪 Test de Refactorisation</a> | ";
echo "<a href='/test-auth-debug.php' target='_blank'>🔐 Test d'Authentification</a> | ";
echo "<a href='/debug/annonces-api' target='_blank'>🔍 Debug Original</a> | ";
echo "<a href='/debug-refactored/annonces-api' target='_blank'>🔧 Debug Refactorisé</a>";
echo "</p>";
echo "</div>";
