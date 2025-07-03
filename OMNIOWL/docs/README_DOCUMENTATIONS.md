# Index des Documentations OMNIOWL

Ce dossier contient l'ensemble de la documentation technique du projet OMNIOWL (EcoDeli).

## 📋 Nouvelles Documentations Créées

### 1. [Documentation API](./api_documentation.md)

**Description complète de l'API REST OMNIOWL**

**Contenu** :

- Vue d'ensemble de l'API
- Structure des réponses JSON
- Authentification et sécurité
- Documentation complète de tous les endpoints :
     - **Authentification** (`/api/auth/`)
     - **Utilisateurs** (`/api/users/`)
     - **Annonces** (`/api/annonces/`)
     - **Lieux** (`/api/lieux/`)
     - **Colis** (`/api/colis/`)
     - **Types de prestation** (`/api/types-prestation/`)
     - **Livraisons** (`/api/livraisons/`)
     - **Vérification des dépendances** (`/api/dependencies/`)

**Utilisation** : Pour comprendre comment interagir avec l'API depuis l'application Android ou web.

---

### 2. [Documentation des Contrôleurs](./controllers_documentation.md)

**Guide unifiant des contrôleurs Symfony**

**Contenu** :

- Patterns communs réutilisés dans tous les contrôleurs
- Architecture MVC détaillée
- **Contrôleurs Web** :
     - `HomeController` : Authentification et accueil
     - `DashboardController` : Dashboards multi-rôles
     - `AnnoncesController` : Gestion des annonces
- **Contrôleurs API** :
     - Patterns CRUD standards
     - Gestion de la pagination
     - Validation et logging
- Services communs utilisés
- Recommandations pour modifications

**Utilisation** : Pour comprendre et modifier la logique métier des contrôleurs.

---

### 3. [Documentation des Templates](./templates_documentation.md)

**Guide unifiant des templates Twig**

**Contenu** :

- Architecture modulaire des templates
- Patterns CSS et JavaScript réutilisés
- **Template de base** (`base.html.twig`)
- **Header unifié** avec glassmorphism et responsive design
- **Système de gradients** cohérent
- **Dashboards** par rôle avec structure commune
- **Templates d'annonces** (liste, création, modification)
- Responsive design et breakpoints
- Intégration CSS dans Twig (contrainte du projet)

**Utilisation** : Pour maintenir la cohérence visuelle et modifier l'interface utilisateur.

---

## 📚 Autres Documentations Existantes

### Fonctionnalités et Architecture

- `fonctionnalités.md` : Spécifications détaillées v1
- `fonctionnalités_v2.md` : Évolutions v2
- `fonctionnalités_v3.md` : Version finale complète
- `multi_dashboard_system.md` : Système multi-rôles
- `navigation_structure.md` : Structure de navigation

### Système d'Authentification

- `authentication_system.md` : Système d'auth et sessions

### Gestion des Modifications

- `changelog.md` : Journal des changements
- `changements.md` : Modifications détaillées
- `modification_annonces.md` : Évolutions des annonces

### Debug et Développement

- `debug_console_guide.md` : Guide de la console de debug
- `debug_quick_start.md` : Guide de démarrage rapide
- `comprehension_ia.md` : Compréhension IA du projet
- `Compréhension_v1.md` : Première analyse du projet

---

## 🎯 Comment Utiliser ces Documentations

### Pour le Développement API

1. Consultez `api_documentation.md` pour comprendre les endpoints
2. Référez-vous à `controllers_documentation.md` pour modifier la logique
3. Utilisez les patterns identifiés pour créer de nouveaux endpoints

### Pour le Développement Frontend

1. Consultez `templates_documentation.md` pour la structure des vues
2. Utilisez les patterns CSS/JS réutilisables
3. Respectez les contraintes d'intégration CSS dans Twig

### Pour la Maintenance

1. `controllers_documentation.md` : Modifier la logique métier
2. `templates_documentation.md` : Modifier l'interface utilisateur
3. `api_documentation.md` : Comprendre les flux de données

### Pour l'Intégration Android

1. `api_documentation.md` : Tous les endpoints disponibles
2. `authentication_system.md` : Gestion des sessions
3. Exemples de réponses JSON pour chaque endpoint

---

## 🔧 Maintenance de la Documentation

### Mise à Jour Requise Lors de :

- **Nouveaux endpoints API** → Mettre à jour `api_documentation.md`
- **Nouveaux contrôleurs** → Mettre à jour `controllers_documentation.md`
- **Nouveaux templates** → Mettre à jour `templates_documentation.md`
- **Nouvelles fonctionnalités** → Mettre à jour `fonctionnalités_v3.md`

### Principes de Documentation

1. **Éviter les répétitions** : Utiliser les documentations unifiantes
2. **Patterns communs** : Identifier et réutiliser les éléments similaires
3. **Exemples concrets** : Fournir des exemples de code/JSON
4. **Mise à jour continue** : Maintenir la documentation à jour

---

## 📞 Contexte du Projet

**Projet** : OMNIOWL (EcoDeli) - Plateforme de livraisons écologiques  
**Framework** : Symfony 7.0 avec API REST  
**Frontend** : Templates Twig avec CSS intégré  
**Mobile** : Application Android (consomme l'API)  
**Base de données** : Doctrine ORM

**Contraintes spéciales** :

- Pas de gestion de permissions (seulement sessions PHP)
- Toutes communications BDD via API uniquement
- CSS intégré dans fichiers Twig (pas de fichiers séparés)
- Logs JavaScript obligatoires pour debug
- Focus développement : rôles Prestataire et Livreur
