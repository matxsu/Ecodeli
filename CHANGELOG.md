# Changelog - Projet EcoDeli

Toutes les modifications notables de ce projet seront documentées dans ce fichier.

## [2025-01-XX] - 🔄 Refactorisation Architecture API : De Forward() vers HTTP

### 🎯 Objectif de la Refactorisation

**Problème identifié** : L'architecture actuelle utilise une approche mixte pour les communications entre contrôleurs et API :

- ✅ `HomeController` utilise correctement des requêtes HTTP (`HttpClientInterface`)
- ❌ `DashboardController`, `AnnoncesController` et autres utilisent `$this->forward()` (appels internes)

**Architecture cible** : `Front → Contrôleurs → API (HTTP) → Doctrine ORM → BDD`

### 🛠️ Implémentations Réalisées

#### 1. 📦 Nouveau Service API Client

**Fichier** : `src/Service/ApiClientService.php`

```php
class ApiClientService
{
    private HttpClientInterface $httpClient;
    private string $baseUrl = 'http://192.168.1.212:727';

    // Méthodes génériques
    public function get(string $endpoint, array $queryParams = []): array
    public function post(string $endpoint, array $data = []): array
    public function put(string $endpoint, array $data = []): array
    public function delete(string $endpoint): array

    // Méthodes spécialisées
    public function getUser(int $id): array
    public function getAllUsers(): array
    public function updateUser(int $id, array $data): array
    public function getAllAnnonces(array $filters = []): array
    // ... etc
}
```

**Fonctionnalités** :

- Gestion automatique des erreurs HTTP et JSON
- Timeout et retry configurables
- Méthodes utilitaires pour chaque endpoint API
- Test de connectivité intégré

#### 2. 🏗️ Contrôleur Refactorisé (Démonstration)

**Fichier** : `src/Controller/DashboardHttpController.php`

**Comparaison des approches** :

```php
// ❌ AVANT (appel interne)
$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
$userData = json_decode($userResponse->getContent(), true);

// ✅ APRÈS (requête HTTP)
$userData = $this->apiClient->getUser($userId);
```

**Avantages** :

- Communication réseau réelle
- Tests de performance mesurables
- Architecture découplée
- Logs et monitoring des requêtes HTTP

#### 3. 🧪 Scripts de Tests et Validation

**Scripts créés** :

- `test_api_auth.php` : Test complet de l'API d'authentification
- `test_refactor_comparison.php` : Comparaison des performances
- Routes de test intégrées dans `DashboardHttpController`

### 📊 Tests de Performance

#### Endpoints testés

- `/api/auth/login` : Authentification
- `/api/users/{id}` : Récupération utilisateur
- `/api/users` : Liste utilisateurs
- `/api/annonces` : Liste annonces
- `/api/types-prestation` : Types prestation

#### Métriques collectées

- Temps de réponse (ms)
- Taux de succès
- Validation des structures JSON
- Tests de connectivité

### 🔄 Plan de Migration Complet

#### Phase 1 : Infrastructure ✅

- [x] Création du service `ApiClientService`
- [x] Contrôleur de démonstration `DashboardHttpController`
- [x] Scripts de tests et validation

#### Phase 2 : Migration Progressive (À faire)

- [ ] Refactorisation complète `DashboardController`
- [ ] Migration `AnnoncesController`
- [ ] Migration des autres contrôleurs utilisant `forward()`

#### Phase 3 : Optimisation

- [ ] Mise en cache des requêtes API fréquentes
- [ ] Parallélisation des requêtes multiples
- [ ] Monitoring et alerting des performances

### 🧪 Validation et Tests

#### Tests automatisés

- Test de connectivité API
- Validation des structures de réponse
- Tests de performance avec métriques
- Tests d'authentification avec vraies données

#### Commandes de test

```bash
# Test de l'API d'authentification
php test_api_auth.php

# Comparaison des performances
php test_refactor_comparison.php

# Test de connectivité
curl http://192.168.1.212:727/dashboard-http/connectivity-test
```

### 🎯 Bénéfices Attendus

#### 🏗️ Architecture

- **Cohérence** : Même approche HTTP partout
- **Testabilité** : Requêtes réseau réelles testables
- **Découplage** : Séparation claire Front/API
- **Monitoring** : Logs et métriques des communications

