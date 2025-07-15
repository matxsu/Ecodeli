# Documentation des Contrôleurs OMNIOWL

## Table des matières

1. [DashboardController](#dashboardcontroller)
2. [HomeController](#homecontroller)
3. [DebugController](#debugcontroller)
4. [Architecture et fonctionnalités transversales](#architecture-et-fonctionnalités-transversales)

---

## DashboardController

**Namespace** : `App\Controller\DashboardController`  
**Route de base** : `/dashboard`  
**Service utilisé** : `ApiClientService` pour toutes les requêtes HTTP vers l'API  
**Lignes de code** : 1970 (fichier très complet)

### Routes de sélection et navigation

#### `GET /dashboard/selection`

- **Nom** : `dashboard_selection`
- **Fonction** : Page de sélection du type de dashboard selon les rôles utilisateur
- **Description** : Affiche les dashboards disponibles selon les rôles de l'utilisateur avec conversion des rôles en format dashboard
- **Template** : `dashboard/selection.html.twig`
- **Sécurité** : Vérifie la session utilisateur, redirection vers login si non connecté
- **Variables** : `user`, `available_dashboards`, `available_types`, `api_response_time`, `using_http_requests`
- **Performance** : Mesure du temps de réponse API

---

### Routes Particulier

#### `GET /dashboard/particulier`

- **Nom** : `dashboard_particulier`
- **Fonction** : Dashboard principal du particulier avec événements à venir
- **Description** : Affiche les informations du particulier, statistiques et événements à venir avec type particulier
- **Template** : `dashboard/particulier.html.twig`
- **Auto-création** : Crée automatiquement l'entité particulier si manquante via API HTTP
- **Variables** : `user`, `particulier`, `member_since`, `evenements`, `stats_evenements`
- **Calculs** : Nombre de jours depuis création, statistiques temporelles (semaine/mois)

#### `GET /dashboard/particulier/nouvelle-annonce`

- **Nom** : `dashboard_particulier_nouvelle_annonce`
- **Fonction** : Formulaire de création d'annonce pour particuliers
- **Description** : Affiche le formulaire multi-types avec données nécessaires
- **Template** : `dashboard/particulier/nouvelle_annonce.html.twig`
- **Données API** : Lieux utilisateur, colis utilisateur, types de prestation
- **Variables** : `user`, `lieux`, `colis`, `types_prestation`, `using_http_requests`

#### `POST /dashboard/particulier/profile/update`

- **Nom** : `dashboard_particulier_update_profile`
- **Fonction** : Mise à jour du profil particulier via API
- **Description** : Met à jour les informations personnelles avec validation complète
- **Retour** : JsonResponse avec statut et données mises à jour
- **Validation** : Email, nom, prénom, date_naissance (obligatoires), ville_habituelle, code_postal (optionnels)
- **Performance** : Mesure du temps de réponse API affiché dans la réponse

#### `GET /dashboard/particulier/gestion`

- **Nom** : `dashboard_particulier_gestion`
- **Fonction** : Gestion des créations personnelles (lieux et colis)
- **Description** : Interface de gestion des lieux et colis créés par l'utilisateur
- **Template** : `dashboard/particulier_gestion.html.twig`
- **Données** : Lieux et colis de l'utilisateur via API
- **Variables** : `user`, `particulier`, `lieux`, `colis`, `using_http_requests`

#### `GET /dashboard/particulier/mes-annonces`

- **Nom** : `dashboard_particulier_mes_annonces`
- **Fonction** : Liste paginée des annonces du particulier
- **Description** : Affiche toutes les annonces créées par l'utilisateur avec pagination
- **Template** : `dashboard/particulier/mes_annonces.html.twig`
- **Pagination** : Support du paramètre `page` avec métadonnées pagination
- **Variables** : `user`, `annonces`, `pagination`, `current_page`, `using_http_requests`

#### `GET /dashboard/particulier/planning`

- **Nom** : `dashboard_particulier_planning`
- **Fonction** : Planning des événements du particulier
- **Description** : Vue calendaire des événements à venir avec statistiques temporelles
- **Template** : `dashboard/particulier/planning.html.twig`
- **Données** : Événements upcoming et vue hebdomadaire avec type particulier
- **Variables** : `user`, `evenements`, `stats_evenements`, `week_events`, `using_http_requests`

---

### Routes Livreur

#### `GET /dashboard/livreur`

- **Nom** : `dashboard_livreur`
- **Fonction** : Dashboard principal du livreur avec annonces livraisons ET trajets
- **Description** : Affiche les annonces disponibles (livraisons + trajets) avec filtrage côté contrôleur
- **Template** : `dashboard/livreur.html.twig`
- **Données** : Appels parallèles aux endpoints livraisons et trajets disponibles
- **Filtrage** : Séparation mes annonces/annonces disponibles avec marquage des permissions
- **Variables** : `user`, `livreur`, `annonces`, `mes_annonces`, `annonces_disponibles`, `evenements`, `stats_evenements`
- **Performance** : Mesure séparée du temps API pour annonces

#### `GET /dashboard/livreur/annonce/livraison/{id}`

- **Nom** : `dashboard_livreur_annonce_livraison_details`
- **Fonction** : Détails d'annonce de livraison avec système de proposition
- **Description** : Vue détaillée d'une annonce de livraison avec propositions du livreur
- **Template** : `dashboard/livreur_annonce_livraison_details.html.twig`
- **Paramètres** : `id` (int) - ID de l'annonce de livraison
- **Logique** : Récupération des propositions et détermination si peut proposer
- **Variables** : `user`, `livreur`, `annonce`, `ma_proposition`, `peut_proposer`

#### `GET /dashboard/livreur/annonce/trajet/{id}`

- **Nom** : `dashboard_livreur_annonce_trajet_details`
- **Fonction** : Détails d'annonce de trajet avec système de proposition
- **Description** : Vue détaillée d'une annonce de trajet avec propositions du conducteur
- **Template** : `dashboard/livreur_annonce_trajet_details.html.twig`
- **Paramètres** : `id` (int) - ID de l'annonce de trajet
- **Variables** : `user`, `livreur`, `annonce`, `ma_proposition`, `peut_proposer`

#### `POST /dashboard/annonce/livraison/{id}/propose`

- **Nom** : `dashboard_livraison_propose`
- **Fonction** : Création d'une proposition de livraison
- **Description** : Permet au livreur de proposer ses services pour une livraison
- **Retour** : JsonResponse avec résultat de la création
- **Paramètres requis** : `message`, `date_heure_proposed`, `date_heure_fin_proposed`, `lieu_arrivee_proposed_id`

#### `POST /dashboard/annonce/trajet/{id}/propose`

- **Nom** : `dashboard_trajet_propose`
- **Fonction** : Création d'une proposition de trajet
- **Description** : Permet au conducteur de proposer un trajet
- **Paramètres requis** : `message`, `date_heure_proposed`, `date_heure_fin_proposed`

---

### Routes Conducteur

#### `GET /dashboard/conducteur`

- **Nom** : `dashboard_conducteur`
- **Fonction** : Dashboard principal du conducteur (trajets uniquement)
- **Description** : Affiche les annonces de trajet disponibles avec filtrage
- **Template** : `dashboard/conducteur.html.twig`
- **Données** : Annonces trajets disponibles via API
- **Variables** : `user`, `conducteur`, `annonces`, `mes_annonces`, `annonces_disponibles`

---

### Routes Prestataire

#### `GET /dashboard/prestataire`

- **Nom** : `dashboard_prestataire`
- **Fonction** : Dashboard principal du prestataire avec événements
- **Description** : Affiche les annonces de prestation disponibles et événements à venir
- **Template** : `dashboard/prestataire.html.twig`
- **Auto-création** : Crée automatiquement l'entité prestataire via paramètre `create_prestataire=true`
- **Variables** : `user`, `prestataire`, `annonces`, `mes_annonces`, `annonces_disponibles`, `evenements`, `stats_evenements`

#### `GET /dashboard/prestataire/debug`

- **Nom** : `dashboard_prestataire_debug`
- **Fonction** : Interface de debug pour prestataires
- **Description** : Vue de debug avec informations détaillées sur les annonces
- **Template** : `dashboard/debug_prestataire.html.twig`
- **Usage** : Diagnostic et tests pour prestataires

#### `GET /dashboard/prestataire/annonce/{id}`

- **Nom** : `dashboard_prestataire_annonce_details`
- **Fonction** : Détails d'annonce avec système de proposition pour prestataires
- **Description** : Vue complète d'une annonce avec gestion des propositions prestataire
- **Template** : `dashboard/prestataire_annonce_details.html.twig`
- **Logique** : Récupération des propositions et détermination permissions
- **Variables** : `user`, `prestataire`, `annonce`, `ma_proposition`, `peut_proposer`

#### `POST /dashboard/prestataire/annonce/{id}/propose`

- **Nom** : `dashboard_prestataire_propose_annonce`
- **Fonction** : Création d'une proposition de prestation
- **Description** : Permet au prestataire de proposer ses services avec validation
- **Retour** : JsonResponse avec résultat
- **Paramètres requis** : `date_heure_proposed`
- **Validation** : Vérification des champs obligatoires avec user_id automatique

#### `POST /dashboard/prestataire/annonce/{id}/accept`

- **Nom** : `dashboard_prestataire_accept_annonce`
- **Fonction** : Acceptation directe d'une annonce de prestation
- **Description** : Permet au prestataire d'accepter immédiatement une annonce
- **Retour** : JsonResponse avec résultat de l'acceptation
- **Paramètres requis** : `date_heure_rdv`, `duree_prevu`

---

### Routes Commerçant

#### `GET /dashboard/commercant`

- **Nom** : `dashboard_commercant`
- **Fonction** : Dashboard principal du commerçant
- **Description** : Interface de base pour les commerçants (en développement)
- **Template** : `dashboard/commercant.html.twig`
- **Variables** : `user`, `commercant`, `api_response_time`, `using_http_requests`

---

### Routes Admin

#### `GET /dashboard/admin`

- **Nom** : `dashboard_admin`
- **Fonction** : Dashboard principal administrateur avec statistiques complètes
- **Description** : Interface d'administration avec stats détaillées et accès aux outils
- **Template** : `dashboard/admin.html.twig`
- **Sécurité** : Vérification stricte de l'entité admin et du rôle
- **Données** : Utilisateurs et types de prestation via API
- **Statistiques** : Comptage par rôle (particuliers, prestataires, livreurs, commerçants, admins)
- **Variables** : `user`, `admin`, `users`, `types_prestation`, `stats`, temps de réponse multiples

#### `GET /dashboard/admin/users`

- **Nom** : `dashboard_admin_users`
- **Fonction** : Interface de gestion complète des utilisateurs
- **Description** : Liste et gestion de tous les utilisateurs avec actions admin
- **Template** : `dashboard/admin_users.html.twig`
- **Sécurité** : Double vérification admin (session + API)
- **Variables** : `user`, `admin`, `users`, temps de réponse

#### `GET /dashboard/admin/types`

- **Nom** : `dashboard_admin_types`
- **Fonction** : Gestion des types de prestation
- **Description** : Interface CRUD pour les types de prestation disponibles
- **Template** : `dashboard/admin_types.html.twig`
- **Variables** : `user`, `admin`, `types_prestation`, temps de réponse

#### `POST /dashboard/admin/user/{id}/toggle-role/{role}`

- **Nom** : `dashboard_admin_toggle_role`
- **Fonction** : Activation/désactivation des rôles utilisateur avec debug complet
- **Description** : Gestion fine des rôles avec logs détaillés et vérifications
- **Retour** : JsonResponse avec résultat de la modification
- **Paramètres** : `id` (int) - ID utilisateur, `role` (string) - Rôle à modifier
- **Rôles valides** : particulier, prestataire, livreur, commercant
- **Actions** : `activate` ou `deactivate` via paramètre request
- **Debug** : Logs avant/après modification avec vérifications complètes

---

### Routes Transversales

#### `POST /dashboard/update-password`

- **Nom** : `update_password`
- **Fonction** : Mise à jour du mot de passe pour tout utilisateur connecté
- **Description** : Change le mot de passe avec validation de sécurité
- **Retour** : JsonResponse avec statut de la mise à jour
- **Validation** : Mot de passe actuel, nouveau (min 6 caractères), confirmation identique
- **Sécurité** : Vérification session + validation longueur

#### `GET /dashboard/annonce/{id}`

- **Nom** : `dashboard_annonce_show`
- **Fonction** : Affichage détaillé d'une annonce avec propositions
- **Description** : Vue complète d'une annonce avec propositions selon le type et permissions
- **Template** : `dashboard/annonce_show.html.twig`
- **Logique complexe** : Récupération des propositions selon type (prestation/livraison/trajet) et si utilisateur est auteur
- **Variables** : `annonce`, `prestation_acceptee`, `propositions`, `est_auteur`
- **Debug** : Logs détaillés pour vérification des permissions auteur

#### `POST /dashboard/annonce/proposition/{propositionId}/respond`

- **Nom** : `dashboard_proposition_respond`
- **Fonction** : Réponse aux propositions (accepter/refuser) avec debug complet
- **Description** : Permet de répondre aux propositions avec message de refus optionnel
- **Retour** : JsonResponse avec résultat
- **Actions** : `accepter` ou `refuser` avec `message_refus` optionnel
- **Debug** : Logs très détaillés pour traçabilité complète
- **Variables** : `reponse`, `user_id`, `message_refus`

#### `POST /dashboard/annonce/livraison/proposition/{propositionId}/respond`

- **Nom** : `dashboard_livraison_proposition_respond`
- **Fonction** : Réponse spécialisée aux propositions de livraison
- **Description** : Traitement spécifique des propositions de livraison avec création automatique d'annonce
- **Spécificité** : Gestion de la création automatique de nouvelle annonce en cas d'acceptation

#### `POST /dashboard/annonce/trajet/proposition/{propositionId}/respond`

- **Nom** : `dashboard_trajet_proposition_respond`
- **Fonction** : Réponse spécialisée aux propositions de trajet
- **Description** : Traitement spécifique des propositions de trajet

#### `GET /dashboard/annonce/{id}/edit`

- **Nom** : `dashboard_annonce_edit`
- **Fonction** : Formulaire d'édition d'annonce avec données complètes
- **Description** : Permet de modifier une annonce avec validation de propriété et statut
- **Template** : `dashboard/annonce_edit.html.twig`
- **Sécurité** : Vérification propriétaire ET statut actif
- **Données** : Lieux, colis et types de prestation avec logs de debug
- **Variables** : `annonce`, `lieux`, `colis`, `types_prestation`

#### `POST /dashboard/annonce/{id}/cancel-prestation`

- **Nom** : `dashboard_cancel_prestation`
- **Fonction** : Annulation d'une prestation acceptée
- **Description** : Permet d'annuler une prestation avec vérifications complètes
- **Retour** : JsonResponse avec résultat
- **Sécurité** : Vérification propriétaire ET statut acceptée
- **Données** : Raison d'annulation automatique

---

## HomeController

**Namespace** : `App\Controller\HomeController`  
**Service utilisé** : `ApiClientService`  
**Lignes de code** : 171 (contrôleur plus simple)

### Fonctionnalité de redirection automatique

#### `redirectIfAuthenticated(Request $request): ?Response`

- **Fonction** : Méthode privée de vérification d'authentification
- **Description** : Redirige automatiquement vers dashboard_selection si utilisateur connecté
- **Usage** : Utilisée par toutes les routes publiques pour éviter l'accès aux pages d'accueil/login

### Routes principales

#### `GET /`

- **Nom** : `home`
- **Fonction** : Page d'accueil du site avec redirection intelligente
- **Description** : Affiche la page d'accueil ou redirige vers dashboard si utilisateur connecté
- **Template** : `home/index.html.twig`
- **Redirection automatique** : Vers `dashboard_selection` si connecté
- **Variables** : `controller_name`

#### `GET /connexion`

- **Nom** : `login_page`
- **Fonction** : Page de connexion avec redirection intelligente
- **Description** : Affiche le formulaire de connexion ou redirige si déjà connecté
- **Template** : `auth/login.html.twig`
- **Redirection automatique** : Vers `dashboard_selection` si connecté

#### `POST /login`

- **Nom** : `login_process`
- **Fonction** : Traitement complet de l'authentification
- **Description** : Authentifie l'utilisateur via API et crée la session complète
- **Redirection** : Vers `dashboard_selection` en cas de succès, vers `login_page` en cas d'erreur
- **Session créée** : `user_id`, `user_email`, `user_name`, `user_available_types`, `user_data_json`
- **Validation** : Email et mot de passe requis avec messages flash
- **Gestion d'erreurs** : Try-catch avec messages d'erreur utilisateur

#### `GET /logout`

- **Nom** : `logout`
- **Fonction** : Déconnexion complète utilisateur
- **Description** : Supprime toutes les données de session et redirige avec message
- **Action** : `session->clear()` complet
- **Redirection** : Vers `home` avec flash message de confirmation

#### `GET /dashboard-redirect`

- **Nom** : `dashboard_redirect`
- **Fonction** : Redirection conditionnelle vers dashboard
- **Description** : Route de redirection avec vérification d'authentification
- **Logique** : Redirige vers `dashboard_selection` ou `login_page` selon l'état de connexion

---

### Routes de test et diagnostic

#### `GET /test-connectivity`

- **Nom** : `test_connectivity`
- **Fonction** : Test de connectivité API avec rapport détaillé
- **Description** : Teste la connectivité avec les services API via ApiClientService
- **Template** : `debug/connectivity.html.twig`
- **Variables** : `status`, `message`, `data`, `error_type`
- **Usage** : Diagnostic technique pour vérifier la santé API

#### `GET /api-diagnostics`

- **Nom** : `api_diagnostics`
- **Fonction** : Diagnostics complets de l'API avec rapport de santé
- **Description** : Exécute une série de tests de diagnostic sur l'API
- **Template** : `debug/diagnostics.html.twig`
- **Variables** : `diagnostics`, `overall_status`
- **Usage** : Surveillance système et monitoring de santé

---

## DebugController

**Namespace** : `App\Controller\DebugController`  
**Route de base** : `/debug`  
**Lignes de code** : 400 (outils de debug)

### Routes de test API

#### `GET /debug/annonces-api`

- **Nom** : `debug_annonces_api`
- **Fonction** : Batterie complète de tests de l'API annonces
- **Description** : Exécute 4 tests complets avec interface HTML détaillée
- **Paramètres** : `user_id` (optionnel, défaut: pas de valeur spécifiée)
- **Tests inclus** :
     - Test UserAPI (récupération utilisateur)
     - Test AnnoncesAPI sans user_id (toutes les annonces)
     - Test AnnoncesAPI avec user_id (annonces utilisateur)
     - Test AnnoncesAPI show (détails d'une annonce si disponible)
- **Retour** : Page HTML avec résultats détaillés, temps de réponse, liens de test
- **Interface** : Liens pour tester différents users, clear cache

#### `GET /debug/test-forward`

- **Nom** : `debug_test_forward`
- **Fonction** : Test du système de forward Symfony
- **Description** : Teste le forwarding vers les contrôleurs API avec rapport JSON
- **Retour** : JsonResponse avec statut, contenu, headers
- **Usage** : Diagnostic du système de communication interne

#### `GET /debug/clear-cache`

- **Nom** : `debug_clear_cache`
- **Fonction** : Nettoyage complet du cache avec rapport
- **Description** : Supprime tous les fichiers de cache avec interface de feedback
- **Action** : Suppression récursive du répertoire `var/cache/{environment}`
- **Retour** : Page HTML avec résultats du nettoyage et redirection automatique
- **Interface** : Auto-redirection vers tests API après confirmation

### Méthode utilitaire

#### `removeDirectory($dir)`

- **Fonction** : Suppression récursive de répertoires
- **Description** : Méthode privée pour supprimer complètement un répertoire et son contenu
- **Usage** : Utilisée par clear-cache pour nettoyer le cache

---

### Routes de test spécialisées

#### `GET /debug/debug/prestation-acceptee/{id}`

- **Nom** : `debug_prestation_acceptee`
- **Fonction** : Test de l'endpoint prestation acceptée
- **Description** : Teste l'endpoint de récupération des prestations acceptées avec interface
- **Template** : `debug/api_test.html.twig`
- **Paramètres** : `id` (int) - ID de l'annonce
- **Variables** : `title`, `endpoint`, `method`, `response`, `raw_response`, `status_code`, `test_links`

#### `GET /debug/debug/edit-annonce/{id}`

- **Nom** : `debug_edit_annonce`
- **Fonction** : Test complet des permissions d'édition
- **Description** : Teste les permissions et accès pour l'édition d'annonces avec rapport détaillé
- **Template** : `debug/edit_test.html.twig`
- **Tests effectués** :
     - Récupération de l'annonce
     - Vérification du statut (doit être active)
     - Test d'accès au formulaire d'édition
- **Variables** : `title`, `annonce_id`, `tests`, `annonce`, `test_links`

#### `GET /debug/lieu-creation`

- **Nom** : `debug_lieu_creation`
- **Fonction** : Interface de test pour la création de lieu
- **Description** : Page de test pour les fonctionnalités de création de lieu
- **Template** : `debug/lieu_creation_test.html.twig`
- **Sécurité** : Vérifie la session utilisateur
- **Variables** : `current_user_id`

#### `GET /debug/test-propositions`

- **Nom** : `debug_test_propositions`
- **Fonction** : Interface de test pour le système de propositions
- **Description** : Page de test pour les fonctionnalités de propositions
- **Template** : `debug/test_propositions.html.twig`
- **Variables** : `current_user_id`

---

## Architecture et fonctionnalités transversales

### Sécurité

- **Sessions Symfony** : Utilisation systématique des sessions avec vérification `user_id`
- **Authentification** : Redirection automatique vers login si non authentifié
- **Permissions** : Vérification des rôles et propriétés pour les actions sensibles
- **Validation** : Validation côté serveur pour tous les formulaires
- **Double vérification** : Vérification session + API pour les actions critiques

### Communication API

- **ApiClientService** : Service centralisé pour toutes les requêtes HTTP vers l'API
- **Gestion d'erreurs** : Try-catch systématique avec logs d'erreur détaillés
- **Performance** : Mesure systématique des temps de réponse API
- **Format standardisé** : Toutes les réponses API en JSON avec structure `status`/`data`/`message`
- **Appels parallèles** : Utilisation d'appels simultanés pour optimiser les performances
- **Debug complet** : Logs détaillés pour traçabilité et diagnostic

### Templates et données

- **Variables communes** : `user`, rôles spécifiques, `api_response_time`, `using_http_requests`
- **Flash messages** : Messages de succès/erreur via `addFlash()` avec gestion d'erreurs
- **Pagination** : Support natif avec paramètres `page` et métadonnées `pagination`
- **Auto-création** : Création automatique d'entités manquantes pour certains rôles
- **Performance** : Temps de réponse multiples pour différentes API

### Logging et monitoring

- **Error logs** : Logs systématiques des erreurs API avec contexte
- **Debug logs** : Logs détaillés pour le debugging avec emojis pour lisibilité
- **Performance** : Mesure et affichage des temps de réponse dans les templates
- **Diagnostics** : Outils intégrés de monitoring et test avec interfaces HTML
- **Traçabilité** : Logs avant/après pour les modifications importantes

### Patterns architecturaux

- **Single Responsibility** : Chaque route a une responsabilité claire
- **DRY (Don't Repeat Yourself)** : Méthodes privées pour fonctionnalités communes
- **Error Handling** : Gestion d'erreurs uniforme avec try-catch et messages utilisateur
- **Performance First** : Optimisations avec appels parallèles et mesure de performance
- **Debugging** : Outils de debug intégrés pour faciliter la maintenance

### Fonctionnalités avancées

- **Propositions système** : Système complet de propositions avec gestion par type
- **Événements planning** : Gestion des événements à venir avec statistiques temporelles
- **Auto-redirection** : Redirection intelligente selon l'état de connexion
- **Multi-rôles** : Support complet des utilisateurs multi-rôles
- **Administration** : Outils d'administration complets avec gestion des permissions
