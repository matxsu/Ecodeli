# Guide de Refactorisation : Forward() → HTTP

## 🎯 Objectif

Transformer l'architecture du projet pour que **tous** les contrôleurs front-end communiquent avec l'API via de vraies requêtes HTTP au lieu d'appels internes `forward()`.

## 📋 État Actuel

### ✅ Déjà correct

- `HomeController` : Utilise `HttpClientInterface` pour l'authentification

### ❌ À refactoriser

- `DashboardController` : 54+ appels `forward()`
- `AnnoncesController` : 12+ appels `forward()`
- `DebugController` : 7+ appels `forward()`

## 🛠️ Infrastructure Créée

### 1. Service API Client

**Fichier** : `src/Service/ApiClientService.php`

Le service centralise toutes les communications HTTP avec l'API :

```php
// Utilisation simple
$userData = $this->apiClient->getUser($userId);
$allUsers = $this->apiClient->getAllUsers();
$result = $this->apiClient->updateUser($userId, $data);
```

### 2. Contrôleur de Démonstration

**Fichier** : `src/Controller/DashboardHttpController.php`

Version refactorisée partielle du `DashboardController` pour montrer la différence.

### 3. Scripts de Test

- `test_api_auth.php` : Test complet de l'API d'authentification
- `test_refactor_comparison.php` : Comparaison des performances

## 🧪 Tests à Effectuer

### 1. Test de Base

```bash
cd Projet-Annuel-ESGI2/
php test_api_auth.php
```

**Ce test vérifie** :

- Connectivité de l'API
- Fonctionnement de l'authentification
- Structure des réponses JSON
- Temps de réponse

### 2. Test de Performance

```bash
php test_refactor_comparison.php
```

**Ce test mesure** :

- Temps de réponse des endpoints principaux
- Validation des structures JSON
- Disponibilité des services

### 3. Test des Nouveaux Endpoints

```bash
# Test de connectivité via le contrôleur refactorisé
curl "http://192.168.1.212:727/dashboard-http/connectivity-test"

# Test de performance (après connexion)
curl "http://192.168.1.212:727/dashboard-http/test-performance?iterations=5"
```

## 📊 Comparaison AVANT/APRÈS

### Architecture AVANT

```
Front-end → Controller → forward() → API Controller → Doctrine → BDD
                ↑___________________|
                  Appel interne
```

### Architecture APRÈS

```
Front-end → Controller → HTTP Request → API Controller → Doctrine → BDD
                          ↑_____________|
                         Vraie requête réseau
```

### Exemple Concret

**AVANT (DashboardController)** :

```php
$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
$userData = json_decode($userResponse->getContent(), true);
```

**APRÈS (DashboardHttpController)** :

```php
$userData = $this->apiClient->getUser($userId);
```

## 🔧 Migration Pas à Pas

### Étape 1 : Valider l'Infrastructure

1. Tester l'API avec `test_api_auth.php`
2. Vérifier la connectivité avec `test_refactor_comparison.php`
3. Confirmer que le service `ApiClientService` fonctionne

### Étape 2 : Migrer un Contrôleur

1. Identifier tous les `forward()` dans le contrôleur
2. Remplacer par des appels via `ApiClientService`
3. Tester chaque méthode une par une
4. Comparer les performances avant/après

### Étape 3 : Tests de Régression

1. Vérifier que toutes les fonctionnalités marchent
2. Mesurer les temps de réponse
3. Valider les logs d'erreur

## 📈 Bénéfices Attendus

### 🏗️ Architecture

- **Cohérence** : Même approche HTTP partout
- **Testabilité** : Communication réseau réelle
- **Monitoring** : Logs HTTP détaillés
- **Découplage** : Séparation Front/API claire

### ⚡ Performance

- **Mesures précises** : Temps de réponse en ms
- **Optimisation** : Identification des lenteurs
- **Cache** : Possibilité de mise en cache
- **Parallélisation** : Requêtes simultanées

### 🛠️ Développement

- **Debug** : Logs réseau complets
- **Tests E2E** : Tests bout en bout réalistes
- **Documentation** : APIs testables
- **Maintenance** : Code plus clair

## 🚨 Points d'Attention

### Performance

- Les requêtes HTTP sont plus lentes que `forward()`
- Prévoir optimisations (cache, parallélisation)
- Mesurer l'impact avant déploiement

### Gestion d'Erreurs

- Gérer les timeouts réseau
- Prévoir fallback en cas d'erreur API
- Logs détaillés pour debugging

### Sessions

- Transmettre correctement les sessions
- Gérer l'authentification via HTTP
- Sécuriser les communications

## 📝 Prochaines Étapes

### Phase 1 (Actuelle) ✅

- [x] Infrastructure `ApiClientService`
- [x] Contrôleur de démonstration
- [x] Scripts de test
- [x] Documentation

### Phase 2 (À faire)

- [ ] Migration complète `DashboardController`
- [ ] Tests de performance comparatifs
- [ ] Optimisations si nécessaire

### Phase 3 (Futur)

- [ ] Migration `AnnoncesController`
- [ ] Migration autres contrôleurs
- [ ] Monitoring production

## 🔍 Debugging

### Logs Utiles

```bash
# Logs du service API
tail -f var/log/dev.log | grep "API"

# Logs des temps de réponse
tail -f var/log/dev.log | grep "response time"
```

### Tests Manuels

```bash
# Test direct de l'API
curl -X POST "http://192.168.1.212:727/api/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password"}'

# Test du service via contrôleur
curl "http://192.168.1.212:727/dashboard-http/connectivity-test"
```

## 💡 Conseils

1. **Toujours tester** l'API directement avant de migrer
2. **Mesurer les performances** avant/après
3. **Migrer progressivement** contrôleur par contrôleur
4. **Documenter les changements** dans le CHANGELOG
5. **Prévoir des rollbacks** si problèmes

## 📞 Support

En cas de problèmes :

1. Vérifier la connectivité avec `test_api_auth.php`
2. Consulter les logs Symfony
3. Tester les endpoints API directement
4. Vérifier la configuration du service

---

_Cette refactorisation améliore l'architecture du projet en séparant clairement les couches et en permettant une meilleure testabilité et un monitoring des performances._
