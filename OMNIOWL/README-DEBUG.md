# 🔧 Guide de Débogage - OMNIOWL

## 🚨 Problèmes Actuels Identifiés

### 1. **500 Internal Server Error sur la page de connexion**

**Cause probable** : Configuration manquante

### 2. **404 Not Found sur `/api/health`**

**Cause** : Serveur API non démarré

## 🛠️ Solutions Étape par Étape

### Étape 1 : Créer le fichier .env

Créez un fichier `.env` dans le répertoire racine `Projet-Annuel-ESGI2/OMNIOWL/` avec ce contenu :

```env
APP_ENV=dev
APP_SECRET=0123456789abcdef0123456789abcdef01
DATABASE_URL="sqlite:///%kernel.project_dir%/var/app.db"
```

### Étape 2 : Installer les dépendances

```bash
cd Projet-Annuel-ESGI2/OMNIOWL
composer install
```

### Étape 3 : Démarrer le serveur Symfony

```bash
# Option 1 : Serveur de développement Symfony sur le port 727
symfony server:start --port=727

# Option 2 : Serveur PHP intégré
php -S localhost:727 -t public/

# Option 3 : Si vous n'avez pas symfony CLI
composer require symfony/web-server-bundle --dev
php bin/console server:run localhost:727
```

### Étape 4 : Tests de Fonctionnement

#### 🔗 Test de Connectivité API

- URL : `http://localhost:727/test-connectivity`
- Vérifie la connexion réelle à l'API sur localhost:727
- Teste l'endpoint `/api/health`

#### 🔑 Page de Connexion

- URL : `http://localhost:727/connexion`
- Utilise ApiClientService pour de vraies requêtes HTTP
- Teste l'authentification via `/api/auth/login`

#### 🏠 Dashboard Selection

- URL : `http://localhost:727/dashboard/selection`
- Teste la récupération des données utilisateur via API
- Vérifie les rôles disponibles

#### 🔍 Diagnostics Complets

- URL : `http://localhost:727/api-diagnostics`
- Teste plusieurs endpoints API en parallèle
- Fournit un rapport détaillé de l'état de l'API
- Inclut des conseils de dépannage

## 🎯 Architecture Refactorisée

### Avant

```
HomeController → $this->forward() → UserApiController (appel interne)
```

### Après

```
HomeController → ApiClientService → HTTP Request → API Server (localhost:727)
```

## 📋 Checklist de Vérification

- [ ] Fichier `.env` créé avec APP_SECRET
- [ ] `composer install` exécuté
- [ ] Serveur API démarré sur `localhost:727`
- [ ] HttpClient configuré dans `framework.yaml`
- [ ] `ApiClientService` injecté dans les contrôleurs

## 🆘 Dépannage

### Si erreur 500 persiste :

1. Vérifiez les logs : `var/log/dev.log`
2. Videz le cache : `php bin/console cache:clear`
3. Vérifiez les permissions : `chmod -R 775 var/`

### Si erreur 404 sur l'API :

1. Vérifiez que le serveur API est démarré
2. Testez manuellement : `curl http://localhost:727/api/health`
3. Changez le port dans `ApiClientService.php` si nécessaire

### Si problème d'injection de dépendance :

1. Vérifiez que `http_client` est configuré dans `framework.yaml`
2. Redémarrez le serveur après les changements de config

## 🎉 Prochaines Étapes

Une fois que les tests de base fonctionnent :

1. Continuer la refactorisation des autres méthodes de `DashboardController`
2. Refactoriser `LivraisonController` et `UsersController`
3. Optimiser les appels API pour la performance

## 📞 Support

Si vous avez encore des problèmes, utilisez :

- `/test-connectivity` pour diagnostiquer la connexion API
- Logs dans `var/log/dev.log` pour les détails d'erreur
- Tests manuels avec `curl http://localhost:727/api/health`
