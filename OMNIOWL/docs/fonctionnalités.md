# Fonctionnalités EcoDeli - Documentation Complète

## Vue d'ensemble

EcoDeli est une plateforme de crowdshipping (livraisons collaboratives) développée avec Symfony. Elle permet à différents types d'utilisateurs (Particulier, Livreur, Prestataire, Commerçant, Admin) de créer et gérer des annonces de services liés aux livraisons et prestations.

## Changements Effectués Récemment

### 1. Mise à jour du système d'authentification

- **HomeController** : Amélioration du processus de connexion avec redirection vers le tableau de bord de sélection
- **DashboardController** : Création d'un nouveau contrôleur pour gérer les différents tableaux de bord
- **Gestion des sessions** : Stockage des informations utilisateur en session pour l'accès aux dashboards

### 2. Développement des dashboards Symfony

- **Dashboard de sélection** : Interface pour choisir le type de dashboard selon les permissions
- **Dashboard Particulier** : Interface complète avec gestion de profil
- **Dashboards basiques** : Livreur, Prestataire, Commerçant, Admin (interfaces de base créées)

### 3. Amélioration des APIs

- **ColisApiController** : API complète avec logging automatique des opérations CUD
- **LieuxApiController** : API complète avec logging automatique des opérations CUD
- **AnnoncesController** : Contrôleur web pour la gestion des annonces avec interfaces utilisateur

### 4. Système de logging

- **ApiLoggerService** : Service automatique de logging de toutes les opérations de création/modification/suppression
- **Intégration** : Tous les contrôleurs d'API utilisent maintenant le logging automatique

---

## Fonctionnalités Actuelles par Module

### 🔐 Authentification et Comptes Utilisateur

#### Interface Web

- **Page de connexion** : `/connexion`

     - Formulaire de connexion avec email/mot de passe
     - Gestion des erreurs et messages flash
     - Redirection automatique vers le dashboard approprié

- **Déconnexion** : `/logout`
     - Nettoyage complet de la session
     - Message de confirmation
     - Redirection vers la page d'accueil

#### API Endpoints

- **POST** `/api/auth/login`

     - Authentification par email/mot de passe
     - Retour des informations utilisateur avec types disponibles
     - Gestion des erreurs d'authentification

- **GET** `/api/users` - Liste tous les utilisateurs
- **GET** `/api/users/{id}` - Détails d'un utilisateur spécifique
- **GET** `/api/users/{id}/profile` - Profil détaillé avec données PARTICULIER
- **POST** `/api/users` - Création d'un nouveau compte
- **PUT** `/api/users/{id}` - Mise à jour d'un utilisateur
- **DELETE** `/api/users/{id}` - Suppression d'un utilisateur

### 🏠 Dashboards Multi-Types

#### Dashboard de Sélection (`/dashboard/selection`)

- **Détection automatique** des types d'utilisateur disponibles
- **Interface moderne** avec cartes pour chaque type
- **Navigation fluide** vers le dashboard approprié
- **Responsive design** pour tous les appareils

#### Dashboard Particulier (`/dashboard/particulier`)

- **Gestion de profil complète** :
     - Modification email, nom, prénom, date de naissance
     - Ajout ville habituelle et code postal
     - Validation côté client et serveur
     - Mise à jour en temps réel via AJAX
- **Statistiques utilisateur** : Membre depuis X jours
- **Interface moderne** avec animations et design responsive
- **Cartes d'actions rapides** pour futures fonctionnalités

#### Autres Dashboards

- **Dashboard Livreur** (`/dashboard/livreur`) - Interface de base créée
- **Dashboard Prestataire** (`/dashboard/prestataire`) - Interface de base créée
- **Dashboard Commerçant** (`/dashboard/commercant`) - Interface de base créée
- **Dashboard Admin** (`/dashboard/admin`) - Interface de base créée

### 📢 Gestion des Annonces

#### Interface Web

- **Liste des annonces** (`/annonces/`)

     - Affichage des annonces de l'utilisateur connecté
     - Tri par date de création (plus récent en premier)
     - Interface responsive avec détails complets

- **Création d'annonces** (`/annonces/nouvelle`)

     - **Interface unifiée** pour créer 3 types d'annonces :
          - **Annonces de Livraison** : Transport de colis entre deux lieux
          - **Annonces de Prestation** : Services à effectuer dans un lieu
          - **Annonces de Trajet** : Partage de trajets entre deux lieux
     - **Formulaires dynamiques** qui s'adaptent selon le type sélectionné
     - **Chargement automatique** des lieux et colis de l'utilisateur en priorité
     - **Validation complète** côté client et serveur
     - **Soumission AJAX** avec retours en temps réel

