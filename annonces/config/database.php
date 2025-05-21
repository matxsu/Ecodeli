<?php
// Configuration de la base de données
$host = 'localhost';
$dbname = 'annonces_db';
$username = 'root';
$password = '';

// En mode développement, on simule la connexion
$pdo = null;

// Décommenter ce code quand la base de données sera prête
/*
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // En mode développement, on peut afficher l'erreur
    // En production, il faudrait logger l'erreur et afficher un message générique
    die("Erreur de connexion : " . $e->getMessage());
}
*/ 