# Changelog

## [Unreleased]

### Added

- Initial setup of the REST API development plan
- Analysis of existing entity structure and controllers
- Planning API endpoints based on user types (Particulier, Prestataire, Livreur, Commercant, Admin)
- Created REST API controllers:
     - `UserApiController.php` for user management
     - `AnnoncesApiController.php` for announcements management
     - `LivraisonsApiController.php` for deliveries management
     - `ApiDocController.php` as API entry point with documentation
- Added serialization groups to entities:
     - `COMPTE.php` - Added user:read and user:write groups
     - `ANNONCES.php` - Added annonce:read and annonce:write groups
     - `ANNONCESLIVRAISONS.php` - Added annonce:read and annonce:write groups
     - `LIVRAISONS.php` - Added livraison:read and livraison:write groups
- Created API documentation in `docs/api_documentation.md`
- Created comprehensive JWT implementation plan in `changements.md`:
     - Detailed steps for migrating from session-based to JWT-based authentication
     - Configuration examples for LexikJWTAuthenticationBundle
     - Entity updates needed to implement UserInterface
     - New JWT authentication controller structure
     - Front-end adaptation guidelines
     - Security considerations and best practices
     - Phased transition approach

### Fixed

- Implemented proper data handling in `UserApiController.php`:
     - Added validation and field processing in user creation endpoint
     - Added validation and selective field updates in user update endpoint
- Implemented detailed data handling in `AnnoncesApiController.php`:
     - Implemented full announcement creation flow with validation
     - Added proper relationship handling between entities
     - Added error handling with appropriate HTTP status codes
- Implemented data handling in `LivraisonsApiController.php`:
     - Added validation and complete entity creation in create method
     - Updated fields handling in updateStatus method to match the entity structure
     - Added proper error handling with appropriate HTTP status codes