#### ⚡ Performance

- **Mesurabilité** : Temps de réponse précis
- **Optimisation** : Identification des goulots d'étranglement
- **Parallélisation** : Requêtes simultanées possibles
- **Cache** : Mise en cache intelligente

#### 🛠️ Développement

- **Debug facilité** : Logs HTTP détaillés
- **Tests E2E** : Tests bout en bout réalistes
- **Documentation** : APIs documentées et testables
- **Maintenance** : Séparation des responsabilités

### 📋 Actions Suivantes

1. **Tester l'infrastructure** avec `test_api_auth.php`
2. **Valider les performances** avec les scripts de test
3. **Migrer progressivement** les contrôleurs restants
4. **Documenter les changements** et les performances
5. **Configurer le monitoring** des requêtes API

---

## [2025-01-07] - 🔧 Correction APIs Création Annonces - Mapping des champs [MISE À JOUR]

### 🐛 Problème résolu (mise à jour complète)

- **Symptôme 1** ✅ : Erreur 400 "Données JSON invalides" → **RÉSOLU** (Phase 1)
- **Symptôme 2** ✅ : Erreur 400 "Champs obligatoires manquants" → **RÉSOLU** (Phase 2)
- **Cause racine finale** : Mapping incorrect des noms de champs entre frontend et API fallback
- **Impact** : Impossibilité de créer de nouvelles annonces via l'interface web

### ✅ Corrections appliquées

#### Phase 1 : Support dual JSON/Form

- **`createLivraison()`** : Ajout du fallback form data si JSON échoue
- **`createPrestataire()`** : Support `application/x-www-form-urlencoded` + JSON
- **`createTrajet()`** : Gestion robuste des deux formats de données

#### Phase 2 : Correction mapping des champs critiques

**Problème identifié** : L'API cherchait des noms de champs transformés mais le frontend envoie les noms originaux

```php
// ❌ INCORRECT (Phase 1 - cherchait les noms transformés)
'lieu_depart_id' => $request->request->get('lieu_depart_id'),
'type_prestation_id' => $request->request->get('type_prestation_id'),

// ✅ CORRECT (Phase 2 - lit les noms frontend et transforme)
'lieu_depart_id' => $request->request->get('lieu_depart'),        // transformation!
'type_prestation_id' => $request->request->get('type_prestation'), // transformation!
'auteur_id' => $request->getSession()->get('user_id'),            // depuis session
```

#### Amélioration de la validation

```php
// Ancien comportement (strict JSON)
$data = json_decode($request->getContent(), true);
if (!$data) {
    return $this->json(['error' => 'Données JSON invalides'], 400);
}

// Nouveau comportement (dual support)
$data = json_decode($request->getContent(), true);
if (!$data) {
    // Fallback vers form data
    $data = [
        'titre' => $request->request->get('titre'),
        'description' => $request->request->get('description'),
        // ... autres champs selon le type
    ];
}
```

### 🎯 Amélioration robustesse

- **Messages d'erreur informatifs** : Ajout de `received_data` pour faciliter le débogage
- **Validation renforcée** : Vérification explicite des champs obligatoires
- **Compatibilité maximale** : Support JSON pour les appels API directs et form data pour l'interface web

### 🔄 Cohérence architecturale

- **Alignement avec TypesPrestationApiController** : Même logique de fallback form data
- **Respect API-first** : Le contrôleur web continue de transformer et envoyer en JSON
- **Backward compatibility** : Aucun changement breaking pour les clients existants

## [2025-01-26] - 🔄 Système de Réactivation Intelligente des Rôles

### ✨ **NOUVELLE FONCTIONNALITÉ** : Réactivation Automatique des Rôles Supprimés

Au lieu de créer une nouvelle entité quand on rajoute un rôle à un utilisateur qui l'avait eu puis supprimé, le système **réactive automatiquement** l'ancienne entité.

#### 🧠 Logique Intelligente

**Avant** (problématique) :

1. User a un rôle → ID: 123, ville: "Paris"
2. Admin supprime le rôle → status = "supprimé"
3. Admin rajoute le rôle → **NOUVELLE** entité créée ID: 456, perte des données

**Maintenant** (intelligent) :

