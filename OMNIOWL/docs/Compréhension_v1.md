# 📋 Compréhension du Projet EcoDeli v1

_Document de synthèse - Version 1_  
_Date : Janvier 2025_

---

## 🎯 Vue d'ensemble du Projet

**EcoDeli** est une plateforme de **crowdshipping** (livraison participative) développée pour la société fictive EcoDeli. La plateforme connecte différents acteurs pour optimiser les livraisons, prestations de services et trajets partagés, en intégrant des services diversifiés au-delà de la simple livraison.

### Concept Principal

- **Crowdshipping** : Utilisation de particuliers pour effectuer des livraisons
- **Services étendus** : Prestations variées (plomberie, jardinage, promenade de chiens, etc.)
- **Trajets partagés** : Covoiturage et transport de personnes
- **Écosystème complet** : De la demande à la réalisation avec traçabilité complète

---

## 🏗️ Architecture Technique

### Architecture API-First (v3)

- **Principe fondamental** : Tous les contrôleurs web utilisent exclusivement les APIs
- **Doctrine ORM** : Réservé uniquement aux contrôleurs API
- **Cohérence des données** : Garantie par l'API centralisée
- **Traçabilité complète** : Via le service `ApiLoggerService`

### Stack Technique

- **Backend** : Symfony 6+ avec Doctrine ORM
- **Base de données** : MySQL/MariaDB
- **API** : RESTful avec format JSON standardisé
- **Déploiement** : Debian + NGINX dans `/var/www/GIT/Projet-Annuel-ESGI2`
- **Permissions système** : `user-00:www-data` avec droits `775`

### Logging et Audit (ApiLoggerService)

- **Logging automatique** de toutes les opérations CUD (Create, Update, Delete)
- **Entité LOGS** complète avec :
  - Type d'action (CREATE/UPDATE/DELETE)
  - Type et ID de l'entité modifiée
  - Données avant/après modification (JSON)
  - Utilisateur, IP, User-Agent, timestamp
  - Description automatique de l'action
- **Masquage automatique** des données sensibles (mots de passe, tokens)

---

## 👥 Système Multi-Rôles Utilisateur

### Entité Centrale : COMPTE

Une entité `COMPTE` unique peut avoir **plusieurs rôles simultanément** via des relations OneToOne :

```
COMPTE (entité centrale)
├── PARTICULIER (rôle de base)
├── LIVREUR (avec vérification permis)
├── PRESTATAIRE (services professionnels)
├── COMMERCANT (sociétés uniquement)
└── ADMIN (accès complet)
```

### Règles de Rôles

- ✅ **Particulier + Livreur + Prestataire** : Possible simultanément
- ✅ **ADMIN** : Peut avoir tous les rôles (roi du système)
- ❌ **Commerçant** : Exclusif, ne peut pas faire livraison/prestation (compte société)
- 🔄 **Évolution future** : Possibilité de basculer entre rôles dans la même session

### Authentification Actuelle

- **Session Symfony** : `session->has('user_id')`
- **Permissions** : Pas encore implémentées (focus développement fonctionnel)
- **Futur** : Middleware de vérification des rôles à développer

---

## 📋 Système d'Annonces

### Architecture des Annonces

**Entité parent** `ANNONCES` avec **entités spécialisées** :

1. **ANNONCESLIVRAISONS** - Transport de colis

   - Lieu départ/arrivée
   - Colis associé (dimensions, poids, fragilité)
   - Prix et créneaux horaires

2. **ANNONCESPRESTATAIRE** - Services professionnels

   - Type de prestation (plomberie, jardinage, etc.)
   - Lieu d'intervention
   - Durée estimée et prix

3. **ANNONCESTRAJETS** - Transport de personnes
   - Covoiturage/transport
   - Nombre de places disponibles
   - Itinéraire et horaires

### Statuts des Annonces

- `ACTIVE` : Annonce publiée et disponible
- `INACTIVE` : Annonce désactivée temporairement
- `ACCEPTEE` : Prestataire/livreur accepté
- `TERMINEE` : Service réalisé

### ⚠️ Point d'Amélioration Identifié : Système d'Acceptation

**Situation actuelle** : Acceptation directe par le prestataire/livreur

**Évolution souhaitée** :

1. **Proposition** : Prestataires/livreurs se proposent sur l'annonce
2. **Sélection** : Le particulier voit les profils proposés
3. **Validation** : Le particulier peut accepter/refuser chaque profil
4. **Confirmation** : Attribution finale du service

---

## 🎮 Dashboards Spécialisés

### Dashboard Particulier

- Vue générale de ses annonces créées
- Historique et statistiques personnelles
- Gestion de ses données (colis, lieux, profil)

### Dashboard Livreur

- **Annonces disponibles** : Livraisons + Trajets (permis requis)
- Mes livraisons en cours et à venir
- Statistiques de performance (revenus, notes)

### Dashboard Prestataire

- **Annonces disponibles** : Prestations selon compétences
- Planning des interventions
- Portfolio de spécialités

### Dashboard Commerçant

- Gestion des commandes clients
- Organisation des livraisons
- Chiffre d'affaires

### Dashboard Administrateur

- **Accès complet** : Gestion de tous les utilisateurs
- Supervision globale de la plateforme
- Logs système et statistiques
- Modération du contenu

