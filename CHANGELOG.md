# Changelog - Projet EcoDeli

## [Non publié] - 2024-01-XX

### Corrigé

- **Migration API-first** : `AnnoncesController::list()` utilisait encore Doctrine directement

  - Remplacement par appels API via `forward()`
  - Suppression des dépendances Doctrine inutiles (`EntityManagerInterface`, `AnnoncesRepository`)

- **Rafraîchissement des listes déroulantes** : Les nouveaux lieux et types de prestations créés via les modales n'apparaissaient pas dans les listes
  - Correction des sélecteurs CSS pour cibler tous les selects de lieux : `select[name$="lieu_depart"], select[name$="lieu_arrivee"], select[name$="lieu_destination"], select[name="lieu"]`
  - Ajout de la variable globale `currentTargetSelect` manquante dans les versions simplifiées
  - Amélioration de la logique de sélection automatique du nouvel élément créé

### Fichiers modifiés

- `src/Controller/AnnoncesController.php` - Migration API-first complète
- `templates/annonces/create_simple.html.twig` - Correction du rafraîchissement des listes
- `templates/annonces/edit_simple.html.twig` - Correction du rafraîchissement des listes
