# Documentation des Templates Twig OMNIOWL

## Table des matières

1. [Template de base](#template-de-base)
2. [Templates Dashboard](#templates-dashboard)
3. [Templates Particulier](#templates-particulier)
4. [Templates Admin](#templates-admin)
5. [Templates Home et Auth](#templates-home-et-auth)
6. [Templates Debug](#templates-debug)
7. [Fonctionnalités Twig communes](#fonctionnalités-twig-communes)

---

## Template de base

### `base.html.twig`

- **Utilisé par** : Tous les autres templates (héritage)
- **Fonction** : Template parent principal de l'application
- **Fonctionnalités** :
     - Structure HTML de base (doctype, head, body)
     - Inclusion des CSS et JavaScript globaux
     - Gestion du header avec masquage conditionnel pour utilisateurs connectés
     - Blocks extensibles : `title`, `stylesheets`, `body`, `javascripts`
     - Intégration Bootstrap et autres frameworks CSS
     - Variables Twig : `app.user`, `app.session`

---

## Templates Dashboard

### `dashboard/selection.html.twig`

- **Utilisé par** : `DashboardController::selection()`
- **Fonction** : Page de sélection du type de dashboard
- **Cas d'usage** : Première page après connexion, permet de choisir son rôle
- **Fonctionnalités** :
     - Affichage des rôles disponibles sous forme de cartes
     - Navigation conditionnelle selon les rôles utilisateur
     - Boutons d'accès aux différents dashboards
     - Variables : `available_dashboards`, `user`, `available_types`
     - Logique d'affichage : Boucles sur les rôles disponibles
     - Pas de lien "Retour à l'accueil" (utilisateurs connectés)

### `dashboard/particulier.html.twig`

- **Utilisé par** : `DashboardController::particulier()`
- **Fonction** : Dashboard principal du particulier
- **Cas d'usage** : Interface principale pour les utilisateurs particuliers
- **Fonctionnalités** :
     - Affichage des informations personnelles
     - Statistiques utilisateur (membre depuis X jours)
     - Liens vers création d'annonces et gestion
     - Menu de navigation spécifique particulier
     - Variables : `user`, `particulier`, `member_since`
     - Actions possibles : Créer annonce, gérer profil, voir annonces

### `dashboard/livreur.html.twig`

- **Utilisé par** : `DashboardController::livreur()`
- **Fonction** : Dashboard principal du livreur
- **Cas d'usage** : Interface pour les livreurs consultants les annonces de livraison
- **Fonctionnalités** :
     - Liste des annonces de livraison disponibles
     - Informations livreur (note moyenne, permis)
     - Filtres et recherche dans les annonces
     - Variables : `user`, `livreur`, `annonces`, `total_annonces`
     - Actions : Consulter détails, accepter livraisons

### `dashboard/prestataire.html.twig`

- **Utilisé par** : `DashboardController::prestataire()`
- **Fonction** : Dashboard principal du prestataire
- **Cas d'usage** : Interface pour prestataires cherchant des missions
- **Fonctionnalités** :
     - Liste des annonces de prestation disponibles
     - Informations prestataire (note moyenne)
     - Navigation vers détails des annonces
     - Variables : `user`, `prestataire`, `annonces`, `total_annonces`
     - Actions : Voir détails, accepter prestations

### `dashboard/commercant.html.twig`

- **Utilisé par** : `DashboardController::commercant()`
- **Fonction** : Dashboard principal du commerçant
- **Cas d'usage** : Interface dédiée aux commerçants
- **Fonctionnalités** :
     - Informations société (SIREN, nom)
     - Outils de gestion commerciale
     - Variables : `user`, `commercant`
     - Fonctionnalités étendues selon besoins métier

### `dashboard/admin.html.twig`

- **Utilisé par** : `DashboardController::admin()`
- **Fonction** : Dashboard principal administrateur
- **Cas d'usage** : Interface d'administration générale
- **Fonctionnalités** :
     - Statistiques globales du système
     - Accès aux outils d'administration
     - Compteurs par type d'utilisateur
     - Variables : `user`, `admin`, `stats`, `users`, `types_prestation`
     - Liens : Gestion utilisateurs, types prestation
     - Sécurité : Réservé aux admins uniquement

---

## Templates Particulier

### `dashboard/particulier/nouvelle_annonce.html.twig`

- **Utilisé par** : `DashboardController::nouvelleAnnonce()`
- **Fonction** : Formulaire de création d'annonce
- **Cas d'usage** : Créer une nouvelle annonce (livraison/prestation/trajet)
- **Fonctionnalités** :
     - Formulaire multi-types avec onglets
     - Sélecteurs de lieux et colis existants
     - Modals de création rapide (nouveau lieu/colis)
     - Validation côté client avec JavaScript
     - Variables : `user`, `lieux`, `colis`, `types_prestation`
     - JavaScript intégré : Validation, soumission AJAX, gestion modals
     - Champs conditionnels selon le type d'annonce

### `dashboard/particulier/mes_annonces.html.twig`

- **Utilisé par** : `DashboardController::mesAnnonces()`
- **Fonction** : Liste des annonces du particulier
- **Cas d'usage** : Consulter et gérer ses propres annonces
- **Fonctionnalités** :
     - Liste paginée des annonces
     - Filtres par statut et type
     - Actions : Voir, modifier, supprimer
     - Variables : `user`, `annonces`, `pagination`, `current_page`
     - Badges de statut colorés
     - Liens vers édition et détails

### `dashboard/particulier_gestion.html.twig`

- **Utilisé par** : `DashboardController::gestionParticulier()`
- **Fonction** : Gestion des créations personnelles
- **Cas d'usage** : Gérer ses lieux et colis créés
- **Fonctionnalités** :
     - Onglets lieux/colis
     - Listes avec actions CRUD
     - Modals d'édition intégrés
     - Variables : `user`, `particulier`, `lieux`, `colis`
     - Actions : Créer, modifier, supprimer
     - Vérification des dépendances avant suppression

---

## Templates Admin

### `dashboard/admin_users.html.twig`

- **Utilisé par** : `DashboardController::adminUsers()`
- **Fonction** : Gestion complète des utilisateurs
- **Cas d'usage** : Administration des comptes utilisateurs
- **Fonctionnalités** :
     - Liste de tous les utilisateurs
     - Activation/désactivation des rôles
     - Informations détaillées par utilisateur
     - Variables : `user`, `admin`, `users`
     - Actions admin : Toggle rôles, voir profils
     - Interface de gestion des permissions
     - Contrôles AJAX pour modifications en temps réel

### `dashboard/admin_types.html.twig`

- **Utilisé par** : `DashboardController::adminTypes()`
- **Fonction** : Gestion des types de prestation
- **Cas d'usage** : Administration des types de services
- **Fonctionnalités** :
     - Liste des types existants
     - Création de nouveaux types
     - Modification/suppression avec vérification
     - Variables : `user`, `admin`, `types_prestation`
     - Actions : CRUD complet sur les types
     - Validation des dépendances

---

## Templates transversaux

### `dashboard/annonce_show.html.twig`

- **Utilisé par** : `DashboardController::annonceShow()`
- **Fonction** : Affichage détaillé d'une annonce
- **Cas d'usage** : Consulter tous les détails d'une annonce
- **Fonctionnalités** :
     - Affichage complet des informations
     - Données spécifiques par type (livraison/prestation/trajet)
     - Informations de prestation acceptée si applicable
     - Variables : `annonce`, `prestation_acceptee`
     - Affichage conditionnel selon le type
     - Badges fragile pour colis, dimensions, prix

### `dashboard/annonce_edit.html.twig`

- **Utilisé par** : `DashboardController::annonceEdit()`
- **Fonction** : Formulaire d'édition d'annonce
- **Cas d'usage** : Modifier une annonce existante
- **Fonctionnalités** :
     - Formulaire pré-rempli selon type
     - Validation des permissions (propriétaire + statut actif)
     - Sélecteurs lieux/colis/types existants
     - Variables : `annonce`, `lieux`, `colis`, `types_prestation`
     - Sécurité : Vérifications côté client et serveur

### `dashboard/prestataire_annonce_details.html.twig`

- **Utilisé par** : `DashboardController::prestataireAnnonceDetails()`
- **Fonction** : Détails d'annonce pour prestataires
- **Cas d'usage** : Consulter une annonce avant acceptation
- **Fonctionnalités** :
     - Informations complètes pour décision
     - Formulaire d'acceptation intégré
     - Calculs de durée et rendez-vous
     - Variables : `user`, `prestataire`, `annonce`
     - Formulaire d'acceptation avec date/heure RDV

---

## Templates Home et Auth

### `home/index.html.twig`

- **Utilisé par** : `HomeController::index()`
- **Fonction** : Page d'accueil publique
- **Cas d'usage** : Landing page pour visiteurs non connectés
- **Fonctionnalités** :
     - Présentation du service
     - Liens vers connexion/inscription
     - Redirection automatique si connecté
     - Variables : `controller_name`
     - Design marketing et informatif

### `auth/login.html.twig`

- **Utilisé par** : `HomeController::loginPage()`
- **Fonction** : Formulaire de connexion
- **Cas d'usage** : Authentification des utilisateurs
- **Fonctionnalités** :
     - Formulaire email/mot de passe
     - Gestion des messages d'erreur flash
     - Redirection automatique si déjà connecté
     - Validation côté client
     - Liens vers inscription (si disponible)

---

## Templates Debug

### `debug/connectivity.html.twig`

- **Utilisé par** : `HomeController::testConnectivity()`
- **Fonction** : Test de connectivité API
- **Cas d'usage** : Diagnostic technique des services
- **Fonctionnalités** :
     - Affichage des résultats de connectivité
     - Statuts colorés (succès/erreur)
     - Informations techniques détaillées
     - Variables : `status`, `message`, `data`, `error_type`
     - Outil de monitoring pour développeurs

### `debug/diagnostics.html.twig`

- **Utilisé par** : `HomeController::apiDiagnostics()`
- **Fonction** : Diagnostics complets de l'API
- **Cas d'usage** : Surveillance système approfondie
- **Fonctionnalités** :
     - Résultats de multiples tests
     - Métriques de performance
     - Détection de problèmes
     - Variables : `diagnostics`, `overall_status`
     - Dashboard de santé système

### `debug/api_test.html.twig`

- **Utilisé par** : `DebugController::debugPrestationAcceptee()`
- **Fonction** : Test spécialisé d'endpoint API
- **Cas d'usage** : Validation d'endpoints spécifiques
- **Fonctionnalités** :
     - Affichage de réponse API structurée
     - Liens de test additionnels
     - Codes de statut HTTP
     - Variables : `title`, `endpoint`, `method`, `response`, `test_links`
     - Interface de test développeur

### `debug/edit_test.html.twig`

- **Utilisé par** : `DebugController::debugEditAnnonce()`
- **Fonction** : Test des permissions d'édition
- **Cas d'usage** : Vérification des droits d'accès
- **Fonctionnalités** :
     - Série de tests de permissions
     - Résultats détaillés par test
     - Liens vers fonctionnalités testées
     - Variables : `title`, `tests`, `annonce`, `test_links`
     - Validation des règles métier

### `debug/lieu_creation_test.html.twig`

- **Utilisé par** : `DebugController::debugLieuCreation()`
- **Fonction** : Test de création de lieu
- **Cas d'usage** : Interface de test pour fonctionnalité création
- **Fonctionnalités** :
     - Formulaire de test
     - Variables : `current_user_id`
     - Validation en conditions réelles

---

## Fonctionnalités Twig communes

### Variables globales disponibles

- **`app.user`** : Utilisateur connecté (si disponible)
- **`app.session`** : Session Symfony
- **`app.request`** : Requête HTTP courante
- **`app.environment`** : Environnement (dev/prod)

### Variables personnalisées fréquentes

- **`user`** : Données utilisateur via API
- **`using_http_requests`** : Flag indiquant l'usage d'API HTTP
- **`api_response_time`** : Temps de réponse des requêtes API
- **Rôles spécifiques** : `particulier`, `livreur`, `prestataire`, `commercant`, `admin`

### Filtres et fonctions Twig utilisés

- **`date`** : Formatage des dates
- **`length`** : Comptage d'éléments
- **`json_encode`** : Conversion pour JavaScript
- **`path`/`url`** : Génération d'URLs Symfony
- **`asset`** : Gestion des ressources statiques

### Structures conditionnelles communes

```twig
{% if user.roles is defined and 'admin' in user.roles %}
    <!-- Contenu admin -->
{% endif %}

{% for annonce in annonces %}
    <!-- Affichage annonce -->
{% endfor %}

{% if annonce.type == 'livraison' %}
    <!-- Spécificités livraison -->
{% elseif annonce.type == 'prestation' %}
    <!-- Spécificités prestation -->
{% endif %}
```

### JavaScript intégré

- **Validation de formulaires** : Côté client avant soumission
- **Requêtes AJAX** : Communication avec l'API
- **Modals Bootstrap** : Interfaces dynamiques
- **Gestion d'événements** : Interactivité utilisateur

### Sécurité

- **Échappement automatique** : Protection XSS
- **Vérification de session** : Accès aux données utilisateur
- **Validation de permissions** : Affichage conditionnel
- **CSRF Protection** : Via tokens Symfony

### Performance

- **Cache Twig** : Compilation des templates
- **Optimisation des requêtes** : Réduction des appels API
- **Lazy loading** : Chargement conditionnel du contenu
- **Mesure des performances** : Temps de réponse affichés

### Accessibilité et UX

- **Messages flash** : Feedback utilisateur
- **Badges de statut** : Identification visuelle rapide
- **Navigation breadcrumb** : Orientation utilisateur
- **Responsive design** : Adaptation mobile via Bootstrap
