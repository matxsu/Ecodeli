# Système de Dashboards Multiples - EcoDeli

## Vue d'ensemble

Le système de dashboards multiples d'EcoDeli permet aux utilisateurs d'accéder à différentes interfaces selon leurs rôles sur la plateforme. Chaque type d'utilisateur dispose d'un dashboard personnalisé avec un design, des couleurs et des fonctionnalités spécifiques à son activité.

## Architecture du Système

### 1. Logique des Types d'Utilisateurs

Un utilisateur EcoDeli peut avoir plusieurs rôles simultanément selon cette logique :

#### Comptes de Base

- **Particulier** : Compte de base, tous les utilisateurs peuvent être particuliers
- **Commerçant** : Alternative au particulier, mutuellement exclusif

#### Rôles Additionnels (pour particuliers uniquement)

- **Livreur** : Un particulier peut devenir livreur (nécessite validation permis)
- **Prestataire** : Un particulier peut devenir prestataire (sur demande)

#### Rôle Spécial

- **Administrateur** : Accès à tous les dashboards et fonctionnalités de gestion

### 2. Types de Dashboards Disponibles

#### 🏠 Dashboard Particulier (Thème Bleu)

- **Public cible** : Utilisateurs standard
- **Couleurs** : Dégradé bleu (#667eea → #764ba2)
- **Fonctionnalités** :
  - Gestion des annonces personnelles
  - Suivi des commandes
  - Consultation des évaluations
  - Gestion des paiements

#### 🚚 Dashboard Livreur (Thème Vert)

- **Public cible** : Livreurs et transporteurs
- **Couleurs** : Dégradé vert (#11998e → #38ef7d)
- **Fonctionnalités** :
  - Consultation des annonces de livraison
  - Gestion des tournées
  - Statistiques de performance
  - Paramètres véhicule
- **Widgets spéciaux** : Statistiques de livraisons, note moyenne, revenus

#### 🔧 Dashboard Prestataire (Thème Orange)

- **Public cible** : Prestataires de services
- **Couleurs** : Dégradé orange (#ff7b54 → #ffb74d)
- **Fonctionnalités** :
  - Missions disponibles
  - Planning personnel
  - Gestion des prestations
  - Profil de compétences
- **Widgets spéciaux** : Tags de spécialités, calendrier des rendez-vous

#### 🏪 Dashboard Commerçant (Thème Violet)

- **Public cible** : Entreprises et commerçants
- **Couleurs** : Dégradé violet (#8e44ad → #c39bd3)
- **Fonctionnalités** :
  - Gestion du catalogue produits
  - Suivi des commandes
  - Organisation des livraisons
  - Analytics business
- **Widgets spéciaux** : Métriques e-commerce, informations entreprise (SIREN)

#### ⚙️ Dashboard Administrateur (Thème Sombre)

- **Public cible** : Administrateurs système
- **Couleurs** : Dégradé sombre (#2c3e50 → #34495e) avec accents rouges (#e74c3c)
- **Fonctionnalités** :
  - Gestion des utilisateurs
  - Analytics globales
  - Modération et sanctions
  - Configuration système
  - Logs et audit
  - Gestion financière
- **Widgets spéciaux** : Statistiques globales, alertes de sécurité, badge administrateur

## Workflow de Connexion et Sélection

### 1. Authentification

```
Utilisateur → Formulaire de connexion → API /auth/login → Validation
```

### 2. Détection des Types Disponibles

L'API retourne tous les types de comptes disponibles pour l'utilisateur :

```json
{
  "available_types": ["particulier", "livreur", "prestataire"]
}
```

### 3. Redirection et Transfert de Données

```
Login Success → HomeController → dashboard_redirect route → Twig Template → sessionStorage → Page Sélection
```

### 4. Sélection du Dashboard

L'utilisateur voit une grille de cartes représentant tous ses dashboards disponibles et peut cliquer sur celui qu'il souhaite utiliser.

## Implémentation Technique

### Backend (Symfony)

#### AuthApiController

```php
// Détection multi-types
$availableTypes = [];
if ($user->getParticulier()) $availableTypes[] = 'particulier';
if ($user->getLivreur()) $availableTypes[] = 'livreur';
// ... etc
```

#### HomeController

```php
// Stockage session avec types multiples
$session->set('user_available_types', $userData['available_types']);
```

### Frontend (HTML/CSS/JS)

#### Dashboard Selection (JavaScript)

```javascript
// Configuration des dashboards
const dashboardConfigs = {
  particulier: { icon: '🏠', title: 'Dashboard Particulier', ... },
  livreur: { icon: '🚚', title: 'Dashboard Livreur', ... },
  // ...
};

// Génération dynamique des cartes
function createDashboardCards(availableTypes) {
  availableTypes.forEach(type => {
    // Création de la carte dashboard
  });
}
```

#### Thèmes CSS

Chaque dashboard utilise un système de variables CSS pour maintenir la cohérence :

```css
/* Exemple - Thème Livreur */
:root {
  --primary-color: #11998e;
  --secondary-color: #38ef7d;
  --background-light: #f0fffe;
  --border-color: #11998e;
}
```

## Sécurité et Validation

### 1. Contrôle d'Accès

- Vérification que l'utilisateur possède bien le type de compte requis
- Sessions sécurisées avec données chiffrées côté serveur
- Validation des permissions avant affichage des dashboards

### 2. Transfert de Données

- Usage de sessionStorage côté client (temporaire)
- Données sensibles maintenues en session PHP
- Nettoyage automatique des données temporaires

### 3. Navigation

- Système de logout unifié
- Retour à la sélection de dashboard possible
- Protection contre l'accès direct aux pages sans authentification

## Extensibilité

### Ajout d'un Nouveau Type de Dashboard

1. **Base de données** : Créer la table/entité correspondante
2. **API** : Ajouter la détection dans `AuthApiController`
3. **Pages** : Créer la page HTML du dashboard
4. **Configuration** : Ajouter dans `dashboardConfigs` JavaScript
5. **Routes** : Optionnel - Créer des routes Symfony dédiées

### Personnalisation des Thèmes

Chaque dashboard peut être personnalisé via :

- Variables CSS pour les couleurs principales
- Structure modulaire des composants
- Widgets spécialisés selon le type d'utilisateur

## Utilisation pour les Développeurs

### Vérification du Type d'Utilisateur

```php
// En session PHP
$availableTypes = $session->get('user_available_types', []);
$isLivreur = in_array('livreur', $availableTypes);

// En JavaScript
const userData = JSON.parse(sessionStorage.getItem('userData'));
const isLivreur = userData.available_types.includes('livreur');
```

### Test des Dashboards

Chaque dashboard peut être testé individuellement en accédant directement à son URL (après authentification) :

- `/assets/pages/login_particulier_success.html`
- `/assets/pages/login_livreur_success.html`
- etc.

## Future Évolution

### Prochaines Fonctionnalités Prévues

- **Notifications push** spécifiques par type de dashboard
- **Widgets personnalisables** par l'utilisateur
- **Thèmes sombres/clairs** pour chaque dashboard
- **Dashboard mobile responsive** optimisé
- **Analytics avancées** par type d'utilisateur
- **Système de favoris** pour navigation rapide entre dashboards
