# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Changed

- **Entity Relationship Modification**: Changed the relationship between `ANNONCES` and `ANNONCESPRESTATAIRE` entities
  - Modified `ANNONCESPRESTATAIRE::$annonce_parent` from `OneToOne` to `ManyToOne` relationship (unidirectional)
  - Removed the inverse relationship from `ANNONCES` entity (no more `$annoncesPrestataires` collection)
  - Updated method signatures in `ANNONCESPRESTATAIRE::setAnnonceParent()` to accept nullable `ANNONCES` parameter
  - Removed collection management methods from `ANNONCES` entity
  - Removed constructor from `ANNONCES` entity
  - Removed Doctrine Collections imports (`ArrayCollection`, `Collection`) from `ANNONCES` entity
  - Removed `inversedBy` parameter from `ANNONCESPRESTATAIRE` ManyToOne annotation

### Impact

- This change allows multiple prestataires (service providers) to be associated with a single announcement
- The relationship is now unidirectional: you can navigate from `ANNONCESPRESTATAIRE` to `ANNONCES` but not the reverse
- To count or retrieve prestataires for a specific announcement, use the `ANNONCESPRESTATAIRE` repository with the announcement ID
- Database migration will be required to implement these schema changes
