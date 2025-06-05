# Système d'Authentification EcoDeli

## Vue d'ensemble

Le système d'authentification permet aux utilisateurs de se connecter à la plateforme EcoDeli en utilisant leur email et mot de passe. Le système est construit avec une architecture API-first et utilise les sessions pour maintenir l'état de connexion.

## Architecture

### 1. API d'Authentification (`AuthApiController.php`)

L'API d'authentification est accessible via l'endpoint `/api/auth/login` et accepte les requêtes POST avec les données suivantes :

```json
{
  "email": "user@example.com",
  "password": "motdepasse"
}
```

#### Fonctionnalités :

- Validation des champs requis (email et password)
- Recherche de l'utilisateur par email dans la table `COMPTE`
- Vérification du mot de passe haché avec `password_verify()`
- Détection automatique du type d'utilisateur (particulier, livreur, prestataire, commercant, admin)
- Réponses JSON standardisées avec codes de statut HTTP appropriés

#### Réponses :

- **Succès (200)** : Retourne les informations utilisateur et le type de compte
- **Erreur (400)** : Champs manquants
- **Erreur (401)** : Identifiants invalides
- **Erreur (500)** : Erreur interne du serveur

### 2. Interface Utilisateur (HomeController + Template)

#### Contrôleur (`HomeController.php`)

- **Route** : `/login` (POST)
- **Fonctionnalités** :
  - Traitement des données du formulaire
  - Appel de l'API d'authentification interne
  - Gestion des sessions utilisateur
  - Redirection vers la page de succès
  - Gestion des erreurs avec messages flash

#### Template (`home/index.html.twig`)

- Formulaire de connexion moderne et responsive
- Validation HTML5 (champs requis, type email)
- Affichage des messages d'erreur/succès
- Design professionnel avec CSS moderne

## Gestion des Sessions

Après une connexion réussie, les informations suivantes sont stockées en session :

- `user_id` : ID unique de l'utilisateur
- `user_email` : Email de l'utilisateur
- `user_name` : Nom complet (prénom + nom)
- `user_type` : Type de compte (particulier, livreur, etc.)

## Types d'Utilisateurs Supportés

Le système détecte automatiquement le type d'utilisateur basé sur les relations de l'entité `COMPTE` :

- **Particulier** : Utilisateur standard pouvant poster des annonces
- **Livreur** : Peut accepter des livraisons et trajets
- **Prestataire** : Peut accepter des prestations de services
- **Commerçant** : Peut vendre des produits
- **Admin** : Accès complet à la plateforme

## Sécurité

### Mesures implémentées :

- Mots de passe hachés avec `password_hash()` et `password_verify()`
- Validation des entrées côté serveur
- Messages d'erreur génériques pour éviter l'énumération d'utilisateurs
- Gestion des exceptions pour éviter l'exposition d'informations sensibles

### Prochaines étapes de sécurité :

- Implémentation de JWT pour l'authentification stateless
- Limitation du taux de tentatives de connexion
- Authentification à deux facteurs (2FA)
- Logs d'audit des connexions

## Flow de Connexion

1. **Utilisateur** saisit email/mot de passe sur la page d'accueil
2. **Frontend** envoie une requête POST à `/login`
3. **HomeController** valide les données et appelle l'API `/api/auth/login`
4. **AuthApiController** vérifie les identifiants dans la base de données
5. **Si succès** : stockage en session et redirection vers `/assets/pages/login_success.html`
6. **Si échec** : message d'erreur et retour au formulaire

## Utilisation

### Pour les développeurs :

```php
// Vérifier si un utilisateur est connecté
$session = $request->getSession();
if ($session->has('user_id')) {
    $userId = $session->get('user_id');
    $userType = $session->get('user_type');
    // Utilisateur connecté
}
```

### Pour les tests :

L'API peut être testée directement avec des outils comme Postman ou curl :

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password"}'
```

## Intégration Future

Le système est préparé pour :

- **JWT** : Remplacement facile des sessions par des tokens JWT
- **OAuth** : Ajout de connexions via réseaux sociaux
- **API Mobile** : Support natif pour l'application Android
- **Single Sign-On** : Intégration avec des systèmes externes