1. User a un rôle → ID: 123, ville: "Paris", status: "active"
2. Admin supprime le rôle → status = "supprimé" (données conservées)
3. Admin rajoute le rôle → **RÉACTIVE** entité ID: 123, ville: "Paris", status: "active"

#### 🔧 Implémentation Technique

##### Routes Modifiées

- **`/api/users/{id}/add-particulier`** : Recherche entité supprimée avant création
- **`/api/users/{id}/add-prestataire`** : Système de réactivation automatique
- **`/api/users/{id}/add-livreur`** : Conservation du numéro de permis existant
- **`/api/users/{id}/add-commercant`** : Préservation SIREN et nom société

##### Algorithme de Réactivation

```php
// 1. Rechercher entité supprimée
$entitySupprimee = Repository::createQueryBuilder()
    ->where('compte = :user')
    ->andWhere('status = :status')
    ->setParameter('status', 'supprimé')
    ->getOneOrNullResult();

// 2. Si trouvée : Réactiver
if ($entitySupprimee) {
    $entitySupprimee->setStatus('active');
    // Log réactivation
    return "Rôle réactivé avec succès";
}

// 3. Sinon : Créer nouvelle entité
$newEntity = new Entity();
$newEntity->setStatus('active');
```

### 🎯 Avantages Business

#### 📊 Conservation des Données

- **Historique préservé** : Notes moyennes, numéros permis, SIREN conservés
- **Continuité métier** : Pas de perte d'informations critiques
- **Traçabilité complète** : Logs de réactivation pour audit

#### 🚀 Expérience Utilisateur

- **Transparence admin** : Message "Rôle réactivé" vs "Rôle créé"
- **Pas de ressaisie** : Données précédentes automatiquement restaurées
- **Cohérence système** : Mêmes IDs conservés dans les relations

### 🔒 Sécurité & Logging

#### 📝 Logging Renforcé

```php
// Log réactivation avec contexte complet
$this->apiLogger->logUpdate(
    'PARTICULIER',
    $entite->getId(),
    $user,
    ['status' => 'supprimé', 'action' => 'AVANT_REACTIVATION'],
    ['status' => 'active', 'action' => 'REACTIVATION', 'reactivated_by' => 'ADMIN_DASHBOARD']
);
```

#### 🛡️ Validation Stricte

- **Vérification propriétaire** : Entité liée au bon compte utilisateur
- **Contrôle statut** : Seules entités `status = 'supprimé'` réactivables
- **Gestion erreurs** : Fallback création si réactivation échoue

### 🏗️ Impact Architectural

#### 🔄 Flux de Traitement

1. **Recherche prioritaire** : Entité supprimée d'abord
2. **Réactivation intelligente** : Restauration avec logging
3. **Création fallback** : Si aucune entité trouvée
4. **Validation finale** : Contrôle cohérence après opération

#### 📊 Avantages Performance

- **Réduction CREATE** : Moins de nouvelles entités créées
- **Conservation IDs** : Relations externes préservées
- **Optimisation BDD** : Réutilisation enregistrements existants

### ⚡ Tests & Validation

#### 🧪 Scénarios Testés

1. **Réactivation standard** : Entité supprimée → réactivée avec succès
2. **Création nouvelle** : Aucune entité trouvée → création normale
3. **Erreur réactivation** : Fallback vers création si problème
4. **Validation doublons** : Empêcher double activation

#### 📋 Métriques

- **Taux réactivation vs création** : Suivi pour optimisation
- **Temps réponse** : Performance recherche + réactivation
- **Logs erreurs** : Monitoring des échecs de réactivation

---

## [2025-01-26] - 🎭 Système Complet de Modaux pour Création de Rôles

### ✨ Nouvelles Fonctionnalités Complètes

#### 🏠 Modal Particulier

- **Données requises** : Ville habituelle (obligatoire) et code postal (5 chiffres)
- **Route API** : `/api/users/{id}/add-particulier`

#### 💼 Modal Prestataire

- **Données requises** : Aucune (note moyenne calculée automatiquement)
- **Route API** : `/api/users/{id}/add-prestataire`

#### 🚛 Modal Livreur

- **Données requises** : Numéro de permis de conduire (30 caractères max)
- **Route API** : `/api/users/{id}/add-livreur`
- **Validation** : Format et longueur du numéro de permis

#### 🏪 Modal Commerçant

