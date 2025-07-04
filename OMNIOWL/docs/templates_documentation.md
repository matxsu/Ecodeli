# Documentation des Templates OMNIOWL

## Vue d'ensemble

Les templates OMNIOWL utilisent le moteur de templates Twig de Symfony avec une architecture modulaire et responsive. Tous les styles sont intégrés directement dans les fichiers Twig selon les contraintes du projet.

---

## Architecture des Templates

### Structure hiérarchique

```
templates/
├── base.html.twig                 # Template principal
├── includes/                      # Composants réutilisables
│   ├── header.html.twig           # Header principal
│   ├── resources.html.twig        # Ressources CSS/JS
│   ├── gauche.html.twig          # Sidebar gauche
│   └── button.html.twig          # Composant bouton
├── dashboard/                     # Dashboards par rôle
├── home/                         # Pages d'accueil
├── annonces/                     # Gestion des annonces
├── auth/                         # Authentification
└── [autres sections...]
```

---

## Patterns Communs et Éléments Réutilisés

### 1. Template de Base (`base.html.twig`)

**Utilisé par** : Tous les templates du projet

```twig
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{% block title %}OMNIOWL{% endblock %}</title>
    {% block stylesheets %}{% endblock %}
    {% block body_style %}
        <style>
            body {
                background-color: #f0f0f0;
                font-family: "Montserrat", sans-serif;
                padding: 100px 0;
                justify-content: center;
                align-items: center;
                text-align: center;
            }
        </style>
    {% endblock %}
    {% block javascripts %}{% endblock %}
    <script src="{{ asset('assets/js/debug-console.js') }}"></script>
</head>
<body>
    {% include 'includes/header.html.twig' %}
    {% block body %}{% endblock %}
</body>
</html>
```

**Éléments standards** :

- Encodage UTF-8
- Police Montserrat par défaut
- Inclusion automatique du header
- Script de debug console
- Blocks Twig pour l'extension

### 2. Header Unifié (`includes/header.html.twig`)

**Utilisé dans** : Toutes les pages via `base.html.twig`

**Caractéristiques communes** :

- **Design fixe** : Position fixe en haut de page
- **Effet glassmorphism** : `backdrop-filter: blur(20px)`
- **Logo avec image** : EcoDeli avec image PNG
- **Boutons gradients** : Couleurs cohérentes selon l'action
- **Menu mobile responsive** : Hamburger menu pour mobile
- **Logging JavaScript** : Tracking des interactions utilisateur

**Structure standard** :

```twig
<header id="main-header">
    <div class="header-container">
        <div class="header-left">
            <!-- Logo + Titre -->
        </div>
        <div class="header-right">
            <!-- Boutons navigation -->
        </div>
        <div class="mobile-menu-toggle">
            <!-- Menu hamburger -->
        </div>
    </div>
</header>
```

### 3. Système de Gradients (Pattern Unifié)

**Utilisé dans** : Tous les templates avec éléments visuels

**Gradients standards** :

```css
/* Primary - Violet */
background: linear-gradient(135deg, #4b0082, #9b30ff);

/* Secondary - Rouge */
background: linear-gradient(135deg, #ff6b6b, #ee5a52);

/* Success - Turquoise */
background: linear-gradient(135deg, #4ecdc4, #44a08d);

/* Info - Bleu */
background: linear-gradient(135deg, #45b7d1, #4ecdc4);

/* Background - Principal */
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
```

### 4. Classes CSS Communes

#### Boutons Standards

```css
.dashboard-button {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 12px 24px;
	background: linear-gradient(135deg, #4b0082, #9b30ff);
	color: white;
	text-decoration: none;
	border-radius: 25px;
	font-weight: 600;
	transition: all 0.3s ease;
	border: none;
	cursor: pointer;
}
```

#### Cartes (Cards)

```css
.card {
	background: rgba(255, 255, 255, 0.95);
	backdrop-filter: blur(20px);
	border-radius: 20px;
	padding: 25px;
	box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
	border: 1px solid rgba(255, 255, 255, 0.2);
	transition: all 0.3s ease;
}
```

#### Containers Dashboard

```css
.dashboard-container {
	max-width: 1400px;
	margin: 0 auto;
	animation: fadeInUp 0.8s ease-out;
}
```

