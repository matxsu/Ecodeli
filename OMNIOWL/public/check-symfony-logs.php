<?php

/**
 * Vérification des logs Symfony pour identifier les erreurs de connexion
 */

$LOG_DIR = __DIR__ . '/../var/log/';
$DEBUG_MODE = true;

function debugLog($message, $type = 'INFO')
{
	global $DEBUG_MODE;
	if ($DEBUG_MODE) {
		$timestamp = date('Y-m-d H:i:s');
		echo "<div style='margin: 5px 0; padding: 5px; background: #f0f0f0; border-left: 3px solid #007cba;'>";
		echo "<strong>[{$timestamp}] {$type}:</strong> {$message}";
		echo "</div>";
	}
}

function readLogFile($filename)
{
	global $LOG_DIR;
	$filepath = $LOG_DIR . $filename;

	if (!file_exists($filepath)) {
		return "Fichier non trouvé: {$filename}";
	}

	$content = file_get_contents($filepath);
	if ($content === false) {
		return "Impossible de lire le fichier: {$filename}";
	}

	return $content;
}

function findRecentErrors($content, $minutes = 5)
{
	$lines = explode("\n", $content);
	$recentErrors = [];
	$cutoffTime = time() - ($minutes * 60);

	foreach ($lines as $line) {
		if (empty(trim($line))) continue;

		// Chercher les erreurs récentes
		if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
			$logTime = strtotime($matches[1]);
			if ($logTime >= $cutoffTime) {
				if (
					stripos($line, 'error') !== false ||
					stripos($line, 'exception') !== false ||
					stripos($line, 'fatal') !== false
				) {
					$recentErrors[] = $line;
				}
			}
		}
	}

	return $recentErrors;
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Vérification Logs Symfony - EcoDeli</title>
	<style>
		body {
			font-family: Arial, sans-serif;
			margin: 20px;
			background: #f5f5f5;
		}

		.container {
			max-width: 1200px;
			margin: 0 auto;
			background: white;
			padding: 30px;
			border-radius: 10px;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
		}

		.log-section {
			border: 1px solid #ddd;
			margin: 20px 0;
			padding: 20px;
			border-radius: 8px;
		}

		.error {
			border-color: #dc3545;
			background: #f8d7da;
		}

		.warning {
			border-color: #ffc107;
			background: #fff3cd;
		}

		.info {
			border-color: #17a2b8;
			background: #d1ecf1;
		}

		.success {
			border-color: #28a745;
			background: #d4edda;
		}

		pre {
			background: #f8f9fa;
			padding: 10px;
			border-radius: 5px;
			overflow-x: auto;
			font-size: 12px;
			max-height: 400px;
			overflow-y: auto;
		}

		.error-line {
			color: #dc3545;
			font-weight: bold;
		}

		.warning-line {
			color: #856404;
		}

		.info-line {
			color: #0c5460;
		}

		.refresh-btn {
			background: #007cba;
			color: white;
			padding: 10px 20px;
			border: none;
			border-radius: 5px;
			cursor: pointer;
			margin: 10px 0;
		}

		.refresh-btn:hover {
			opacity: 0.8;
		}
	</style>
</head>