- **Données requises** : Nom de société + SIREN (9 chiffres exactement)
- **Route API** : `/api/users/{id}/add-commercant`
- **Validation** : Format SIREN strict avec regex

### 🔧 Architecture Technique

#### Frontend (`templates/dashboard/admin.html.twig`)

- **4 modaux spécialisés** : Un par type de rôle avec champs adaptés
- **Système unifié** : Architecture custom cohérente (pas Bootstrap)
- **Validation JavaScript** : Contrôles côté client avant envoi API
- **Gestion événements** : Fermeture avec Escape, clic extérieur
- **UX optimisée** : États de loading, messages d'erreur, boutons adaptatifs

#### Backend (`src/Controller/Api/UserApiController.php`)

- **4 routes spécialisées** : Une API dédiée par type de rôle
- **Validation server-side** : Contrôles spécifiques selon le rôle
- **Gestion entités Doctrine** : Création et relations OneToOne automatiques
- **Logging intégré** : Traçage via ApiLoggerService pour audit
- **Retours structurés** : JSON cohérent avec données créées

### 🎯 Validation & Sécurité

#### Validation Multi-Niveaux

- **Client-side** : Contrôles immédiats (longueur, format, champs requis)
- **Server-side** : Validation stricte avec regex et contraintes métier
- **Database** : Contraintes d'intégrité et relations

#### Sécurité Renforcée

- **Prévention doublons** : Vérification rôle existant avant création
- **Logging complet** : Traçage admin + détails de création
- **Gestion erreurs** : Messages utilisateur + logs techniques

### 🚀 Impact Métier

- **Plus d'erreurs "No changes detected"** : Données saisies explicitement
- **Conformité réglementaire** : SIREN obligatoire pour commerçants
- **Traçabilité** : Audit complet des créations de rôles
- **Expérience admin** : Interface intuitive et informative

---

## [2025-01-15] - Debug Gestion des Rôles Utilisateurs

### 🐛 Debug/Investigation

- **Problème identifié** : Erreur lors de l'ajout de rôles à un utilisateur via l'interface admin
  - Symptôme : Le système indique que l'utilisateur a déjà le rôle alors qu'il ne l'a pas
  - Impact : Impossible d'ajouter des rôles aux utilisateurs depuis l'interface admin

### 🔧 Logs de Débogage Ajoutés

#### Frontend JavaScript (`templates/dashboard/admin.html.twig`)

- **Logs pré-modification** : Récupération et affichage des données utilisateur avant tentative de modification
- **Logs détaillés** : Analyse complète de l'état des rôles (particulier, prestataire, livreur, commercant, admin)
- **Logs post-modification** : Vérification des données utilisateur après modification
- **Debug spécifique** : Vérification du type et de la valeur exacte du rôle concerné

#### Backend API (`src/Controller/Api/UserApiController.php`)

- **Logs d'état initial** : Affichage de l'état des rôles avant toute modification
- **Logs par action** : Logs spécifiques pour création/suppression de chaque type de rôle
- **Logs d'objets** : Affichage des objets entités existants avec ID pour diagnostic
- **Logs d'état final** : Comparaison avant/après modification

#### Backend Dashboard (`src/Controller/DashboardController.php`)

- **Logs de requête** : Paramètres reçus et données complètes de la requête
- **Logs pré-modification** : État utilisateur avant envoi à l'API
- **Logs post-modification** : Vérification de l'état utilisateur après traitement API
- **Logs de réponse** : Réponse complète de l'API UserController

### 🎯 Objectif du Debug

Ces logs permettront d'identifier précisément :

1. L'état réel des rôles utilisateur côté base de données
2. Les données transmises entre frontend/backend
3. Le point exact où se produit l'incohérence
4. La différence entre l'affichage frontend et la réalité backend

### 🐛 **PROBLÈME RÉSOLU**

**Cause identifiée** : Erreur PHP "Undefined array key" dans `DashboardController::toggleUserRole()`

- **Ligne problématique** : Accès direct à `$userBeforeData['particulier']` sans vérifier l'existence de la clé
- **Impact** : Erreur 500 quand l'utilisateur n'a aucun rôle (clés non présentes dans la réponse API)

### ✅ **CORRECTION APPLIQUÉE**

