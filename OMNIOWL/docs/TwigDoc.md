# Documentation des Templates Twig OMNIOWL

## Table des matières

1. [Template de base](#template-de-base)
2. [Templates Home et Auth](#templates-home-et-auth)
3. [Templates Dashboard](#templates-dashboard)
4. [Templates Particulier](#templates-particulier)
5. [Templates Livreur](#templates-livreur)
6. [Templates Prestataire](#templates-prestataire)
7. [Templates Admin](#templates-admin)
8. [Templates Annonces](#templates-annonces)
9. [Templates Debug](#templates-debug)
10. [Fonctionnalités Twig communes](#fonctionnalités-twig-communes)

---

## Template de base

### `base.html.twig` (301 lignes)

- **Utilisé par** : Tous les autres templates (héritage Twig)
- **Fonction** : Template parent principal avec structure HTML complète
- **Fonctionnalités principales** :
     - Structure HTML5 moderne (DOCTYPE, head, body)
     - Intégration Webpack Encore avec `encore_entry_script_tags('app')`
     - Système de blocs extensibles : `title`, `stylesheets`, `body_style`, `body`, `javascripts`
     - Header conditionnel masqué pour utilisateurs connectés
     - Console de débogage intégrée avec `debug-console.js`
     - Style de base avec fond gradient et police Montserrat
- **Variables Twig utilisées** : `app.session.get('user_id')`
- **Includes** : `includes/header.html.twig` (conditionnel)
- **JavaScript intégré** : Console API Tracker avec configuration debug
- **Responsabilité** : Infrastructure de base pour toute l'application

---

## Templates Home et Auth

### `home/index.html.twig` (466 lignes)

- **Contrôleur** : `HomeController::index()`
- **Fonction** : Page d'accueil marketing pour visiteurs non connectés
- **Structure** :
     - Section hero avec titre principal et sous-titre
     - Description de la plateforme avec dégradé de couleurs
     - Design full-screen avec background gradient (667eea → 764ba2)
     - Animations CSS (fadeInUp) pour l'apparition des éléments
- **Styles CSS** :
     - Container hero full-height avec flexbox
     - Typography : titre 3.5rem avec font-weight 900
     - Couleurs CSS custom properties (--primary-color, --secondary-color)
     - Text-shadow pour lisibilité sur background gradient
- **Variables** : `controller_name`
- **Usage** : Landing page avec redirection automatique si connecté

### `auth/login.html.twig` (178 lignes)

- **Contrôleur** : `HomeController::loginPage()`
- **Fonction** : Interface de connexion avec design moderne
- **Structure** :
     - Container centré avec carte de connexion arrondie
     - Formulaire email/mot de passe avec validation
     - Design card avec box-shadow importante (25px 80px)
     - Titre avec gradient clippé en CSS (-webkit-background-clip)
- **Styles CSS** :
     - Background gradient identique à l'accueil
     - Form controls avec border-radius 12px et focus states
     - Bouton de connexion avec hover effect (translateY)
     - Palette cohérente avec l'identité visuelle
- **Fonctionnalités** :
     - Validation côté client implicite
     - Messages flash pour erreurs d'authentification
     - Design responsive avec max-width et padding adaptable

---

## Templates Dashboard

### `dashboard/selection.html.twig` (301 lignes)

- **Contrôleur** : `DashboardController::selection()`
- **Fonction** : Sélection du type de dashboard selon les rôles utilisateur
- **Variables** : `user`, `available_dashboards`, `available_types`, `api_response_time`
- **Structure** :
     - Header avec informations utilisateur et temps de réponse API
     - Grille de cartes pour chaque rôle disponible
     - Navigation vers les différents dashboards
     - Design avec CSS custom properties cohérent
- **Logique Twig** :
     ```twig
     {% for type, available in available_dashboards %}
         {% if available %}
             <!-- Affichage de la carte du rôle -->
         {% endif %}
     {% endfor %}
     ```
- **Design** : Container 1200px avec cartes en grille responsive

### `dashboard/particulier.html.twig` (1060 lignes)

- **Contrôleur** : `DashboardController::particulier()`
- **Fonction** : Dashboard principal pour les particuliers avec événements
- **Variables** : `user`, `particulier`, `member_since`, `evenements`, `stats_evenements`
- **Sections principales** :
     - Header avec actions rapides et informations utilisateur
     - Statistiques personnelles (membre depuis X jours)
     - Événements à venir avec statistiques temporelles
     - Navigation vers création d'annonces et gestion
- **Structure CSS** :
     - Dashboard container avec max-width 1200px
     - Système de grille pour les statistiques
     - Boutons avec effets hover (translateY -2px)
     - Couleurs cohérentes avec la charte graphique
- **Calculs Twig** : Affichage du temps de membre et statistiques d'événements

### `dashboard/livreur.html.twig` (2631 lignes - le plus volumineux)

- **Contrôleur** : `DashboardController::livreur()`
- **Fonction** : Interface complète pour livreurs avec annonces livraisons ET trajets
- **Variables** : `user`, `livreur`, `annonces`, `mes_annonces`, `annonces_disponibles`, `evenements`
- **Fonctionnalités** :
     - Liste des annonces disponibles (livraisons + trajets)
     - Distinction mes annonces / annonces disponibles
     - Système de filtrage et recherche
     - Liens vers détails d'annonces avec système de proposition
- **Complexité** : Template le plus complexe avec gestion de multiple types d'annonces
- **Performance** : Optimisations pour affichage de listes importantes

### `dashboard/prestataire.html.twig` (989 lignes)

- **Contrôleur** : `DashboardController::prestataire()`
- **Fonction** : Dashboard pour prestataires avec annonces de prestations
- **Variables** : `user`, `prestataire`, `annonces`, `mes_annonces`, `annonces_disponibles`, `evenements`
- **Structure** : Similaire au dashboard livreur mais spécialisé prestations
- **Fonctionnalités** : Navigation vers annonces détaillées avec système de proposition

### `dashboard/commercant.html.twig` (123 lignes)

- **Contrôleur** : `DashboardController::commercant()`
- **Fonction** : Interface basique pour commerçants (en développement)
- **Variables** : `user`, `commercant`
- **Statut** : Template minimal en attente de développement des fonctionnalités

### `dashboard/admin.html.twig` (1872 lignes)

- **Contrôleur** : `DashboardController::admin()`
- **Fonction** : Interface d'administration complète avec statistiques
- **Variables** : `user`, `admin`, `users`, `types_prestation`, `stats`
- **Fonctionnalités** :
     - Statistiques globales du système par rôle
     - Gestion des utilisateurs avec toggle des rôles
     - Outils d'administration avancés
     - Interface de monitoring avec temps de réponse API

---

## Templates Particulier

### `dashboard/particulier/nouvelle_annonce.html.twig` (1185 lignes)

- **Contrôleur** : `DashboardController::nouvelleAnnonce()`
- **Fonction** : Formulaire complet de création d'annonce multi-types
- **Variables** : `user`, `lieux`, `colis`, `types_prestation`
- **Structure** :
     - Formulaire avec onglets pour types (livraison/prestation/trajet)
     - Sélecteurs pour lieux et colis existants
     - Modals de création rapide (nouveau lieu/colis)
     - Validation JavaScript intégrée
- **JavaScript** : Gestion des onglets, validation, soumission AJAX
- **Complexité** : Un des templates les plus complexes avec logique multi-types

### `dashboard/particulier/mes_annonces.html.twig` (803 lignes)

- **Contrôleur** : `DashboardController::mesAnnonces()`
- **Fonction** : Liste paginée des annonces du particulier
- **Variables** : `user`, `annonces`, `pagination`, `current_page`
- **Fonctionnalités** :
     - Pagination avec navigation
     - Filtres par statut et type
     - Actions : Voir, modifier, supprimer
     - Badges de statut colorés
- **Design** : Table responsive avec badges et boutons d'action

### `dashboard/particulier/planning.html.twig` (460 lignes)

- **Contrôleur** : `DashboardController::planningParticulier()`
- **Fonction** : Vue calendaire des événements avec statistiques
- **Variables** : `user`, `evenements`, `stats_evenements`, `week_events`
- **Fonctionnalités** :
     - Affichage des événements à venir
     - Statistiques temporelles (semaine/mois)
     - Vue hebdomadaire intégrée

---

## Templates Livreur

### `dashboard/livreur_annonce_livraison_details.html.twig` (672 lignes)

- **Contrôleur** : `DashboardController::livreurAnnonceLivraisonDetails()`
- **Fonction** : Détails d'annonce de livraison avec système de proposition
- **Variables** : `user`, `livreur`, `annonce`, `ma_proposition`, `peut_proposer`
- **Fonctionnalités** :
     - Affichage complet des détails de livraison
     - Système de proposition intégré
     - Gestion des états de proposition
     - Validation avant soumission

### `dashboard/livreur_annonce_trajet_details.html.twig` (662 lignes)

- **Contrôleur** : `DashboardController::livreurAnnonceTrajetDetails()`
- **Fonction** : Détails d'annonce de trajet avec propositions
- **Variables** : `user`, `livreur`, `annonce`, `ma_proposition`, `peut_proposer`
- **Structure** : Similaire aux détails livraison mais adapté aux trajets

---

## Templates Prestataire

### `dashboard/prestataire_annonce_details.html.twig` (736 lignes)

- **Contrôleur** : `DashboardController::prestataireAnnonceDetails()`
- **Fonction** : Interface de détail et proposition pour prestataires
- **Variables** : `user`, `prestataire`, `annonce`, `ma_proposition`, `peut_proposer`
- **Fonctionnalités** :
     - Détails complets de la prestation
     - Formulaire de proposition avec date/heure
     - Gestion des permissions de proposition
     - Calculs de durée et planning

### `dashboard/debug_prestataire.html.twig` (226 lignes)

- **Contrôleur** : `DashboardController::prestataireDebug()`
- **Fonction** : Interface de debug pour prestataires
- **Variables** : `user`, `annonces`, `total_annonces`
- **Usage** : Diagnostic et tests spécifiques aux prestataires

---

## Templates Admin

Les templates admin sont intégrés dans `dashboard/admin.html.twig` qui contient toutes les fonctionnalités d'administration.

---

## Templates Annonces

### `dashboard/annonce_show.html.twig` (1864 lignes - le plus volumineux)

- **Contrôleur** : `DashboardController::annonceShow()`
- **Fonction** : Affichage détaillé universel d'une annonce avec propositions
- **Variables** : `annonce`, `prestation_acceptee`, `propositions`, `est_auteur`
- **Fonctionnalités** :
     - Affichage adaptatif selon le type d'annonce
     - Système de propositions intégré
     - Gestion des permissions auteur
     - Badges de statut dynamiques
     - Actions contextuelles (accepter/refuser propositions)
- **Complexité** : Template le plus complexe avec logique conditionnelle extensive
- **Design** : Interface complète avec cards, badges, boutons d'action

### `dashboard/annonce_edit.html.twig` (579 lignes)

- **Contrôleur** : `DashboardController::annonceEdit()`
- **Fonction** : Formulaire d'édition d'annonce pré-rempli
- **Variables** : `annonce`, `lieux`, `colis`, `types_prestation`
- **Sécurité** : Vérifications de propriété et statut intégrées
- **Fonctionnalités** : Formulaire adaptatif selon le type avec validation

### Templates spécialisés annonces

- **`annonces/show.html.twig`** (687 lignes) : Vue publique d'annonce
- **`annonces/edit.html.twig`** (592 lignes) : Édition avancée
- **`annonces/edit_simple.html.twig`** (955 lignes) : Édition simplifiée
- **`annonces/create_simple.html.twig`** (1069 lignes) : Création simplifiée
- **`annonces/list.html.twig`** (567 lignes) : Liste publique

---

## Templates Debug

### `debug/connectivity.html.twig` (89 lignes)

- **Contrôleur** : `HomeController::testConnectivity()`
- **Fonction** : Rapport de connectivité API avec statuts colorés
- **Variables** : `status`, `message`, `data`, `error_type`
- **Design** : Interface technique avec codes couleur pour les statuts

### `debug/diagnostics.html.twig` (155 lignes)

- **Contrôleur** : `HomeController::apiDiagnostics()`
- **Fonction** : Dashboard de santé système avec métriques
- **Variables** : `diagnostics`, `overall_status`
- **Fonctionnalités** : Affichage de résultats de tests multiples

### `debug/edit_test.html.twig` (315 lignes)

- **Contrôleur** : `DebugController::debugEditAnnonce()`
- **Fonction** : Test des permissions d'édition avec rapport détaillé
- **Variables** : `title`, `tests`, `annonce`, `test_links`
- **Structure** : Série de tests avec résultats colorés

### `debug/test_propositions.html.twig` (377 lignes)

- **Contrôleur** : `DebugController::testPropositions()`
- **Fonction** : Interface de test pour le système de propositions
- **Variables** : `current_user_id`
- **Usage** : Tests fonctionnels du système de propositions

---

## Fonctionnalités Twig communes

### Variables globales Symfony

- **`app.user`** : Utilisateur Symfony (si configuré)
- **`app.session`** : Session Symfony avec `get('user_id')`
- **`app.request`** : Requête HTTP courante
- **`app.environment`** : Environnement (dev/prod)

### Variables personnalisées récurrentes

- **`user`** : Données utilisateur complètes via API
- **`using_http_requests`** : Flag indiquant l'usage d'API HTTP
- **`api_response_time`** : Temps de réponse des requêtes API (affiché)
- **Rôles spécifiques** : `particulier`, `livreur`, `prestataire`, `commercant`, `admin`
- **Données métier** : `annonces`, `propositions`, `evenements`, `lieux`, `colis`

### Patterns Twig utilisés

#### Structures conditionnelles avancées

```twig
{% if user.roles is defined and 'admin' in user.roles %}
    <!-- Contenu admin -->
{% endif %}

{% if annonce.type == 'livraison' %}
    <!-- Spécificités livraison -->
{% elseif annonce.type == 'prestation' %}
    <!-- Spécificités prestation -->
{% elseif annonce.type == 'trajet' %}
    <!-- Spécificités trajet -->
{% endif %}
```

#### Boucles avec logique complexe

```twig
{% for annonce in annonces %}
    {% set est_mon_annonce = annonce.auteur.id == app.session.get('user_id') %}
    {% if est_mon_annonce %}
        <!-- Interface propriétaire -->
    {% else %}
        <!-- Interface visiteur -->
    {% endif %}
{% endfor %}
```

#### Gestion des propositions

```twig
{% if propositions is defined and propositions|length > 0 %}
    {% for proposition in propositions %}
        {% if proposition.est_ma_proposition %}
            <!-- Ma proposition -->
        {% else %}
            <!-- Autres propositions -->
        {% endif %}
    {% endfor %}
{% endif %}
```

### Filtres et fonctions Twig

- **`date`** : Formatage des dates (`date('d/m/Y H:i')`)
- **`length`** : Comptage d'éléments dans les boucles
- **`json_encode`** : Conversion pour JavaScript intégré
- **`path`/`url`** : Génération d'URLs Symfony avec paramètres
- **`asset`** : Gestion des ressources statiques

### Système de blocs et héritage

#### Template de base extensible

```twig
{% extends 'base.html.twig' %}

{% block title %}Titre Spécifique{% endblock %}

{% block stylesheets %}
    <style>
        /* CSS spécifique */
    </style>
{% endblock %}

{% block body %}
    <!-- Contenu principal -->
{% endblock %}
```

### JavaScript intégré

#### Patterns récurrents

- **Validation de formulaires** : Côté client avant soumission
- **Requêtes AJAX** : Communication avec l'API
- **Modals Bootstrap** : Interfaces dynamiques
- **Gestion d'événements** : Interactivité utilisateur
- **Console de debug** : Tracking API intégré

#### Exemple d'intégration JavaScript

```twig
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Configuration des événements
        const form = document.getElementById('annonce-form');
        form.addEventListener('submit', function(e) {
            // Validation et soumission AJAX
        });
    });
</script>
```

### Système de styles CSS

#### Variables CSS communes

```css
:root {
	--primary-color: #667eea;
	--secondary-color: #764ba2;
	--success-color: #28a745;
	--error-color: #dc3545;
	--warning-color: #ffc107;
	--background-light: #f8f9ff;
	--border-color: #e0e6ed;
	--text-dark: #2c3e50;
	--text-muted: #6c757d;
}
```

#### Patterns de design

- **Gradients** : `linear-gradient(135deg, var(--primary-color), var(--secondary-color))`
- **Shadows** : `box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1)`
- **Border-radius** : `border-radius: 15px` pour les containers
- **Hover effects** : `transform: translateY(-2px)` sur les boutons

### Sécurité et performance

#### Sécurité

- **Échappement automatique** : Protection XSS native Twig
- **Vérification de session** : `app.session.get('user_id')`
- **Validation de permissions** : Conditions sur rôles et propriétés
- **CSRF Protection** : Via tokens Symfony (implicite)

#### Performance

- **Cache Twig** : Compilation automatique des templates
- **Lazy loading** : Chargement conditionnel du contenu
- **Optimisation des boucles** : Conditions early-exit
- **Mesure des performances** : Temps de réponse API affichés

### Accessibilité et UX

#### Messages utilisateur

- **Flash messages** : `app.flashes()` pour feedback
- **Badges de statut** : Identification visuelle rapide
- **Loading states** : Indicateurs de chargement
- **Validation errors** : Messages d'erreur contextuels

#### Design responsive

- **Bootstrap classes** : Framework CSS intégré
- **Media queries** : Adaptation mobile
- **Flexbox layouts** : Layouts adaptatifs
- **Grid systems** : Organisation en grilles

### Architecture des templates

#### Hiérarchie des templates

```
base.html.twig
├── home/index.html.twig
├── auth/login.html.twig
└── dashboard/
    ├── selection.html.twig
    ├── particulier.html.twig
    ├── livreur.html.twig
    ├── prestataire.html.twig
    ├── admin.html.twig
    └── particulier/
        ├── nouvelle_annonce.html.twig
        ├── mes_annonces.html.twig
        └── planning.html.twig
```

#### Réutilisabilité

- **Includes** : `{% include 'includes/header.html.twig' %}`
- **Macros** : Fonctions Twig réutilisables
- **Blocs** : Héritage et surcharge de sections
- **Variables partagées** : Données communes entre templates

La documentation couvre l'ensemble des 32 templates identifiés dans l'arborescence, avec une attention particulière aux templates les plus volumineux et complexes comme `annonce_show.html.twig` (1864 lignes) et `livreur.html.twig` (2631 lignes).
