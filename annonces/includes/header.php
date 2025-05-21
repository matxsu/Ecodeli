<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoDeli</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/annonces/assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="/annonces/" class="logo" style="display:flex;align-items:center;gap:10px;">
                <img src="/annonces/assets/img/EcoDeli.png" alt="EcoDeli Logo" style="height:40px;width:auto;">
                <span>EcoDeli</span>
            </a>
            
            <nav>
                <ul class="nav-menu">
                    <li><a href="/annonces/" class="nav-link">Accueil</a></li>
                    <li><a href="/annonces/recherche.php" class="nav-link">Rechercher</a></li>
                    <li><a href="/annonces/deposer.php" class="nav-link">Déposer une livraison</a></li>
                    <?php if (isAuthenticated()): ?>
                        <li><a href="/annonces/mes-livraisons.php" class="nav-link">Mes livraisons</a></li>
                        <li><a href="/annonces/messages.php" class="nav-link">Messages</a></li>
                        <li><a href="/annonces/profil.php" class="nav-link">Mon profil</a></li>
                        <li><a href="/annonces/logout.php" class="nav-link">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="/annonces/login.php" class="nav-link">Connexion</a></li>
                        <li><a href="/annonces/register.php" class="btn btn-primary">S'inscrire</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
</body>
</html> 