- **Frontend** : Logs JavaScript détaillés pour diagnostic
- **Backend** : Ajout `isset()` avant accès aux clés de rôles dans DashboardController
- **API** : Logs complets de gestion des rôles dans UserApiController
- **Fix** : Vérification `isset($userData['role']) && $userData['role']` avant évaluation

### 📋 Prochaines Étapes

1. ✅ **Tester l'ajout de rôle** - devrait maintenant fonctionner
2. ⏳ **Valider le fonctionnement** avec différents scénarios
3. ⏳ **Nettoyer les logs de débogage** une fois le test validé
4. ⏳ **Documenter la solution** pour éviter les régressions futures

---

## [2025-01-14] - Corrections Modales Annonces

### 🐛 Corrections

- **Annonces/create_simple.html.twig** : Suppression création types prestation (réservé admin)
- **Annonces/edit_simple.html.twig** :
  - Ajout modale création colis pour livraisons
  - Correction paramètres boutons "Nouveau lieu"
  - Suppression création types prestation (réservé admin)
  - Amélioration debug JavaScript avec logs détaillés

### ✨ Améliorations

- **Gestion des colis** : Nouvelle modale pour création colis personnels
- **UX cohérente** : Limitation création types aux administrateurs
- **Debug renforcé** : Logs JavaScript pour traçage des erreurs

---

## [2025-01-13] - Migration Architecture API-First

### 🔧 Corrections Critiques

- **AnnoncesController::list()** : Suppression utilisation directe EntityManager/Repository
- **Migration complète** : Remplacement par appels API via `forward()`
- **Nettoyage dépendances** : Suppression imports Doctrine inutiles

### ✅ Validation

- **Filtrage utilisateur** : API AnnoncesApiController gère déjà `user_id`
- **Architecture cohérente** : Tous contrôleurs web utilisent exclusivement les APIs

---

## [2025-01-12] - Documentation Architecture

### 📚 Documentation

- **Compréhension_v1.md** : Document complet d'analyse du système EcoDeli
- **Architecture technique** : Principe API-first, rôles multi-utilisateurs, logging automatique
- **Priorités développement** : Système acceptation annonces, permissions, mobile/NFC
- **Questions techniques** : Points à clarifier pour la suite du développement

## [Non publié] - 2024-01-XX

### Corrigé

- **Migration API-first** : `AnnoncesController::list()` utilisait encore Doctrine directement

  - Remplacement par appels API via `forward()`
  - Suppression des dépendances Doctrine inutiles (`EntityManagerInterface`, `AnnoncesRepository`)

- **Rafraîchissement des listes déroulantes** : Les nouveaux lieux et types de prestations créés via les modales n'apparaissaient pas dans les listes
  - Correction des sélecteurs CSS pour cibler tous les selects de lieux : `select[name$="lieu_depart"], select[name$="lieu_arrivee"], select[name$="lieu_destination"], select[name="lieu"]`
  - Ajout de la variable globale `currentTargetSelect` manquante dans les versions simplifiées
  - Amélioration de la logique de sélection automatique du nouvel élément créé

### Fichiers modifiés

- `src/Controller/AnnoncesController.php` - Migration API-first complète
- `templates/annonces/create_simple.html.twig` - Correction du rafraîchissement des listes
- `templates/annonces/edit_simple.html.twig` - Correction du rafraîchissement des listes

## [2.0.1] - 2025-01-26 - Désactivation des Rôles Utilisateur par Statut

### 🔄 **FONCTIONNALITÉ COMPLÈTE** : Désactivation de Rôles via Boutons Rouges (Système de Statut)

#### 🎯 Problème Résolu

- **Boutons rouges dysfonctionnels** : Les boutons "- Particulier", "- Prestataire", "- Livreur", "- Commerçant" utilisaient l'ancien `toggleRole()` obsolète
- **Suppression destructive** : La suppression d'entités cassait l'authentification et créait des boucles de redirection
- **Architecture inadaptée** : Le rôle PARTICULIER était conçu comme rôle de base obligatoire

#### ✅ **SOLUTION TECHNIQUE COMPLÈTE**

##### Backend API (`src/Controller/Api/UserApiController.php`)

- **4 routes DELETE spécialisées** :

  - `DELETE /api/users/{id}/remove-particulier`
  - `DELETE /api/users/{id}/remove-prestataire`
  - `DELETE /api/users/{id}/remove-livreur`
  - `DELETE /api/users/{id}/remove-commercant`

