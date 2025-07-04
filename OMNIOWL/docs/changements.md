# Plan d'implémentation de l'authentification JWT

## Introduction

Ce document détaille les étapes nécessaires pour implémenter l'authentification JWT (JSON Web Token) dans l'application OMNIOWL, en remplacement de l'authentification basée sur les sessions actuellement utilisée.

## Avantages de JWT

- **Sans état (Stateless)** : Les serveurs n'ont pas besoin de stocker des informations sur les sessions, ce qui améliore la scalabilité
- **Portabilité** : Peut être utilisé à travers différents domaines et services
- **Sécurité** : Peut contenir des informations cryptées et être signé pour garantir l'intégrité
- **Performance** : Réduit les requêtes à la base de données pour vérifier l'authentification
- **Adapté aux API REST** : Parfait pour les architectures API-first

## Étapes d'implémentation

### 1. Installation des dépendances nécessaires

```bash
composer require lexik/jwt-authentication-bundle
```

### 2. Génération des clés SSH pour la signature des tokens

```bash
php bin/console lexik:jwt:generate-keypair
```

### 3. Configuration du bundle dans config/packages/lexik_jwt_authentication.yaml

```yaml
lexik_jwt_authentication:
        secret_key: "%kernel.project_dir%/config/jwt/private.pem"
        public_key: "%kernel.project_dir%/config/jwt/public.pem"
        pass_phrase: "%env(JWT_PASSPHRASE)%"
        token_ttl: 3600 # 1 heure
```

### 4. Ajout des variables d'environnement

Dans le fichier `.env`:

```
###> lexik/jwt-authentication-bundle ###
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=your_passphrase_here
###< lexik/jwt-authentication-bundle ###
```

### 5. Configuration des routes d'authentification dans config/routes.yaml

```yaml
api_login_check:
        path: /api/login_check
```

### 6. Configuration de la sécurité dans config/packages/security.yaml

```yaml
security:
        # ...
        providers:
                app_user_provider:
                        entity:
                                class: App\Entity\COMPTE
                                property: email

        password_hashers:
                App\Entity\COMPTE: "auto"

        firewalls:
                login:
                        pattern: ^/api/login
                        stateless: true
                        json_login:
                                check_path: /api/login_check
                                success_handler: lexik_jwt_authentication.handler.authentication_success
                                failure_handler: lexik_jwt_authentication.handler.authentication_failure

                api:
                        pattern: ^/api
                        stateless: true
                        jwt: ~

                # ...

        access_control:
                - { path: ^/api/login, roles: PUBLIC_ACCESS }
                - { path: ^/api/register, roles: PUBLIC_ACCESS }
                - { path: ^/api, roles: IS_AUTHENTICATED_FULLY }
```

### 7. Mise à jour de l'entité COMPTE pour implémenter UserInterface

Modifier l'entité `COMPTE.php` pour qu'elle implémente l'interface `Symfony\Component\Security\Core\User\UserInterface`:

```php
<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class COMPTE implements UserInterface, PasswordAuthenticatedUserInterface
{
    // ...

    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];

        if ($this->getAdmin() !== null) {
            $roles[] = 'ROLE_ADMIN'; // Le rôle est ajouté au tableau avec l'opérateur [], il ne remplace pas les rôles existants
        }

        if ($this->getCommercant() !== null) {
            $roles[] = 'ROLE_COMMERCANT';
        }

        if ($this->getLivreur() !== null) {
            $roles[] = 'ROLE_LIVREUR';
        }

        if ($this->getPrestataire() !== null) {
            $roles[] = 'ROLE_PRESTATAIRE';
        }

        if ($this->getParticulier() !== null) {
            $roles[] = 'ROLE_PARTICULIER';
        }

        return $roles;
    }

    public function getUserIdentifier(): string
    {
        return $this->getEmail();
    }

    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
    }
}
```

### 8. Création d'un nouveau contrôleur d'authentification JWT

Créer un nouveau contrôleur `src/Controller/JwtAuthController.php`:

```php
<?php

namespace App\Controller;

use App\Entity\COMPTE;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class JwtAuthController extends AbstractController
{
    #[Route('/register', name: 'api_jwt_register', methods: ['POST'])]
    public function register(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validation et création du compte comme dans l'AuthController existant
        // ...

        return $this->json([
            'message' => 'Compte créé avec succès',
            'id' => $compte->getId()
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/profile', name: 'api_jwt_profile', methods: ['GET'])]
    public function profile(): JsonResponse
    {
        $user = $this->getUser();

        // Cette route nécessite un token JWT valide
        return $this->json([
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom(),
                'roles' => $user->getRoles()
            ]
        ]);
    }
}
```

### 9. Mise à jour du front-end pour utiliser les tokens JWT

- Stocker le token reçu lors de la connexion dans le localStorage ou dans un cookie httpOnly
- Ajouter le token dans les en-têtes Authorization pour chaque requête API
- Gérer l'expiration et le rafraîchissement des tokens

### 10. Adaptation des contrôleurs existants

Modifier les contrôleurs existants pour:

- Utiliser `$this->getUser()` au lieu de `$session->get('user')`
- Supprimer les dépendances à SessionInterface
- Vérifier les rôles via l'attribut `#[IsGranted('ROLE_XXX')]` ou `$this->denyAccessUnlessGranted()`

### 11. Création d'un système de rafraîchissement de tokens

Implémenter un endpoint pour rafraîchir les tokens expirés sans demander de nouvelles informations d'identification.

### 12. Tests et débogage

- Tester toutes les routes protégées avec des tokens valides, expirés, et invalides
- Vérifier que la hiérarchie des rôles fonctionne correctement
- S'assurer que la déconnexion supprime correctement les tokens côté client

## Phases de transition

1. **Phase 1**: Implémentation parallèle - Maintenir l'authentification par session et ajouter l'authentification JWT
2. **Phase 2**: Migration progressive - Commencer à utiliser JWT pour les nouvelles fonctionnalités
3. **Phase 3**: Dépréciation des sessions - Encourager l'utilisation de JWT
4. **Phase 4**: Migration complète - Supprimer l'authentification par session

## Considérations de sécurité

- Utiliser HTTPS pour toutes les communications
- Définir une durée de vie (TTL) appropriée pour les tokens
- Mettre en place une liste de révocation de tokens (token blacklist) pour la déconnexion
- Envisager l'utilisation de tokens de rafraîchissement pour améliorer la sécurité
- Valider soigneusement tous les JWT entrants

## Ressources

- [Documentation officielle de LexikJWTAuthenticationBundle](https://github.com/lexik/LexikJWTAuthenticationBundle/blob/master/Resources/doc/index.md)
- [Symfony Security Documentation](https://symfony.com/doc/current/security.html)
- [JWT.io](https://jwt.io/) - Débogage et inspection des tokens JWT
