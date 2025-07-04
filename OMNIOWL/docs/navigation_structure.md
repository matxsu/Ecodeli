# Structure de Navigation - EcoDeli

## Routes Principales

### Pages Publiques

- **`/`** (home) - Page d'accueil avec présentation du site
- **`/connexion`** (login_page) - Page de connexion dédiée
- **`/annonces`** - Page des annonces (existante)
- **`/commandes`** - Page des commandes (existante)
- **`/livraisons`** - Page des livraisons (existante)

### Pages d'Authentification

- **`/login`** (POST) - Traitement du formulaire de connexion
- **`/dashboard-redirect`** - Page intermédiaire de redirection avec données utilisateur

### Dashboards (Pages Statiques)

- **`/assets/pages/dashboard_selection.html`** - Sélection du dashboard
- **`/assets/pages/login_particulier_success.html`** - Dashboard Particulier
- **`/assets/pages/login_livreur_success.html`** - Dashboard Livreur
- **`/assets/pages/login_prestataire_success.html`** - Dashboard Prestataire
- **`/assets/pages/login_commercant_success.html`** - Dashboard Commerçant
- **`/assets/pages/login_admin_success.html`** - Dashboard Administrateur

### API Endpoints

- **`/api/auth/login`** (POST) - Authentification utilisateur
- **`/api/users`** - Gestion des utilisateurs
- **`/api/annonces`** - Gestion des annonces
- **`/api/livraisons`** - Gestion des livraisons

## Navigation Header

Le header est présent sur toutes les pages via `templates/includes/header.html.twig` et contient :

### Partie Gauche

- **Logo EcoDeli** - Lien vers la page d'accueil (`/`)

### Partie Droite

- **Connexion** - Redirige vers `/connexion`
- **Inscription** - Lien à implémenter
- **Contact** - Lien à implémenter
- **Aide** - Lien vers `/assets/pages/Sananes.html`

## Workflow de Connexion

```
1. Utilisateur clique "Connexion" dans header
   ↓
2. Redirection vers `/connexion`
   ↓
3. Saisie identifiants + soumission
   ↓
4. POST vers `/login` (HomeController)
   ↓
5. Appel API `/api/auth/login`
   ↓
6. Si succès → `/dashboard-redirect`
   ↓
7. Stockage sessionStorage + redirection
   ↓
8. Page sélection dashboard
   ↓
9. Choix dashboard → Redirection vers dashboard spécifique
```

## Gestion des Sessions

### Données Stockées (PHP Session)

- `user_id` - ID de l'utilisateur
- `user_email` - Email de l'utilisateur
- `user_name` - Nom complet
- `user_available_types` - Array des types de comptes
- `user_data_json` - JSON pour transfert JavaScript

### Données Temporaires (SessionStorage)

- `userData` - Objet JSON avec informations utilisateur pour navigation dashboards

## Redirections et Sécurité

### Redirections Automatiques

- Login réussi → Page sélection dashboard
- Login échoué → Retour `/connexion` avec message d'erreur
- Accès dashboard sans auth → Redirection vers `/connexion`

### Protection des Pages

- Dashboards protégés par vérification sessionStorage
- API protégée par authentification
- Pages publiques accessibles sans restriction

## URLs Futures à Implémenter

### Fonctionnalités Manquantes

- **`/inscription`** - Page d'inscription
- **`/contact`** - Page de contact
- **`/profil`** - Gestion du profil utilisateur
- **`/logout`** - Déconnexion utilisateur

### Dashboards Dynamiques (Symfony)

- **`/dashboard/particulier`** - Dashboard Particulier (Symfony)
- **`/dashboard/livreur`** - Dashboard Livreur (Symfony)
- **`/dashboard/prestataire`** - Dashboard Prestataire (Symfony)
- **`/dashboard/commercant`** - Dashboard Commerçant (Symfony)
- **`/dashboard/admin`** - Dashboard Admin (Symfony)

## Notes Techniques

### Pages Statiques vs Dynamiques

- **Actuellement** : Dashboards en HTML statique pour prototype rapide
- **Future** : Migration vers templates Twig dynamiques avec données réelles

### Configuration Serveur

- **Port** : 727 (http://localhost:727)
- **API Base URL** : http://localhost:727/api
- **Assets** : Servus via /assets/ (public/assets/)

### Responsive Design

Toutes les pages sont optimisées pour :

- Desktop (1920x1080+)
- Tablet (768x1024)
- Mobile (375x667)