- **Vérifications robustes** :

  - Existence utilisateur (HTTP 404 si absent)
  - Présence du rôle (HTTP 400 si inexistant)
  - **Contraintes base** : Vérification livraisons/prestations liées (HTTP 409 si conflit)

- **Système de statut non-destructif** :
  ```php
  // 🔄 NOUVEAU : Changer le statut à "supprimé" au lieu de supprimer l'entité
  $user->getLivreur()->setStatus('supprimé');
  $this->entityManager->flush();
  $this->entityManager->refresh($user);
  ```

##### Frontend JavaScript (`templates/dashboard/admin.html.twig`)

- **4 fonctions spécialisées** : `removeParticulierRole()`, `removePrestataireRole()`, `removeLivreurRole()`, `removeCommercantRole()`
- **Confirmations adaptées** : "Désactiver le rôle" au lieu de "Supprimer"
- **Messages cohérents** : "Rôle désactivé avec succès" pour clarifier l'action
- **Rechargement forcé** : `setTimeout(() => window.location.reload(), 100)` pour éviter les problèmes d'alerte

#### 🛡️ **Sécurité & Validation**

- **Contraintes critiques** :
  - LIVREUR avec livraisons → Suppression bloquée
  - PRESTATAIRE avec prestations → Suppression bloquée
- **Audit complet** : Logging automatique via `ApiLoggerService`
- **Messages explicites** : Indication du nombre d'éléments bloquants

#### 🎭 **Interface Utilisateur**

- **Confirmation contextualisée** : "Supprimer le rôle Livreur de Ahmed EL ATTAR ?"
- **Messages de succès** : Alerte avec émoji + rechargement automatique
- **Gestion d'erreurs** : Messages clairs pour contraintes vs erreurs système

### 🏗️ **Architecture Maintenue**

- **API-first** : Interface web utilise exclusivement les APIs
- **OneToOne cascade** : Doctrine gère les relations automatiquement
- **Audit trail** : Traçage complet pour conformité administrative

#### **Problématique Résolue**

- Les boutons rouges "- Particulier", "- Prestataire", "- Livreur", "- Commerçant" utilisaient l'ancienne fonction `toggleRole()` qui passait par un endpoint obsolète
- L'ancienne méthode était complexe et utilisait encore l'API générique au lieu d'endpoints spécialisés
- Besoin d'une suppression directe et intuitive des rôles avec confirmation utilisateur

#### **Solution Technique Implémentée**

##### **🔧 Nouveaux Endpoints API (UserApiController.php)**

**4 nouvelles routes DELETE spécialisées :**

1. **`DELETE /api/users/{id}/remove-particulier`**

   - Supprime l'entité PARTICULIER et met à null la relation
   - Logging automatique avec ApiLoggerService
   - Validation : vérification que l'utilisateur possède bien le rôle

2. **`DELETE /api/users/{id}/remove-prestataire`**

   - Supprime l'entité PRESTATAIRE
   - Aucune donnée additionnelle requise (seule note_moyenne nullable)

3. **`DELETE /api/users/{id}/remove-livreur`**

   - Supprime l'entité LIVREUR avec numero_permis
   - Logging des données permis avant suppression

4. **`DELETE /api/users/{id}/remove-commercant`**
   - Supprime l'entité COMMERCANT avec nom_societe et SIREN
   - Logging complet des informations entreprise

**Fonctionnalités communes à tous les endpoints :**

- Validation existence utilisateur et rôle
- Suppression physique via `entityManager->remove()`
- Mise à null de la relation sur l'entité COMPTE
- Logging automatique avec données supprimées pour audit
- Gestion d'erreurs avec stack trace détaillée
- Réponse JSON standardisée avec status/message/data

##### **🖱️ Interface Utilisateur Modernisée**

**Nouveaux boutons de suppression :**

```html
<!-- Avant -->
<button onclick="toggleRole(userId, 'particulier', 'deactivate')">- Particulier</button>

<!-- Après -->
<button onclick="removeParticulierRole(userId, prenom, nom)">- Particulier</button>
```

**4 nouvelles fonctions JavaScript spécialisées :**

