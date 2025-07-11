# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Changed

- **Entity Relationship Modifications**: Changed multiple relationships to unidirectional `ManyToOne`

  **ANNONCESPRESTATAIRE relationship:**

  - Modified `ANNONCESPRESTATAIRE::$annonce_parent` from `OneToOne` to `ManyToOne` relationship (unidirectional)
  - Removed the inverse relationship from `ANNONCES` entity (no more `$annoncesPrestataires` collection)
  - Updated method signatures in `ANNONCESPRESTATAIRE::setAnnonceParent()` to accept nullable `ANNONCES` parameter
  - Removed collection management methods from `ANNONCES` entity
  - Removed constructor from `ANNONCES` entity
  - Removed Doctrine Collections imports (`ArrayCollection`, `Collection`) from `ANNONCES` entity
  - Removed `inversedBy` parameter from `ANNONCESPRESTATAIRE` ManyToOne annotation

  **ANNONCESLIVRAISONS relationship:**

  - Modified `ANNONCESLIVRAISONS::$annonce_parent` from `OneToOne` to `ManyToOne` relationship (unidirectional)
  - Removed the inverse relationship from `ANNONCES` entity (no more `$AnnonceLivraison` property)
  - Updated method signatures in `ANNONCESLIVRAISONS::setAnnonceParent()` to accept nullable `ANNONCES` parameter
  - Removed `getAnnonceLivraison()` and `setAnnonceLivraison()` methods from `ANNONCES` entity

  **ANNONCESTRAJETS relationship:**

  - Modified `ANNONCESTRAJETS::$annonce_parent` from `OneToOne` to `ManyToOne` relationship (unidirectional)
  - Removed the inverse relationship from `ANNONCES` entity (no more `$AnnonceTrajet` property)
  - Updated method signatures in `ANNONCESTRAJETS::setAnnonceParent()` to accept nullable `ANNONCES` parameter
  - Removed `getAnnonceTrajet()` and `setAnnonceTrajet()` methods from `ANNONCES` entity

### Impact

- These changes allow multiple prestataires, livraisons, and trajets to be associated with a single announcement
- All relationships are now unidirectional: you can navigate from child entities to `ANNONCES` but not the reverse
- To count or retrieve child entities for a specific announcement, use the respective repositories with the announcement ID:
  - `ANNONCESPRESTATAIRERepository` for prestataires
  - `ANNONCESLIVRAISONSRepository` for livraisons
  - `ANNONCESTRAJETSRepository` for trajets
- Database migration will be required to implement these schema changes
- The `ANNONCES` entity is now much cleaner with no bidirectional relationship management
