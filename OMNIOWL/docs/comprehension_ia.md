# Compréhension IA du Projet OMNIOWL

## 📋 Vue d'ensemble du projet

**OMNIOWL** (également appelé "EcoDeli" dans l'interface) est une plateforme de gestion de services de livraisons et prestations développée avec **Symfony 7.0**. C'est un projet annuel ESGI qui implémente un système multi-rôles permettant de gérer différents types d'utilisateurs et leurs interactions autour de services de livraison.

---

## 🏗️ Architecture Technique

### Framework et Technologies

- **Framework** : Symfony 7.0
- **Langage** : PHP 8.2+
- **Base de données** : Doctrine ORM avec MySQL/MariaDB
- **Templates** : Twig
- **Architecture** : MVC avec API REST interne
- **Gestion des assets** : Symfony Asset Mapper

### Structure des dossiers principaux

```
src/
├── Controller/     # Contrôleurs web et API
├── Entity/         # Entités Doctrine (modèle de données)
├── Repository/     # Repositories pour l'accès aux données
├── Service/        # Services métier
├── Form/           # Formulaires Symfony
├── Security/       # Composants de sécurité
├── Enum/           # Énumérations
└── Command/        # Commandes console

templates/
├── base.html.twig  # Template de base
├── dashboard/      # Templates des tableaux de bord
├── annonces/       # Templates de gestion des annonces
├── auth/           # Templates d'authentification
└── includes/       # Composants réutilisables
```

---

## 👥 Système Multi-Rôles

### Architecture des Utilisateurs

Le système utilise une **entité centrale `COMPTE`** avec des relations `OneToOne` vers différents types d'utilisateurs :

```php
COMPTE (utilisateur principal)
├── PARTICULIER    # Utilisateur standard
├── LIVREUR        # Livreur de colis
├── PRESTATAIRE    # Prestataire de services
├── COMMERCANT     # Commerçant
└── ADMIN          # Administrateur
```

### Rôles et Fonctionnalités

1. **PARTICULIER**

      - Création et gestion d'annonces
      - Consultation des services
      - Gestion du profil personnel

2. **LIVREUR**

      - Visualisation des annonces de livraison
      - Gestion des trajets et livraisons
      - Système de notation

3. **PRESTATAIRE**

      - Gestion des annonces de prestations
      - Acceptation/refus des demandes
      - Portfolio de services

4. **COMMERCANT**

      - Gestion des informations d'entreprise
      - Services commerciaux
      - Gestion SIREN/SIRET

5. **ADMIN**
      - Administration des utilisateurs
      - Gestion des types de prestations
      - Supervision générale

---

## 📢 Système d'Annonces

### Types d'Annonces

Le système gère **3 types d'annonces** via l'entité principale `ANNONCES` :

1. **ANNONCESLIVRAISONS** - Demandes de livraison de colis
2. **ANNONCESPRESTATAIRE** - Demandes de services/prestations
3. **ANNONCESTRAJETS** - Offres/demandes de covoiturage

### Statuts des Annonces

```php
enum StatutAnnonce {
    ACTIVE = 'active'
    SUPPRIMEE = 'supprimee'
    ARCHIVEE = 'archivee'
    EN_ATTENTE = 'en_attente'
    ACCEPTEE = 'acceptee'
}
```

### Fonctionnalités

- Création d'annonces avec formulaires dédiés
- Système de géolocalisation avec `LIEUXCONNU`
- Gestion des prix et intervalles temporels
- Workflow de validation et acceptation

---

## 🔧 Architecture API

### Pattern API-First

Le projet utilise une **architecture API-first** où :

- Les contrôleurs web appellent les contrôleurs API internes
- Communication via `$this->forward()` entre contrôleurs
- Réponses JSON standardisées

### Contrôleurs API Principaux

- `UserApiController` - Gestion des utilisateurs (CRUD complet)
- `AnnoncesApiController` - Gestion des annonces
- `LieuxApiController` - Gestion des lieux
- `ColisApiController` - Gestion des colis
- `TypesPrestationApiController` - Types de prestations
- `AuthApiController` - Authentification

### Format de Réponse Standard

```json
{
    "status": "success|error",
    "message": "Message descriptif",
    "data": { ... },
    "pagination": { ... }
}
```

---

## 🎯 Système de Dashboard Multi-Types

### Sélection Dynamique

Le système implémente un **sélecteur de dashboard** intelligent :

1. **Route `/dashboard/selection`** - Page de sélection des rôles disponibles
2. **Détection automatique** des rôles actifs de l'utilisateur
3. **Dashboards spécialisés** pour chaque type d'utilisateur

### Dashboards Disponibles

- `/dashboard/particulier` - Dashboard utilisateur standard
- `/dashboard/livreur` - Interface livreur
- `/dashboard/prestataire` - Interface prestataire
- `/dashboard/commercant` - Interface commercant
- `/dashboard/admin` - Interface administration

---

## 📊 Système de Logging et Traçabilité

### Service ApiLoggerService

Le projet intègre un **système de logging complet** via `ApiLoggerService` :

```php
- logCreate()    # Traçage des créations
- logUpdate()    # Traçage des modifications
- logDelete()    # Traçage des suppressions
- sanitizeData() # Protection des données sensibles
```

### Entité LOGS

Toutes les actions sont tracées dans l'entité `LOGS` avec :

- Timestamp, type d'action, type d'entité
- Données avant/après modification
- Informations de session (IP, User-Agent)
- Description automatique des actions

---

## 🔐 Système d'Authentification

### Gestion des Sessions

- Authentification via API interne (`/api/auth/login`)
- Stockage en session Symfony des données utilisateur
- Redirection intelligente selon les rôles disponibles

### Sécurité

- Hachage des mots de passe
- Protection des données sensibles dans les logs
- Validation des droits d'accès par dashboard

---

## 📦 Gestion des Entités Métier

### Entités Principales

1. **COMPTE** - Utilisateur central
2. **ANNONCES** - Annonces principales
3. **LIEUXCONNU** - Gestion des lieux
4. **COLIS** - Informations des colis
5. **LIVRAISONS** - Détails des livraisons
6. **PRESTATIONS** - Types de prestations
7. **TRAJETS** - Gestion des trajets

### Relations Complexes

- Relations One-to-One entre COMPTE et rôles spécialisés
- Relations Many-to-One pour les annonces
- Système de contraintes avec `@JoinColumn`

---

## 🎨 Interface Utilisateur

### Framework Frontend

- **Twig** pour le templating
- **Bootstrap** pour le design responsive
- **JavaScript** vanilla pour les interactions
- **Stimulus** pour les composants dynamiques

### Composants Réutilisables

- `includes/header.html.twig` - En-tête commun
- `includes/button.html.twig` - Boutons standardisés
- Console de débogage intégrée

### Templates Principaux

- `base.html.twig` - Template de base avec styles globaux
- Templates de dashboard spécialisés par rôle
- Formulaires de création/édition d'annonces
- Interfaces de gestion utilisateur (admin)

---

## 🔄 Workflow Applicatif

### Processus Utilisateur Type

1. **Connexion** → Authentification via API
2. **Sélection Dashboard** → Choix du rôle actif
3. **Navigation** → Interface spécialisée selon le rôle
4. **Actions** → CRUD via API avec logging automatique
5. **Traçabilité** → Toutes les actions sont loggées

### Gestion Multi-Rôles

- Un utilisateur peut avoir **plusieurs rôles simultanément**
- **Statuts actifs/inactifs** pour chaque rôle
- **Changement de contexte** via le sélecteur de dashboard

---

## 📈 Points Forts du Projet

1. **Architecture Solide** - Symfony 7.0 avec bonnes pratiques
2. **Système Multi-Rôles Flexible** - Gestion complexe des utilisateurs
3. **API-First** - Architecture découplée et réutilisable
4. **Logging Complet** - Traçabilité totale des actions
5. **Interface Adaptative** - Dashboards spécialisés par métier
6. **Sécurité** - Protection des données et authentification robuste

---

## 🚀 Technologies et Dépendances

### Principales Dépendances

- `symfony/framework-bundle: 7.0.*`
- `doctrine/orm: ^3.3`
- `symfony/security-bundle: 7.0.*`
- `symfony/serializer: 7.0.*`
- `symfony/http-client: 7.0.*`
- `symfony/twig-bundle: 7.0.*`

### Outils de Développement

- Symfony Maker Bundle
- Web Profiler Bundle
- Debug Bundle
- PHPUnit pour les tests

---

## 📝 Conclusion

OMNIOWL est un **projet mature et bien architecturé** qui démontre une excellente maîtrise de Symfony et des bonnes pratiques de développement. Le système multi-rôles, l'architecture API-first et le système de logging font de ce projet une base solide pour une application de gestion de services en production.

La complexité du système de dashboards adaptatifs et la gestion fine des permissions montrent une approche professionnelle du développement web moderne.

---

_Analyse générée automatiquement par IA - Basée sur l'examen du code source complet_