- `removeParticulierRole(userId, prenom, nom)`
- `removePrestataireRole(userId, prenom, nom)`
- `removeLivreurRole(userId, prenom, nom)`
- `removeCommercantRole(userId, prenom, nom)`

**Fonctionnalités des nouvelles fonctions :**

- **Confirmation personnalisée** : "Êtes-vous sûr de vouloir supprimer le rôle X de Prénom Nom ?"
- **Appel direct API** : `fetch()` vers les nouveaux endpoints DELETE
- **Feedback utilisateur** : Messages de succès/erreur explicites
- **Rechargement automatique** : `window.location.reload()` après succès
- **Logging console** : Debug complet pour développement
- **Gestion d'erreurs** : Try/catch avec messages utilisateur clairs

#### **🔄 Architecture et Flux de Données**

**Flux de suppression simplifié :**

1. **Clic utilisateur** → Confirmation personnalisée
2. **Frontend** → `DELETE /api/users/{id}/remove-{role}` (direct)
3. **API** → Validation, suppression DB, logging
4. **Response** → Message succès + rechargement page

**Comparaison Avant/Après :**

```
AVANT : Frontend → toggleRole() → DashboardController → UserApiController (générique)
APRÈS : Frontend → removeXxxRole() → UserApiController (spécialisé) ✅
```

#### **📊 Impact Technique et Business**

**✅ Avantages Techniques :**

- **Performance améliorée** : Suppression directe sans passage par proxy
- **Code plus maintenable** : Endpoints spécialisés vs logique générique
- **Debugging facilité** : Logs spécifiques par type de rôle
- **Sécurité renforcée** : Validation stricte par endpoint

**✅ Avantages UX :**

- **Feedback immédiat** : Confirmation avec nom utilisateur
- **Messages explicites** : "Rôle Particulier supprimé avec succès"
- **Interface cohérente** : Même pattern que la création de rôles
- **Fiabilité** : Suppression garantie avec gestion d'erreurs

**✅ Avantages Business :**

- **Audit complet** : Toutes les suppressions loggées automatiquement
- **Intégrité données** : Validation avant suppression
- **Conformité** : Traçabilité RGPD des suppressions d'informations

#### **🔒 Sécurité et Validation**

**Contrôles de sécurité :**

- Authentification admin obligatoire (via session)
- Validation existence utilisateur ET rôle avant suppression
- Protection contre suppression de rôles inexistants
- Logging automatique pour audit trail

**Gestion d'erreurs robuste :**

```javascript
try {
  const response = await fetch(`/api/users/${userId}/remove-particulier`, { method: "DELETE" });
  if (!response.ok) throw new Error(`HTTP ${response.status}`);
  // Succès
} catch (error) {
  console.error("[REMOVE] Erreur:", error);
  alert("Erreur lors de la suppression : " + error.message);
}
```

#### **📝 Documentation Technique**

**Endpoints API documentés :**

- Méthodes : DELETE
- Paramètres : {id} utilisateur en URL
- Headers : X-Requested-With: XMLHttpRequest
- Responses : JSON avec status, message, data
- Codes erreur : 404 (User not found), 400 (Role not found), 500 (Server error)

**Architecture maintenue :**

- Respect du pattern API-first d'EcoDeli
- Doctrine ORM exclusivement dans les contrôleurs API
- Logging centralisé via ApiLoggerService
- Sérialisation avec groupes Symfony

#### **🎯 Résultat Final**

**Transformation complète de l'expérience de suppression :**

- **Avant** : Boutons rouges non-fonctionnels avec erreurs "No changes detected"
- **Après** : Suppression directe, fiable et tracée avec feedback utilisateur optimal

**Interface admin EcoDeli maintenant complète :**

- ✅ **Création de rôles** : Via modaux spécialisés avec validation
- ✅ **Suppression de rôles** : Via boutons rouges avec confirmation
- ✅ **Logging complet** : Toutes les actions admin tracées
- ✅ **UX optimale** : Messages clairs et rechargement automatique

Cette implémentation finalise le système de gestion des rôles utilisateur d'EcoDeli, offrant aux administrateurs un contrôle total et sécurisé sur les profils utilisateur de la plateforme de crowdshipping.

## [2.0.0] - 2025-01-XX - Système de Gestion des Rôles Utilisateur

### 🎯 Fonctionnalité Majeure : Création de Rôles via Interface Admin