- **Détails d'annonce** (`/annonces/{id}`)
     - Affichage complet des informations d'une annonce
     - Détection automatique du type d'annonce
     - Actions disponibles (modification, suppression)

#### Création d'Annonces par Type

**Annonces de Livraison** (`POST /annonces/nouvelle/livraison`)

- Champs requis : titre, description, prix, date début, lieu départ, lieu arrivée, colis
- Création automatique des entités ANNONCES et ANNONCESLIVRAISONS liées
- Logging automatique de la création

**Annonces de Prestation** (`POST /annonces/nouvelle/prestation`)

- Champs requis : titre, description, prix, date début, lieu, type de prestation
- Création automatique des entités ANNONCES et ANNONCESPRESTATAIRE liées
- Gestion des types de prestation prédéfinis

**Annonces de Trajet** (`POST /annonces/nouvelle/trajet`)

- Champs requis : titre, description, prix, date début, lieu départ, lieu arrivée
- Création automatique des entités ANNONCES et ANNONCESTRAJETS liées
- Calcul automatique du trajet entre les points

#### API Endpoints Annonces

- **GET** `/api/annonces` - Liste toutes les annonces
- **GET** `/api/annonces/livraisons` - Annonces de livraison uniquement
- **GET** `/api/annonces/prestataires` - Annonces de prestation uniquement
- **GET** `/api/annonces/trajets` - Annonces de trajet uniquement
- **POST** `/api/annonces/livraisons` - Création d'annonce de livraison
- **POST** `/api/annonces/prestataires` - Création d'annonce de prestation
- **POST** `/api/annonces/trajets` - Création d'annonce de trajet
- **GET** `/api/annonces/{id}` - Détails d'une annonce
- **DELETE** `/api/annonces/{id}` - Suppression d'une annonce

### 📦 Gestion des Colis

#### API Endpoints Colis

- **GET** `/api/colis` - Liste des colis avec pagination
     - Support du paramètre `user_id` pour prioriser les colis de l'utilisateur
     - Pagination avec `page` et `limit`
     - Données enrichies avec description complète
- **GET** `/api/colis/{id}` - Détails d'un colis spécifique
- **POST** `/api/colis` - Création d'un nouveau colis
     - Validation complète : nom, dimensions, poids, fragilité
     - Vérification de l'utilisateur propriétaire
     - Logging automatique
- **PUT** `/api/colis/{id}` - Modification d'un colis
     - Détection des changements pour éviter les mises à jour inutiles
     - Logging des modifications
- **DELETE** `/api/colis/{id}` - Suppression d'un colis
     - Vérification des permissions (propriétaire uniquement)
     - Logging de la suppression
- **GET** `/api/colis/search` - Recherche de colis par critères

#### Fonctionnalités Colis

- **Gestion complète des dimensions** : longueur, largeur, hauteur
- **Gestion du poids** avec validation positive
- **Statut fragile** : boolean pour les colis délicats
- **Métadonnées** : couleur principale, matériau, informations additionnelles
- **Propriétaire** : association avec l'utilisateur créateur
- **Description automatique** : génération d'un résumé (nom, poids, fragilité)

### 📍 Gestion des Lieux Connus

#### API Endpoints Lieux

- **GET** `/api/lieux` - Liste des lieux avec pagination
     - Support du paramètre `user_id` pour prioriser les lieux de l'utilisateur
     - Pagination avec `page` et `limit`
     - Adresse complète formatée automatiquement
- **GET** `/api/lieux/{id}` - Détails d'un lieu spécifique
- **POST** `/api/lieux` - Création d'un nouveau lieu
     - Validation complète : pays, région, ville, rue, numéro, code postal
     - Validation du code postal français (5 chiffres)
     - Validation du numéro de rue (nombre positif)
     - Logging automatique
- **PUT** `/api/lieux/{id}` - Modification d'un lieu
     - Détection des changements
     - Validation des nouvelles données
     - Logging des modifications
- **DELETE** `/api/lieux/{id}` - Suppression d'un lieu
     - Vérification des permissions (propriétaire uniquement)
     - Logging de la suppression
- **GET** `/api/lieux/search` - Recherche de lieux par critères

#### Fonctionnalités Lieux

- **Adresse complète** : pays, région, ville, nom de rue, numéro de rue
- **Code postal** avec validation française (5 chiffres)
- **Description optionnelle** pour informations complémentaires
- **Propriétaire** : association avec l'utilisateur créateur
- **Formatage automatique** : génération d'adresse complète lisible

