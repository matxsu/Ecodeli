# Changelog

## [Unreleased]

### Added

- **Debug Console System**: Advanced debugging and testing tool
  - Interactive JavaScript console for API testing and debugging
  - Built-in commands: `testAPI()`, `testLogin()`, `testUsers()`, `testAnnonces()`
  - Session management tools: `showSession()`, `clearSession()`
  - Real-time error reporting with color-coded messages
  - Keyboard shortcuts (Ctrl+Shift+D) and floating UI
  - Comprehensive documentation and quick start guide

### Fixed

- **Authentication API Issues**: Resolved 401 Unauthorized errors
  - Fixed `AuthApiController` password verification logic
  - Improved error handling for missing database relationships
  - Added robust fallback for user type detection when relations are missing
  - Fixed multi-type user support (particulier + livreur combinations)
  - Cleaned up temporary debug code after successful resolution
- **Enhanced Navigation System**: Improved login page structure and navigation
  - Separated login functionality to dedicated page (`/connexion`)
  - Updated header navigation to link to dedicated login page
  - Improved error handling with proper redirections to login page
  - Enhanced user experience with clean URL structure
- **Multi-Dashboard System**: Complete multi-dashboard system with type-specific interfaces
  - Support for multiple user types per account (particulier + livreur + prestataire, etc.)
  - Dashboard selection page (`/assets/pages/dashboard_selection.html`) with dynamic type detection
  - Individual themed dashboard pages for each user type:
    - Particulier dashboard (blue theme) - `/assets/pages/login_particulier_success.html`
    - Livreur dashboard (green theme) - `/assets/pages/login_livreur_success.html`
    - Prestataire dashboard (orange theme) - `/assets/pages/login_prestataire_success.html`
    - Commerçant dashboard (purple theme) - `/assets/pages/login_commercant_success.html`
    - Admin dashboard (dark theme) - `/assets/pages/login_admin_success.html`
  - JavaScript-powered dashboard selection with sessionStorage integration
- **Authentication System**: Complete authentication system with API and frontend integration
  - `AuthApiController.php` - Enhanced API controller returning all available user types
  - Login endpoint `/api/auth/login` supporting email/password authentication
  - Multi-type user detection (users can have multiple roles simultaneously)
  - Session management for storing user data after successful login
- **Dedicated Login Page**: Dedicated login page with modern design
  - Route `/connexion` for clean URL structure
  - Professional responsive design with gradient background
  - Flash message system for error/success notifications
  - Client-side and server-side validation
  - Integration with header navigation button
- **Login Processing**: Enhanced login workflow in `HomeController`
  - API communication for authentication
  - Session storage of user information with multiple types support
  - Dashboard redirection system with intermediate loading page
  - Error handling with user feedback
- **Dashboard Redirect System**: Seamless data transfer between server and client
  - `dashboard_redirect` route for secure data transfer
  - Twig template for sessionStorage population
  - Smooth user experience with loading animation
- Updated API documentation with authentication endpoints
- **Documentation Complète**: Documentation technique détaillée du système
  - `authentication_system.md` - Guide du système d'authentification
  - `multi_dashboard_system.md` - Documentation du système de dashboards multiples
  - `testing_guide.md` - Guide de test avec comptes et scénarios de validation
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