---

## 🗄️ Gestion des Données Personnelles

### Mes Colis (COLIS)

- **Bibliothèque personnelle** : Colis réutilisables
- **Caractéristiques** : Nom, dimensions (H×L×l), poids, fragilité
- **Statistiques** : Nombre d'utilisations dans les annonces
- **API** : CRUD complet avec validation et logging

### Mes Lieux (LIEUXCONNU)

- **Lieux favoris** : Adresses fréquemment utilisées
- **Géolocalisation** : Pays, région, ville, rue, code postal
- **Priorisation** : Mise en avant dans les formulaires
- **Validation** : Code postal français (5 chiffres), numéro de rue positif

### Types de Prestations (TYPESPRESTATION)

- **Créés par les prestataires** : Services personnalisés
- **Informations** : Nom, description, prix de base, durée moyenne
- **Statut** : Actif/inactif
- **Réutilisation** : Partagés entre tous les prestataires

---

## 🔍 APIs et Endpoints

### Format Standard des Réponses

```json
{
  "status": "success|error",
  "message": "Message descriptif",
  "data": {},
  "pagination": {},
  "meta": {}
}
```

### Principales APIs Disponibles

- **Auth** : `/api/auth/login` - Authentification
- **Users** : `/api/users` - Gestion utilisateurs (CRUD + stats)
- **Annonces** : `/api/annonces` - Gestion complète des annonces
- **Lieux** : `/api/lieux` - Gestion des lieux avec recherche
- **Colis** : `/api/colis` et `/api/colis-personal` - Gestion des colis
- **Types Prestations** : `/api/types-prestation` - Services disponibles
- **Livraisons** : `/api/livraisons` - Suivi des livraisons

### Sécurité

- **Validation** : Stricte des types et formats
- **Autorisation** : Vérification de propriété des données
- **Sanitization** : Protection XSS et injection SQL
- **Logging** : Traçabilité complète des actions

---

## 📱 Évolutions et Intégrations Futures

### Application Mobile Android

- **Développement en cours** : Par un collègue
- **Fonctionnalités prévues** :
  - Livraisons en cours pour utilisateurs
  - Calendrier avec rendez-vous
  - Dashboard livreurs/prestataires
  - **Authentification NFC** : Validation des actions avec jeton

### Pipeline CI/CD

- **Actuel** : Synchronisation Git manuelle
- **Prévu** : GitHub Actions pour automatisation
- **Déploiement** : Pipeline automatisé vers serveur Debian

---

## 🎯 Priorités de Développement

### 1. Système d'Acceptation des Annonces (Priorité Haute)

- Interface de proposition pour prestataires/livreurs
- Panel de sélection pour les particuliers
- Gestion des statuts intermédiaires

### 2. Dashboard Administrateur (En cours)

- Interface complète de gestion
- Supervision globale
- Outils de modération

### 3. Amélioration des Dashboards Spécialisés

- Optimisation de l'affichage des annonces disponibles
- Filtres et recommandations
- Statistiques avancées

### 4. Tests et Préparation Mobile

- Tests approfondis des APIs
- Documentation pour intégration mobile
- Endpoints spécifiques mobile si nécessaire

---

## 🚀 Points Forts de l'Architecture

✅ **Flexibilité** : Système multi-rôles évolutif  
✅ **Traçabilité** : Logging automatique complet  
✅ **Cohérence** : Architecture API-first garantie  
✅ **Sécurité** : Validation et autorisation robustes  
✅ **Évolutivité** : Structure prête pour nouvelles fonctionnalités  
✅ **Performance** : Optimisations requêtes et pagination

---

## ❓ Questions et Clarifications Supplémentaires

### Questions Techniques

1. **Géolocalisation** : Y a-t-il une intégration prévue avec des APIs de cartes (Google Maps, OpenStreetMap) ?
2. **Notifications** : Système de notifications temps réel prévu (WebSockets, push notifications) ?
3. **Paiements** : Intégration Stripe déjà en place ? (je vois `id_stripe` dans COMPTE)
4. **Performance** : Y a-t-il des contraintes de charge attendues ?

### Questions Fonctionnelles

1. **Validation Livreurs** : Quel est le processus de vérification du permis de conduire ?
2. **Notes/Avis** : Système d'évaluation entre utilisateurs prévu ?
3. **Commerçants** : Gestion de catalogue de produits prévue ?
4. **Modération** : Quels outils pour l'admin pour modérer les annonces ?

---

## 🎯 Conclusion

EcoDeli est un projet ambitieux et bien structuré qui repense la livraison participative en l'étendant aux services. L'architecture API-first avec logging complet garantit une base solide pour l'évolution. Le système multi-rôles flexible permet une adaptation aux besoins variés des utilisateurs.

**L'architecture actuelle est prête pour** :

- ✅ Développement rapide de nouvelles fonctionnalités
- ✅ Intégration mobile future
- ✅ Montée en charge et performance
- ✅ Audit et conformité complète

**Prochaines étapes recommandées** :

1. Finaliser le système d'acceptation des annonces
2. Compléter le dashboard administrateur
3. Préparer l'intégration mobile
4. Mettre en place le pipeline CI/CD

Le projet a un excellent potentiel et une base technique solide ! 🚀
