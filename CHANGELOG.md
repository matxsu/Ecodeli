# Changelog - Projet EcoDeli

Toutes les modifications notables de ce projet seront documentées dans ce fichier.

## [2025-01-26] - 🏠 Modal Création Rôle Particulier

### ✨ Nouvelle Fonctionnalité

- **Modal spécialisé** pour la création du rôle Particulier avec saisie des données obligatoires
- **Interface utilisateur** : Modal Bootstrap avec validation côté client
- **Validation stricte** : Ville habituelle (obligatoire) et code postal (5 chiffres)
- **API dédiée** : Nouvelle route `/api/users/{id}/add-particulier` pour la création sécurisée

### 🔧 Modifications Techniques

#### Frontend (`templates/dashboard/admin.html.twig`)

- **Nouveau modal** : Interface de saisie pour ville habituelle et code postal
- **Fonction `openParticulierModal()`** : Ouverture modal avec pré-remplissage utilisateur
- **Fonction `submitParticulierForm()`** : Validation et envoi des données avec logs détaillés
- **Bouton modifié** : "+ Particulier" ouvre maintenant le modal au lieu d'un appel direct

#### Backend (`src/Controller/Api/UserApiController.php`)

- **Nouvelle route** : `POST /api/users/{id}/add-particulier`
- **Validation complète** : Vérification existence utilisateur, absence rôle, format données
- **Création sécurisée** : Entité PARTICULIER avec relations bidirectionnelles
- **Logging automatique** : Traçage via ApiLoggerService
- **Gestion d'erreurs** : Messages explicites et codes HTTP appropriés

### 🎯 Problème Résolu

**Avant** : Impossible d'ajouter le rôle particulier car les champs `ville_habituelle` et `code_postal` étaient requis mais non renseignés

**Maintenant** : Modal permet la saisie des informations obligatoires avant création du rôle

### 🚀 Utilisation

1. **Admin** clique sur "+ Particulier" pour un utilisateur
2. **Modal s'ouvre** avec champs de saisie pré-validés
3. **Saisie** ville habituelle et code postal (5 chiffres)
4. **Validation** côté client puis envoi API
5. **Création** automatique du rôle avec rechargement de la page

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
