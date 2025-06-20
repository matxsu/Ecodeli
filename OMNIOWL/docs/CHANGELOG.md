# CHANGELOG - EcoDeli Platform

## [Unreleased] - En cours de développement

### 🐛 Fix - Migration Architecture API-First

**Date :** Janvier 2025  
**Problème identifié :** Certains contrôleurs utilisent encore Doctrine directement au lieu de l'API

#### Contrôleurs corrigés :

- ✅ `AnnoncesController::list()` - Migré vers l'API
- ✅ Suppression des dépendances Doctrine inutiles
- ✅ Cohérence totale de l'architecture API-first

### ✅ Fix - Problèmes de modification d'annonces

**Date :** Janvier 2025  
**Problèmes identifiés et corrigés :**

1. **Erreur "Annonce de prestataire not found"**

   - **Cause :** Les API `updatePrestataire()`, `updateLivraison()`, `updateTrajet()` attendaient l'ID de l'entité spécialisée mais recevaient l'ID de l'annonce générale
   - **Solution :** Modification de l'API `show()` pour inclure `specialized_id` et mise à jour d'`AnnoncesController` pour utiliser cet ID spécialisé
   - **Fichiers modifiés :** `AnnoncesApiController.php`, `AnnoncesController.php`

2. **Ajout de nouveaux lieux depuis les formulaires**

   - **Statut :** ✅ API fonctionnelle, JavaScript correctement configuré

3. **Ajout de nouveaux types de prestations**
   - **Statut :** ✅ API fonctionnelle, JavaScript correctement configuré

#### Approche technique :

- L'API `show()` retourne maintenant `specialized_id` pour chaque type d'annonce
- Les contrôleurs web utilisent `specialized_id` au lieu de l'ID de l'annonce générale
- Architecture propre respectant la logique métier

---

## [v3.0] - Architecture API-First

### ✨ Nouvelles fonctionnalités

- Architecture API-first complète implementée
- Service `ApiLoggerService` pour le logging automatique
- Endpoints standardisés pour toutes les entités

### 🔧 Améliorations techniques

- Séparation nette entre contrôleurs web et API
- Gestion d'erreurs unifiée
- Format de réponses standardisé

### 📊 Entités supportées

- Annonces (Prestations, Livraisons, Trajets)
- Utilisateurs et comptes
- Lieux personnalisés
- Colis personnalisés
- Types de prestations

### 🛡️ Sécurité

- Validation des permissions utilisateur
- Logging des actions sensibles
- Gestion des sessions sécurisée

---

## Versions antérieures

_Documentation des versions précédentes à compléter_
