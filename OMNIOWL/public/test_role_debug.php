<?php
// Test simple pour diagnostiquer le problème de rôles

echo "=== Test de diagnostic des rôles ===\n";

// 1. Test de vérification des logs
echo "1. Vérification des logs PHP\n";
echo "Fichier de logs d'erreur actuel: " . ini_get('error_log') . "\n";
echo "Log des erreurs activé: " . (ini_get('log_errors') ? 'OUI' : 'NON') . "\n";

// 2. Test d'écriture de log
echo "\n2. Test d'écriture de log\n";
error_log("TEST - Script de diagnostic démarré à " . date('Y-m-d H:i:s'));
echo "Log de test écrit\n";

// 3. Instructions pour le test
echo "\n3. Instructions de test:\n";
echo "- Ouvrez la console du navigateur (F12)\n";
echo "- Accédez au dashboard admin\n";
echo "- Cliquez sur un bouton d'ajout de rôle\n";
echo "- Regardez les logs dans la console\n";
echo "- Vérifiez les logs PHP dans: " . ini_get('error_log') . "\n";

// 4. Test de la structure des données attendues
echo "\n4. Structure de données attendues:\n";
echo "JavaScript doit envoyer: {action: 'activate' ou 'deactivate'}\n";
echo "API doit recevoir: {create_ROLE: true} ou {delete_ROLE: true}\n";

echo "\n=== Fin du diagnostic ===\n";
