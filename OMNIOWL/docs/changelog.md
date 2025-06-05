# Changelog

## [2024-12-19] - Système de Dashboards Dynamiques Basé sur l'API

### 🎯 Nouvelle fonctionnalité majeure

- **Système de dashboards conditionnel** : Affichage des dashboards selon les entités BDD de l'utilisateur
- **API Users enrichie** : Retour des informations `available_dashboards` et `available_types`
- **Sélection intelligente** : La page de sélection n'affiche que les dashboards autorisés

### 🔧 Modifications techniques

#### UserApiController.php

- **GET /api/users/{id}** enrichi avec :
  - `available_dashboards` : Objet avec true/false pour chaque type
  - `available_types` : Array des types actifs
  - Vérification des entités PARTICULIER, LIVREUR, PRESTATAIRE, COMMERCANT, ADMIN
  - Fallback vers "particulier" si aucune entité trouvée

#### templates/dashboard/redirect.html.twig

- **Appel API automatique** pour récupérer les permissions dashboard
- **Fallback robuste** en cas d'erreur API
- **SessionStorage enrichi** avec données complètes

#### public/assets/pages/dashboard_selection.html

- **Affichage conditionnel** des cartes dashboard selon `available_dashboards`
- **Gestion d'erreur** si aucun dashboard disponible
- **Logs de debug** pour traçabilité
- **Compatibilité** avec ancien format pour transition douce

#### public/assets/js/debug-console.js

- **testUserAPI(userId)** : Test API utilisateur avec affichage des dashboards
- **testDashboardFlow()** : Test complet du flux login → API → dashboard
- **Nouvelles fonctions** pour diagnostique des permissions

### 🗄️ Script de configuration BDD

- **test_user_entities.sql** : Script pour configurer les entités utilisateur
- **Vérification des types** disponibles par utilisateur
- **Insertion automatique** d'entités pour tests

### ✅ Workflow complet

1. **Login utilisateur** → API auth/login
2. **Redirection** → Appel GET /api/users/{id}
3. **Récupération permissions** → Stockage sessionStorage
4. **Sélection dashboard** → Affichage conditionnel
5. **Accès dashboard** → Selon permissions BDD

### 🔧 Utilisation

```bash
# Tester l'API utilisateur
testUserAPI(1)  # Console debug

# Tester le flux complet
testDashboardFlow()  # Console debug

# Configurer les entités BDD
mysql OMNIOWL < test_user_entities.sql
```

## [2024-12-19] - Système d'Administration et Logging API

### 🚀 Nouvelle fonctionnalité majeure : Système Admin

- **Contrôleur AdminController** complet pour la gestion des utilisateurs
- **Interface admin moderne** avec dashboard et navigation sidebar
- **CRUD complet** via API pour les utilisateurs (Create, Read, Update, Delete)
- **Template responsive** optimisé pour la gestion administrative

### 🔧 Système de Logging API Avancé

#### Entité LOGS enrichie

- **Nouveaux champs** pour traçabilité complète :
  - `action_type` : CREATE, UPDATE, DELETE
  - `entity_type` : Type d'entité modifiée (USERS, ANNONCES, etc.)
  - `entity_id` : ID de l'entité concernée
  - `old_data` / `new_data` : JSON des données avant/après modification
  - `ip_address` / `user_agent` : Informations de la requête

#### Service ApiLoggerService

- **Logging automatique** des opérations CUD via API
- **Masquage des données sensibles** (mots de passe, tokens)
- **Méthodes spécialisées** : `logCreate()`, `logUpdate()`, `logDelete()`
- **Récupération des logs** avec filtres par entité

### 🎯 Interface d'Administration

#### AdminController (/admin)

- **Dashboard principal** avec navigation intuitive
- **Gestion utilisateurs** : Liste, création, modification, suppression
- **API endpoints** dédiés pour opérations admin
- **Validation complète** des données et gestion d'erreurs
- **Support multi-types** : Création automatique des entités liées

#### Templates Admin

- **Design moderne** avec sidebar et cartes interactives
- **Tableau responsive** avec recherche en temps réel
- **Modals** pour création/édition d'utilisateurs
- **Alerts et feedback** utilisateur
- **Interface mobile-friendly**

### 🔧 Fonctionnalités techniques

#### Gestion des Types Utilisateur

- **Détection automatique** des entités liées (PARTICULIER, LIVREUR, etc.)
- **Création conditionnelle** selon les types sélectionnés
- **Affichage badges** avec codes couleurs
- **Structure modulaire** pour extensions futures

#### API Admin (/admin/api)

- `GET /admin/api/users` : Liste complète des utilisateurs
- `GET /admin/api/users/{id}` : Détails utilisateur avec entités
- `POST /admin/api/users` : Création utilisateur + types
- `PUT /admin/api/users/{id}` : Modification utilisateur
- `DELETE /admin/api/users/{id}` : Suppression utilisateur

### 🗄️ Améliorations Base de Données

- **Migration automatique** des nouveaux champs LOGS
- **Contraintes et index** optimisés pour performances
- **Relations préservées** lors des opérations CRUD

### ✅ Workflow Admin Complet