<body>
	<div class="container">
		<h1>📋 Vérification des Logs Symfony</h1>
		<p>Analyse des logs pour identifier les erreurs de connexion et autres problèmes.</p>

		<button class="refresh-btn" onclick="location.reload()">🔄 Actualiser les Logs</button>

		<?php
		// Vérifier si le répertoire de logs existe
		if (!is_dir($LOG_DIR)) {
			echo "<div class='log-section error'>";
			echo "<h3>❌ Répertoire de logs non trouvé</h3>";
			echo "<p>Répertoire attendu: {$LOG_DIR}</p>";
			echo "</div>";
		} else {
			debugLog("Répertoire de logs trouvé: {$LOG_DIR}");

			// Lister tous les fichiers de logs
			$logFiles = glob($LOG_DIR . '*.log');
			if (empty($logFiles)) {
				echo "<div class='log-section warning'>";
				echo "<h3>⚠️ Aucun fichier de log trouvé</h3>";
				echo "<p>Répertoire: {$LOG_DIR}</p>";
				echo "</div>";
			} else {
				echo "<div class='log-section info'>";
				echo "<h3>📁 Fichiers de logs trouvés</h3>";
				echo "<ul>";
				foreach ($logFiles as $file) {
					$filename = basename($file);
					$size = filesize($file);
					$modified = date('Y-m-d H:i:s', filemtime($file));
					echo "<li><strong>{$filename}</strong> - {$size} bytes - Modifié: {$modified}</li>";
				}
				echo "</ul>";
				echo "</div>";
			}
		}
		?>

		<?php
		// Analyser les logs principaux
		$logFiles = [
			'dev.log' => 'Log de développement',
			'prod.log' => 'Log de production',
			'error.log' => 'Log d\'erreurs',
			'security.log' => 'Log de sécurité'
		];

		foreach ($logFiles as $filename => $description) {
			$content = readLogFile($filename);

			if (is_string($content) && strpos($content, 'Fichier non trouvé') === 0) {
				echo "<div class='log-section warning'>";
				echo "<h3>⚠️ {$description}</h3>";
				echo "<p>{$content}</p>";
				echo "</div>";
				continue;
			}

			$recentErrors = findRecentErrors($content, 10); // 10 dernières minutes

			echo "<div class='log-section " . (empty($recentErrors) ? 'success' : 'error') . "'>";
			echo "<h3>" . (empty($recentErrors) ? "✅" : "❌") . " {$description} ({$filename})</h3>";

			if (empty($recentErrors)) {
				echo "<p>Aucune erreur récente trouvée dans les 10 dernières minutes.</p>";
			} else {
				echo "<p><strong>" . count($recentErrors) . " erreur(s) récente(s) trouvée(s):</strong></p>";
				echo "<pre>";
				foreach ($recentErrors as $error) {
					$class = 'error-line';
					if (stripos($error, 'warning') !== false) $class = 'warning-line';
					if (stripos($error, 'info') !== false) $class = 'info-line';
					echo "<div class='{$class}'>" . htmlspecialchars($error) . "</div>";
				}
				echo "</pre>";
			}

			// Afficher les dernières lignes du log
			$lines = explode("\n", $content);
			$recentLines = array_slice($lines, -20); // 20 dernières lignes

			echo "<details>";
			echo "<summary>📄 Voir les 20 dernières lignes</summary>";
			echo "<pre>";
			foreach ($recentLines as $line) {
				if (empty(trim($line))) continue;
				$class = '';
				if (stripos($line, 'error') !== false) $class = 'error-line';
				elseif (stripos($line, 'warning') !== false) $class = 'warning-line';
				elseif (stripos($line, 'info') !== false) $class = 'info-line';
				echo "<div class='{$class}'>" . htmlspecialchars($line) . "</div>";
			}
			echo "</pre>";
			echo "</details>";

			echo "</div>";
		}
		?>

		<?php
		// Vérifier les logs PHP
		$phpErrorLog = ini_get('error_log');
		if ($phpErrorLog && file_exists($phpErrorLog)) {
			$phpContent = readLogFile($phpErrorLog);
			$phpErrors = findRecentErrors($phpContent, 10);

			echo "<div class='log-section " . (empty($phpErrors) ? 'success' : 'error') . "'>";
			echo "<h3>" . (empty($phpErrors) ? "✅" : "❌") . " Log d'erreurs PHP</h3>";
			echo "<p>Fichier: {$phpErrorLog}</p>";

			if (!empty($phpErrors)) {
				echo "<p><strong>" . count($phpErrors) . " erreur(s) PHP récente(s):</strong></p>";
				echo "<pre>";
				foreach ($phpErrors as $error) {
					echo "<div class='error-line'>" . htmlspecialchars($error) . "</div>";
				}
				echo "</pre>";
			}
			echo "</div>";
		}
		?>

		<div class="log-section info">
			<h3>🔧 Recommandations</h3>
			<ul>
				<li><strong>Si des erreurs sont trouvées :</strong> Vérifiez les détails ci-dessus</li>
				<li><strong>Si aucun log n'est trouvé :</strong> Vérifiez la configuration Symfony</li>
				<li><strong>Pour plus de détails :</strong> Consultez les logs du serveur web (Apache/Nginx)</li>
				<li><strong>Debug en temps réel :</strong> Utilisez <code>tail -f var/log/dev.log</code></li>
			</ul>
		</div>

		<div class="log-section info">
			<h3>📊 Statistiques</h3>
			<?php
			$totalErrors = 0;
			$totalWarnings = 0;

			foreach ($logFiles as $filename => $description) {
				$content = readLogFile($filename);
				if (is_string($content) && strpos($content, 'Fichier non trouvé') === 0) continue;

				$lines = explode("\n", $content);
				foreach ($lines as $line) {
					if (stripos($line, 'error') !== false) $totalErrors++;
					if (stripos($line, 'warning') !== false) $totalWarnings++;
				}
			}
			?>
			<p><strong>Total d'erreurs dans tous les logs :</strong> <?= $totalErrors ?></p>
			<p><strong>Total d'avertissements dans tous les logs :</strong> <?= $totalWarnings ?></p>
		</div>
	</div>
</body>

</html>