### 5. Animations Communes

**Utilisées dans** : Tous les dashboards et interfaces

```css
/* Animation d'apparition */
@keyframes fadeInUp {
	from {
		opacity: 0;
		transform: translateY(30px);
	}
	to {
		opacity: 1;
		transform: translateY(0);
	}
}

/* Animation de rebond pour icônes */
@keyframes bounce {
	0%,
	20%,
	50%,
	80%,
	100% {
		transform: translateY(0);
	}
	40% {
		transform: translateY(-10px);
	}
	60% {
		transform: translateY(-5px);
	}
}

/* Effet de brillance sur hover */
.element::before {
	content: "";
	position: absolute;
	top: 0;
	left: -100%;
	width: 100%;
	height: 100%;
	background: linear-gradient(
		90deg,
		transparent,
		rgba(255, 255, 255, 0.3),
		transparent
	);
	transition: left 0.5s;
}

.element:hover::before {
	left: 100%;
}
```

### 6. Grid System Responsive

**Utilisé dans** : Dashboards, listes, statistiques

```css
.stats-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
	gap: 20px;
}

.annonces-grid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
	gap: 25px;
}
```

### 7. JavaScript Logging Pattern

**Utilisé dans** : Tous les templates avec interactions

```javascript
// Pattern de logging unifié
function logAction(action, details = {}) {
	console.log(`🎯 ${action}:`, {
		timestamp: new Date().toISOString(),
		page: window.location.pathname,
		...details
	});
}

// Exemples d'utilisation
document.addEventListener("DOMContentLoaded", function () {
	logAction("Page chargée");

	// Logs sur interactions
	element.addEventListener("click", function () {
		logAction("Clic bouton", { element: this.id });
	});
});
```

---

## Templates par Section

### Dashboard Templates

**Pattern commun pour tous les dashboards** :

```twig
{% extends 'base.html.twig' %}

{% block title %}Dashboard [Type] - EcoDeli{% endblock %}

{% block stylesheets %}
<style>
    .dashboard-[type] {
        min-height: 100vh;
        background: linear-gradient(...);
        padding: 120px 20px 40px;
    }

    .dashboard-container { /* styles communs */ }
    .dashboard-header { /* styles communs */ }
    .stats-section { /* styles communs */ }
    .actions-section { /* styles communs */ }
</style>
{% endblock %}

{% block body %}
<div class="dashboard-[type]">
    <div class="dashboard-container">
        <!-- Header avec titre et actions -->
        <div class="dashboard-header">
            <div class="header-top">
                <div class="header-title">
                    <span class="icon">[emoji]</span>
                    <h1>[Titre Dashboard]</h1>
                </div>
                <div class="header-actions">
                    <!-- Boutons d'action -->
                </div>
            </div>
            <!-- Informations de bienvenue -->
        </div>

        <!-- Section statistiques -->
        <div class="stats-section">
            <div class="stats-grid">
                <!-- Cartes de statistiques -->
            </div>
        </div>

        <!-- Section principale spécifique au type -->
        <div class="main-section">
            <!-- Contenu spécialisé -->
        </div>
    </div>
</div>
{% endblock %}
```

**Dashboards disponibles** :

- `prestataire.html.twig` : Focus prestations, couleurs rouge/violet
- `livreur.html.twig` : Focus livraisons, couleurs bleu/vert
- `particulier.html.twig` : Focus général, couleurs standards
- `admin.html.twig` : Interface administration complète
- `commercant.html.twig` : Interface e-commerce

### Annonces Templates

**Pattern pour les annonces** :

#### Listing (`list.html.twig`)

- Grid responsive d'annonces
- Filtres et recherche
- Pagination
- Actions par annonce

#### Création (`create_simple.html.twig`)

- Formulaire en étapes
- Validation JavaScript
- Sélecteurs dynamiques (lieux, colis)
- Preview en temps réel

#### Modification (`edit.html.twig`, `edit_simple.html.twig`)

- Pré-remplissage des données
- Validation des modifications
- Conservation de l'historique

#### Affichage (`show.html.twig`)

- Détails complets de l'annonce
- Actions contextuelles selon le rôle
- Informations de contact

### Templates d'Authentification

**Structure des templates auth** :

