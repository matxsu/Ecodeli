<?php
// Script pour voir les logs de debug en temps réel
echo "<h2>Derniers logs de debug</h2>";
echo "<p><em>Actualisez cette page après avoir testé une modification d'annonce</em></p>";

// Lire les logs PHP
$logFiles = [
	'../var/log/dev.log',
	'/var/log/apache2/error.log',
	'/var/log/nginx/error.log',
	ini_get('error_log')
];

foreach ($logFiles as $logFile) {
	if ($logFile && file_exists($logFile)) {
		echo "<h3>Fichier: $logFile</h3>";
		$lines = file($logFile);
		$debugLines = [];

		// Chercher les dernières lignes avec DEBUG
		foreach (array_reverse($lines) as $line) {
			if (strpos($line, 'DEBUG') !== false || strpos($line, '🔥') !== false || strpos($line, '🚀') !== false) {
				$debugLines[] = $line;
				if (count($debugLines) >= 20) break; // Limiter à 20 lignes
			}
		}

		if (!empty($debugLines)) {
			echo "<pre style='background: #f0f0f0; padding: 10px; border-radius: 5px;'>";
			foreach (array_reverse($debugLines) as $line) {
				echo htmlspecialchars($line);
			}
			echo "</pre>";
		} else {
			echo "<p>Aucun log de debug trouvé dans ce fichier.</p>";
		}
		break; // Prendre seulement le premier fichier trouvé
	}
}

// Si aucun fichier de log trouvé, afficher les erreurs PHP directement
if (empty($debugLines)) {
	echo "<h3>Logs d'erreur PHP (error_log)</h3>";
	echo "<p>Fichier de log configuré : " . (ini_get('error_log') ?: 'non configuré') . "</p>";
}
?>

<script>
	// Auto-refresh toutes les 5 secondes
	setTimeout(() => {
		location.reload();
	}, 5000);
</script>