### 📊 Système de Logging et Traçabilité

#### ApiLoggerService

Service automatique intégré dans toutes les opérations CUD (Create, Update, Delete) :

- **Logging automatique** de toutes les créations d'entités
     - Type d'entité, ID, utilisateur, données créées
- **Logging automatique** de toutes les modifications
     - Comparaison avant/après avec détection des changements
     - Stockage des anciennes et nouvelles valeurs
- **Logging automatique** de toutes les suppressions

     - Sauvegarde des données supprimées pour audit

- **Entités loggées** : USERS, COLIS, LIEUXCONNU, ANNONCES, ANNONCES_LIVRAISONS
- **Stockage en base** dans l'entité LOGS via Doctrine ORM
- **Traçabilité complète** : qui, quoi, quand, comment

### 🎨 Interface Utilisateur et UX

#### Design System

- **Thème cohérent** : Dégradés bleus (#667eea to #764ba2)
- **Responsive design** : Support mobile, tablette, desktop
- **Animations CSS** : Transitions fluides et hover effects
- **Typographie moderne** : Police optimisée pour la lisibilité

#### Composants Réutilisables

- **Cartes d'interface** standardisées pour tous les dashboards
- **Formulaires** avec validation temps réel et retours visuels
- **Messages flash** pour les notifications utilisateur
- **Boutons d'action** avec états de chargement
- **Navigation** cohérente entre les différentes sections

#### Technologies Frontend

- **Twig** : Moteur de templates Symfony
- **CSS3** : Animations et responsive design
- **JavaScript Vanilla** : AJAX et interactions dynamiques
- **Font Awesome** : Icônes vectorielles
- **Flexbox/Grid** : Layout moderne et flexible

---

## Structure Technique

### Architecture MVC Symfony

- **Contrôleurs** : Séparation entre logique web et API
- **Entités Doctrine** : ORM pour la persistance des données
- **Services** : ApiLoggerService pour la logique métier transversale
- **Templates Twig** : Rendu des vues avec héritage et composants
- **Repositories** : Requêtes personnalisées et optimisées

### Sécurité

- **Sessions** : Gestion sécurisée des sessions utilisateur
- **Validation** : Côté serveur pour toutes les entrées utilisateur
- **Hachage des mots de passe** : bcrypt pour le stockage sécurisé
- **Vérification des permissions** : Contrôle d'accès par propriétaire

### Performance

- **Pagination** : Limitation des résultats API pour les performances
- **Requêtes optimisées** : QueryBuilder avec jointures efficaces
- **Caching des sessions** : Éviter les requêtes redondantes
- **Détection des changements** : Éviter les updates inutiles

---

## Prochaines Évolutions Possibles

### Fonctionnalités à Développer

1. **Système de recherche avancé** pour les annonces
2. **Notifications en temps réel** entre utilisateurs
3. **Système de notation et avis** utilisateurs
4. **Géolocalisation** et calcul de distances
5. **Paiements intégrés** via Stripe (ID déjà présent)
6. **Messagerie** entre utilisateurs
7. **Gestion des commandes** et livraisons
8. **Tableau de bord admin** complet

### Améliorations Techniques

1. **API REST complète** pour application mobile
2. **Tests unitaires et fonctionnels**
3. **Documentation API** automatique (Swagger)
4. **Monitoring** et métriques de performance
5. **Déploiement automatisé** CI/CD
6. **Backup** et récupération de données

---

## Résumé des Capacités Actuelles

### ✅ Fonctionnalités Opérationnelles

- Authentification complète avec sessions
- 5 types de dashboards (sélection + 4 types utilisateur)
- Gestion complète des annonces (3 types : livraison, prestation, trajet)
- API REST complète pour colis avec CRUD + recherche
- API REST complète pour lieux avec CRUD + recherche
- API REST complète pour utilisateurs avec gestion de profil
- Interface web responsive et moderne
- Système de logging automatique complet
- Validation de données côté client et serveur

### 🔄 En Cours de Développement

- Dashboards spécialisés (Livreur, Prestataire, Commerçant, Admin)
- Fonctionnalités avancées des annonces (recherche, filtres)
- Interface d'administration complète

### 🚀 Prêt pour Extension

- Architecture modulaire permettant l'ajout facile de nouvelles fonctionnalités
- APIs prêtes pour intégration d'applications tierces
- Système de logging prêt pour audit et analytics
- Base de données optimisée pour montée en charge