- Design centré avec glassmorphism
- Formulaires avec validation client
- Messages flash pour retours utilisateur
- Redirection automatique selon les rôles

---

## Responsive Design

### Breakpoints Standards

```css
/* Mobile First */
@media (max-width: 768px) {
	.header-right {
		display: none;
	}
	.mobile-menu-toggle {
		display: block;
	}
	.dashboard-container {
		padding: 10px;
	}
	.stats-grid {
		grid-template-columns: 1fr;
	}
}

@media (min-width: 768px) and (max-width: 1024px) {
	.stats-grid {
		grid-template-columns: repeat(2, 1fr);
	}
}

@media (min-width: 1024px) {
	.stats-grid {
		grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
	}
}
```

### Menu Mobile Pattern

**Utilisé dans** : Header principal

```css
.mobile-menu-toggle {
	display: none;
	flex-direction: column;
	cursor: pointer;
}

.hamburger-line {
	width: 25px;
	height: 3px;
	background: #4b0082;
	margin: 3px 0;
	transition: 0.3s;
}

.mobile-menu {
	display: none;
	position: absolute;
	top: 100%;
	left: 0;
	right: 0;
	background: rgba(255, 255, 255, 0.98);
	backdrop-filter: blur(20px);
}

.mobile-menu.active {
	display: block;
}
```

---

## Intégration CSS

### Contrainte du Projet

**Tous les styles doivent être intégrés dans les fichiers Twig** - pas de fichiers CSS séparés.

### Structure d'intégration

```twig
{% block stylesheets %}
<style>
    /* === SECTION PRINCIPALE === */
    .main-class {
        /* Styles principaux */
    }

    /* === RESPONSIVE === */
    @media (max-width: 768px) {
        /* Styles mobile */
    }

    /* === ANIMATIONS === */
    @keyframes animationName {
        /* Keyframes */
    }

    /* === ÉTATS HOVER/FOCUS === */
    .element:hover {
        /* Effets d'interaction */
    }
</style>
{% endblock %}
```

---

## JavaScript Patterns

### Structure Standard

```javascript
{% block javascripts %}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // === INITIALISATION ===
    logAction('Page [nom] chargée');

    // === VARIABLES GLOBALES ===
    const elements = {
        // Sélecteurs d'éléments
    };

    // === FONCTIONS UTILITAIRES ===
    function functionName() {
        // Logique métier
    }

    // === EVENT LISTENERS ===
    elements.button.addEventListener('click', function() {
        logAction('Action exécutée');
        // Logique d'interaction
    });

    // === INITIALISATION FINALE ===
    initializeComponents();
});
</script>
{% endblock %}
```

---

## Gestion des Données

### Variables Twig Communes

- `user` : Informations utilisateur connecté
- `available_types` : Types de dashboard disponibles
- `statistics` : Données statistiques
- `annonces` : Liste des annonces
- `pagination` : Informations de pagination

### Pattern de Vérification des Données

```twig
{% if user is defined and user %}
    <!-- Contenu pour utilisateur connecté -->
{% else %}
    <!-- Contenu pour visiteur -->
{% endif %}

{% if annonces is defined and annonces|length > 0 %}
    <!-- Liste des annonces -->
{% else %}
    <!-- Message aucune annonce -->
{% endif %}
```

---

## Recommandations pour Modifications

### 1. Ajout de Nouveaux Templates

- Étendre `base.html.twig`
- Utiliser les classes CSS communes
- Implémenter le logging JavaScript
- Respecter les patterns de couleurs

### 2. Modification des Templates Existants

- Maintenir la cohérence visuelle
- Conserver les animations communes
- Préserver la responsivité
- Tester sur tous les breakpoints

### 3. Intégration CSS

- Organiser le CSS par sections commentées
- Utiliser les variables CSS communes
- Maintenir la hiérarchie des sélecteurs
- Optimiser pour les performances

### 4. JavaScript

- Utiliser le pattern de logging unifié
- Grouper les event listeners
- Valider les données côté client
- Gérer les erreurs gracieusement

### 5. Accessibilité

- Utiliser les attributs ARIA appropriés
- Maintenir un contraste suffisant
- Supporter la navigation clavier
- Tester avec les lecteurs d'écran