1. **Accès** → `/admin` (dashboard principal)
2. **Navigation** → Interface sidebar moderne
3. **Gestion utilisateurs** → Tableau interactif avec recherche
4. **Opérations CRUD** → Modals avec validation
5. **Logging automatique** → Traçabilité complète via ApiLoggerService

### 🔧 Instructions d'utilisation

```bash
# Accéder à l'interface admin
http://192.168.1.212:727/admin

# Tester les API admin
http://192.168.1.212:727/admin/api/users

# Debug console disponible (Ctrl+Shift+D)
testUserAPI(1)  # Voir permissions utilisateur
```

## [Unreleased]

### Added

- **Debug Console System**: Advanced debugging and testing tool
  - Interactive JavaScript console for API testing and debugging
  - Built-in commands: `testAPI()`, `testLogin()`, `testUsers()`, `testAnnonces()`
  - Session management tools: `showSession()`, `clearSession()`
  - Real-time error reporting with color-coded messages
  - Keyboard shortcuts (Ctrl+Shift+D) and floating UI
  - Comprehensive documentation and quick start guide

### Fixed

- **Authentication API Issues**: Resolved 401 Unauthorized errors
  - Fixed `AuthApiController` password verification logic
  - Improved error handling for missing database relationships
  - Added robust fallback for user type detection when relations are missing
  - Fixed multi-type user support (particulier + livreur combinations)
  - Cleaned up temporary debug code after successful resolution
- **Enhanced Navigation System**: Improved login page structure and navigation
  - Separated login functionality to dedicated page (`/connexion`)
  - Updated header navigation to link to dedicated login page
  - Improved error handling with proper redirections to login page
  - Enhanced user experience with clean URL structure
- **Multi-Dashboard System**: Complete multi-dashboard system with type-specific interfaces
  - Support for multiple user types per account (particulier + livreur + prestataire, etc.)
  - Dashboard selection page (`/assets/pages/dashboard_selection.html`) with dynamic type detection
  - Individual themed dashboard pages for each user type:
    - Particulier dashboard (blue theme) - `/assets/pages/login_particulier_success.html`
    - Livreur dashboard (green theme) - `/assets/pages/login_livreur_success.html`
    - Prestataire dashboard (orange theme) - `/assets/pages/login_prestataire_success.html`
    - Commerçant dashboard (purple theme) - `/assets/pages/login_commercant_success.html`
    - Admin dashboard (dark theme) - `/assets/pages/login_admin_success.html`
  - JavaScript-powered dashboard selection with sessionStorage integration
- **Authentication System**: Complete authentication system with API and frontend integration
  - `AuthApiController.php` - Enhanced API controller returning all available user types
  - Login endpoint `/api/auth/login` supporting email/password authentication
  - Multi-type user detection (users can have multiple roles simultaneously)
  - Session management for storing user data after successful login
- **Dedicated Login Page**: Dedicated login page with modern design
  - Route `/connexion` for clean URL structure
  - Professional responsive design with gradient background
  - Flash message system for error/success notifications
  - Client-side and server-side validation
  - Integration with header navigation button
- **Login Processing**: Enhanced login workflow in `HomeController`
  - API communication for authentication
  - Session storage of user information with multiple types support
  - Dashboard redirection system with intermediate loading page
  - Error handling with user feedback
- **Dashboard Redirect System**: Seamless data transfer between server and client
  - `dashboard_redirect` route for secure data transfer
  - Twig template for sessionStorage population
  - Smooth user experience with loading animation
- Updated API documentation with authentication endpoints
- **Documentation Complète**: Documentation technique détaillée du système
  - `authentication_system.md` - Guide du système d'authentification
  - `multi_dashboard_system.md` - Documentation du système de dashboards multiples
  - `testing_guide.md` - Guide de test avec comptes et scénarios de validation
- Initial setup of the REST API development plan
- Analysis of existing entity structure and controllers
- Planning API endpoints based on user types (Particulier, Prestataire, Livreur, Commercant, Admin)
- Created REST API controllers:
  - `UserApiController.php` for user management
  - `AnnoncesApiController.php` for announcements management
  - `LivraisonsApiController.php` for deliveries management
  - `ApiDocController.php` as API entry point with documentation
- Added serialization groups to entities:
  - `COMPTE.php` - Added user:read and user:write groups
  - `ANNONCES.php` - Added annonce:read and annonce:write groups
  - `ANNONCESLIVRAISONS.php` - Added annonce:read and annonce:write groups
  - `LIVRAISONS.php` - Added livraison:read and livraison:write groups
- Created API documentation in `docs/api_documentation.md`

### Fixed

- Implemented proper data handling in `UserApiController.php`:
  - Added validation and field processing in user creation endpoint
  - Added validation and selective field updates in user update endpoint
- Implemented detailed data handling in `AnnoncesApiController.php`:
  - Implemented full announcement creation flow with validation
  - Added proper relationship handling between entities
  - Added error handling with appropriate HTTP status codes
- Implemented data handling in `LivraisonsApiController.php`:
  - Added validation and complete entity creation in create method
  - Updated fields handling in updateStatus method to match the entity structure
  - Added proper error handling with appropriate HTTP status codes
