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
- Implemented a complete JavaScript console and notification system:
     - Created `system.js` with EcoDeliConsole and EcoDeliNotifications modules
     - Added custom in-app console with multiple logging levels (info, success, warning, error)
     - Added structured data logging capabilities for detailed debugging
     - Implemented notification system with different types (loading, success, error, info)
     - Added notification queue management to avoid UI overload
     - Implemented status transitions for notifications (e.g., loading → success/error)
     - Added keyboard shortcut (Ctrl+`) for toggling the console
     - Created demo file (`demo-system.js`) to showcase functionality
     - Added comprehensive documentation in `docs/console-notifications-usage.md`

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
- Fixed script loading issues in console and notification system:
     - Added protection against multiple declarations of EcoDeliConsole and EcoDeliNotifications
     - Added checks to prevent duplicate initialization of DOM elements
     - Implemented graceful handling of script being loaded twice
- Fixed login functionality:
     - Enhanced JavaScript for form submission with better error handling
     - Added console logging for authentication process debugging
     - Integrated notifications system for improved user feedback during login
     - Fixed API path usage and response processing
- Fixed session handling in login flow:
     - Added detection of page origin (referrer) for login page
     - Implemented session refresh mechanism when coming from another page
     - Used sessionStorage to prevent infinite refresh loops
- Improved API documentation:
     - Added complete documentation for authentication endpoints
     - Included request/response examples for all authentication operations
     - Updated descriptions for role request functionality
- Revamped login system for improved reliability:
     - Changed from AJAX-based login to traditional form submission
     - Added dedicated login_process route in HomeController
     - Integrated form validation and error handling on server side
     - Maintained visual feedback using EcoDeliNotifications system
- Enhanced notification system with flash messages:
     - Integrated Symfony flash messages with EcoDeliNotifications
     - Added global message handler in base.html.twig
     - Added notifications for authentication success/failure
     - Preserved notification experience during page transitions
