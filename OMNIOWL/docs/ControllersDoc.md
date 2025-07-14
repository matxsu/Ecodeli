# Documentation des Contrôleurs OMNIOWL

## Table des matières

1. [DashboardController](#dashboardcontroller)
2. [HomeController](#homecontroller)
3. [DebugController](#debugcontroller)

---

## DashboardController

**Namespace** : `App\Controller\DashboardController`  
**Route de base** : `/dashboard`  
**Service utilisé** : `ApiClientService` pour toutes les requêtes HTTP vers l'API

### Routes de sélection et navigation

#### `GET /dashboard/selection`

- **Nom** : `dashboard_selection`
- **Fonction** : Page de sélection du type de dashboard selon les rôles utilisateur
- **Description** : Affiche les dashboards disponibles selon les rôles de l'utilisateur (particulier, livreur, prestataire, commerçant, admin)
- **Template** : `dashboard/selection.html.twig`
- **Sécurité** : Vérifie la session utilisateur

---

### Routes Particulier

#### `GET /dashboard/particulier`

- **Nom** : `dashboard_particulier`
- **Fonction** : Dashboard principal du particulier
- **Description** : Affiche les informations du particulier et ses statistiques
- **Template** : `dashboard/particulier.html.twig`
- **Sécurité** : Crée automatiquement l'entité particulier si manquante

#### `GET /dashboard/particulier/nouvelle-annonce`

- **Nom** : `dashboard_particulier_nouvelle_annonce`
- **Fonction** : Formulaire de création d'annonce pour particuliers
- **Description** : Affiche le formulaire de création d'annonces (livraison, prestation, trajet)
- **Template** : `dashboard/particulier/nouvelle_annonce.html.twig`
- **Données** : Récupère lieux, colis et types de prestation via API

#### `POST /dashboard/particulier/profile/update`

- **Nom** : `dashboard_particulier_update_profile`
- **Fonction** : Mise à jour du profil particulier
- **Description** : Met à jour les informations personnelles du particulier via API
- **Retour** : JsonResponse avec statut de la mise à jour
- **Validation** : Email, nom, prénom, date de naissance obligatoires

#### `GET /dashboard/particulier/gestion`

- **Nom** : `dashboard_particulier_gestion`
- **Fonction** : Gestion des créations du particulier
- **Description** : Affiche et permet de gérer les lieux et colis créés par l'utilisateur
- **Template** : `dashboard/particulier_gestion.html.twig`
- **Données** : Liste des lieux et colis de l'utilisateur

#### `GET /dashboard/particulier/mes-annonces`

- **Nom** : `dashboard_particulier_mes_annonces`
- **Fonction** : Liste des annonces du particulier
- **Description** : Affiche toutes les annonces créées par l'utilisateur avec pagination
- **Template** : `dashboard/particulier/mes_annonces.html.twig`
- **Pagination** : Supporte le paramètre `page`

---

### Routes Livreur

#### `GET /dashboard/livreur`

- **Nom** : `dashboard_livreur`
- **Fonction** : Dashboard principal du livreur
- **Description** : Affiche les annonces de livraison disponibles et les informations livreur
- **Template** : `dashboard/livreur.html.twig`
- **Données** : Récupère toutes les annonces de livraison via API

---

### Routes Prestataire

#### `GET /dashboard/prestataire`

- **Nom** : `dashboard_prestataire`
- **Fonction** : Dashboard principal du prestataire
- **Description** : Affiche les annonces de prestation disponibles
- **Template** : `dashboard/prestataire.html.twig`
- **Auto-création** : Crée automatiquement l'entité prestataire si manquante

#### `GET /dashboard/prestataire/annonce/{id}`

- **Nom** : `dashboard_prestataire_annonce_details`
- **Fonction** : Détails d'une annonce pour prestataire
- **Description** : Affiche les détails complets d'une annonce de prestation
- **Template** : `dashboard/prestataire_annonce_details.html.twig`
- **Paramètres** : `id` (int) - ID de l'annonce

#### `POST /dashboard/prestataire/annonce/{id}/accept`

- **Nom** : `dashboard_prestataire_accept_annonce`
- **Fonction** : Acceptation d'une annonce de prestation
- **Description** : Permet au prestataire d'accepter une annonce avec date RDV et durée
- **Retour** : JsonResponse avec résultat de l'acceptation
- **Paramètres requis** : `date_heure_rdv`, `duree_prevu`

---

### Routes Commerçant

#### `GET /dashboard/commercant`

- **Nom** : `dashboard_commercant`
- **Fonction** : Dashboard principal du commerçant
- **Description** : Affiche les informations et fonctionnalités du commerçant
- **Template** : `dashboard/commercant.html.twig`

---

### Routes Admin

#### `GET /dashboard/admin`

- **Nom** : `dashboard_admin`
- **Fonction** : Dashboard principal administrateur
- **Description** : Affiche les statistiques générales et outils d'administration
- **Template** : `dashboard/admin.html.twig`
- **Sécurité** : Vérifie le rôle admin
- **Statistiques** : Comptage des utilisateurs par rôle et types de prestation

#### `GET /dashboard/admin/users`

- **Nom** : `dashboard_admin_users`
- **Fonction** : Gestion des utilisateurs
- **Description** : Liste et gestion de tous les utilisateurs du système
- **Template** : `dashboard/admin_users.html.twig`
- **Sécurité** : Réservé aux admins

#### `GET /dashboard/admin/types`

- **Nom** : `dashboard_admin_types`
- **Fonction** : Gestion des types de prestation
- **Description** : Liste et gestion des types de prestation disponibles
- **Template** : `dashboard/admin_types.html.twig`
- **Sécurité** : Réservé aux admins

#### `POST /dashboard/admin/user/{id}/toggle-role/{role}`

- **Nom** : `dashboard_admin_toggle_role`
- **Fonction** : Activation/désactivation des rôles utilisateur
- **Description** : Permet d'ajouter ou retirer des rôles à un utilisateur
- **Retour** : JsonResponse avec résultat de la modification
- **Paramètres** : `id` (int) - ID utilisateur, `role` (string) - Rôle à modifier
- **Rôles valides** : particulier, prestataire, livreur, commercant

---

### Routes Transversales

#### `POST /dashboard/update-password`

- **Nom** : `update_password`
- **Fonction** : Mise à jour du mot de passe
- **Description** : Permet à tout utilisateur connecté de changer son mot de passe
- **Retour** : JsonResponse avec statut de la mise à jour
- **Validation** : Mot de passe actuel, nouveau (min 6 caractères), confirmation

#### `GET /dashboard/annonce/{id}`

- **Nom** : `dashboard_annonce_show`
- **Fonction** : Affichage détaillé d'une annonce
- **Description** : Affiche les détails complets d'une annonce avec informations de prestation acceptée si applicable
- **Template** : `dashboard/annonce_show.html.twig`
- **Paramètres** : `id` (int) - ID de l'annonce

#### `GET /dashboard/annonce/{id}/edit`

- **Nom** : `dashboard_annonce_edit`
- **Fonction** : Formulaire d'édition d'annonce
- **Description** : Permet de modifier une annonce active appartenant à l'utilisateur
- **Template** : `dashboard/annonce_edit.html.twig`
- **Sécurité** : Vérifie propriété et statut actif de l'annonce

---

## HomeController

**Namespace** : `App\Controller\HomeController`  
**Service utilisé** : `ApiClientService`

### Routes principales

#### `GET /`

- **Nom** : `home`
- **Fonction** : Page d'accueil du site
- **Description** : Affiche la page d'accueil ou redirige vers dashboard si utilisateur connecté
- **Template** : `home/index.html.twig`
- **Redirection automatique** : Vers `dashboard_selection` si connecté

#### `GET /connexion`

- **Nom** : `login_page`
- **Fonction** : Page de connexion
- **Description** : Affiche le formulaire de connexion ou redirige si déjà connecté
- **Template** : `auth/login.html.twig`
- **Redirection automatique** : Vers `dashboard_selection` si connecté

#### `POST /login`

- **Nom** : `login_process`
- **Fonction** : Traitement de la connexion
- **Description** : Authentifie l'utilisateur via API et crée la session
- **Redirection** : Vers `dashboard_selection` en cas de succès
- **Session** : Stocke user_id, email, nom, rôles disponibles
- **Validation** : Email et mot de passe requis

#### `GET /logout`

- **Nom** : `logout`
- **Fonction** : Déconnexion utilisateur
- **Description** : Supprime toutes les données de session et redirige vers l'accueil
- **Redirection** : Vers `home`
- **Flash message** : Confirmation de déconnexion

#### `GET /dashboard-redirect`

- **Nom** : `dashboard_redirect`
- **Fonction** : Redirection vers dashboard
- **Description** : Redirige vers la sélection de dashboard ou vers login si non connecté
- **Redirection** : Vers `dashboard_selection` ou `login_page`

---

### Routes de test et diagnostic

#### `GET /test-connectivity`

- **Nom** : `test_connectivity`
- **Fonction** : Test de connectivité API
- **Description** : Teste la connectivité avec les services API
- **Template** : `debug/connectivity.html.twig`
- **Usage** : Diagnostic technique

#### `GET /api-diagnostics`

- **Nom** : `api_diagnostics`
- **Fonction** : Diagnostics complets de l'API
- **Description** : Exécute une série de tests de diagnostic sur l'API
- **Template** : `debug/diagnostics.html.twig`
- **Usage** : Surveillance système

---

## DebugController

**Namespace** : `App\Controller\DebugController`  
**Route de base** : `/debug`

### Routes de test API

#### `GET /debug/annonces-api`

- **Nom** : `debug_annonces_api`
- **Fonction** : Tests complets de l'API annonces
- **Description** : Exécute une batterie de tests sur l'API annonces (user, annonces all, annonces user, show)
- **Paramètres** : `user_id` (optionnel) - ID utilisateur pour les tests
- **Retour** : Page HTML avec résultats détaillés
- **Tests inclus** :
     - Test UserAPI
     - Test AnnoncesAPI sans user_id
     - Test AnnoncesAPI avec user_id
     - Test AnnoncesAPI show

#### `GET /debug/test-forward`

- **Nom** : `debug_test_forward`
- **Fonction** : Test du système de forward
- **Description** : Teste le forwarding vers les contrôleurs API
- **Retour** : JsonResponse avec résultats du test

#### `GET /debug/clear-cache`

- **Nom** : `debug_clear_cache`
- **Fonction** : Nettoyage du cache
- **Description** : Supprime tous les fichiers de cache de l'application
- **Retour** : Page HTML avec résultats du nettoyage
- **Action** : Supprime le répertoire `var/cache/{env}`

---

### Routes de test spécialisées

#### `GET /debug/debug/prestation-acceptee/{id}`

- **Nom** : `debug_prestation_acceptee`
- **Fonction** : Test API prestation acceptée
- **Description** : Teste l'endpoint de récupération des prestations acceptées
- **Template** : `debug/api_test.html.twig`
- **Paramètres** : `id` (int) - ID de l'annonce

#### `GET /debug/debug/edit-annonce/{id}`

- **Nom** : `debug_edit_annonce`
- **Fonction** : Test des permissions d'édition
- **Description** : Teste les permissions et accès pour l'édition d'annonces
- **Template** : `debug/edit_test.html.twig`
- **Tests** : Statut, permissions, accès au formulaire
- **Paramètres** : `id` (int) - ID de l'annonce

#### `GET /debug/lieu-creation`

- **Nom** : `debug_lieu_creation`
- **Fonction** : Test de création de lieu
- **Description** : Interface de test pour la création de lieux
- **Template** : `debug/lieu_creation_test.html.twig`
- **Sécurité** : Vérifie la session utilisateur

---

## Fonctionnalités transversales

### Sécurité

- **Sessions** : Tous les contrôleurs utilisent les sessions Symfony
- **Authentification** : Vérification systématique de `user_id` en session
- **Redirection** : Redirection automatique vers login si non authentifié
- **Permissions** : Vérification des rôles pour les fonctions spécialisées

### Communication API

- **ApiClientService** : Service centralisé pour toutes les requêtes HTTP
- **Gestion d'erreurs** : Try-catch systématique avec logs d'erreur
- **Performance** : Mesure des temps de réponse API
- **Format** : Toutes les réponses API en JSON standardisé

### Templates et données

- **Variables communes** : `user`, rôles spécifiques, temps de réponse API
- **Flash messages** : Messages de succès/erreur via `addFlash()`
- **Pagination** : Support natif avec paramètres `page` et `limit`
- **Debug** : Flag `using_http_requests` pour identifier l'origine des données

### Logging et monitoring

- **Error logs** : Logs systématiques des erreurs API
- **Debug logs** : Logs détaillés pour le debugging
- **Performance** : Mesure et affichage des temps de réponse
- **Diagnostics** : Outils intégrés de monitoring et test
