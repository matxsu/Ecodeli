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

### ✨ Amélioration - Boutons de création dans les formulaires de modification

**Date :** Janvier 2025  
**Fonctionnalité ajoutée :** Possibilité de créer de nouveaux lieux et types de prestations directement depuis la page de modification d'annonce

#### Améliorations apportées :

- ✅ **Bouton "Nouveau lieu"** ajouté pour tous les champs de sélection de lieu :
  - Lieu de départ (toutes les annonces)
  - Lieu d'arrivée (livraisons)
  - Lieu de destination (trajets)
- ✅ **Bouton "Nouveau type"** déjà présent pour les prestations
- ✅ **Sélection automatique** du nouvel élément créé après ajout
- ✅ **Interface cohérente** avec la page de création d'annonces

#### Fichiers modifiés :

- `templates/annonces/edit_simple.html.twig` - Ajout des boutons et amélioration UX

#### Impact utilisateur :

- Plus besoin de quitter la modification pour créer un nouveau lieu
- Workflow plus fluide et intuitif
- Cohérence avec l'interface de création

### 🐛 Fix - Création de lieux impossible depuis la page de modification

**Date :** Janvier 2025  
**Problème identifié :** Lors de la création d'un nouveau lieu depuis la page de modification d'annonce, le lieu n'était pas créé et n'apparaissait pas dans la base de données.

#### Cause racine :

- Variable `current_user_id` mal échappée dans le JavaScript
- Twig ne pouvait pas injecter directement la variable PHP dans le JavaScript sans échappement approprié

#### Solution :

- Utilisation du filtre Twig `|json_encode|raw` pour correctement échapper la variable
- Ajout de logs de debug console pour faciliter le diagnostic

#### Fichiers modifiés :

- `templates/annonces/edit_simple.html.twig` - Correction de l'échappement de `current_user_id` et ajout de debug

#### Impact utilisateur :

- ✅ Création de lieux maintenant fonctionnelle depuis la page de modification
- ✅ Lieux correctement sauvegardés en base de données
- ✅ Sélection automatique du nouveau lieu après création
- ✅ Debug amélioré pour faciliter la maintenance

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
