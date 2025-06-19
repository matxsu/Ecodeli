# CHANGELOG - EcoDeli Platform

## [Unreleased] - En cours de développement

### 🐛 Fix - Migration Architecture API-First

**Date :** Janvier 2025  
**Problème identifié :** Certains contrôleurs utilisent encore Doctrine directement au lieu de l'API

#### Contrôleurs à corriger :

- `AnnoncesController::list()` - Ligne 37-44 : Utilise EntityManager et Repository directement
- Templates dashboard qui pourraient dépendre de données non-API

#### Actions prévues :

- Migrer `AnnoncesController::list()` vers l'API
- Vérifier les dashboards particulier et prestataire
- Assurer la cohérence totale de l'architecture API-first

---

## [v3.0] - Architecture API-First

### ✨ Nouvelles fonctionnalités

- Architecture API-first complète implementée
- Service `ApiLoggerService` pour traçabilité automatique
- Dashboards spécialisés par type d'utilisateur
- Système multi-rôles flexible

### 🏗️ Architecture

- Tous les contrôleurs web utilisent exclusivement les APIs
- Doctrine ORM réservé aux contrôleurs API uniquement
- Logging automatique de toutes les opérations CUD
- Format de réponse API standardisé

### 🚀 Améliorations

- Gestion complète des annonces (livraisons, prestations, trajets)
- API endpoints pour tous les types de données
- Validation et sécurité renforcées
- Performance optimisée avec pagination

---

## Versions antérieures

_Documentation des versions précédentes à compléter_
