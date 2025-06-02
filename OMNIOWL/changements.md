# Changelog des modifications JWT

## Ajouts et modifications

### Dépendances

- Ajout de `lexik/jwt-authentication-bundle` : Pour la gestion principale des JWT
- Ajout de `gesdinet/jwt-refresh-token-bundle` : Pour la gestion des refresh tokens

### Configuration

- Création du fichier `lexik_jwt_authentication.yaml` : Configuration du bundle JWT
- Création du fichier `gesdinet_jwt_refresh_token.yaml` : Configuration du refresh token
- Modification du fichier `security.yaml` : Mise à jour pour intégrer l'authentification JWT
- Mise à jour du fichier `routes.yaml` : Ajout des routes pour l'authentification JWT

### Entités

- Modification de l'entité `COMPTE.php` :
     - Implémentation des interfaces `UserInterface` et `PasswordAuthenticatedUserInterface`
     - Ajout des méthodes requises par ces interfaces
     - Définition du champ email comme unique

### Contrôleurs

- Création de `JwtAuthController.php` : Gestion de l'authentification JWT
     - Endpoint pour l'enregistrement d'un utilisateur avec JWT
     - Endpoint pour récupérer les informations de l'utilisateur connecté

### Event Subscribers

- Création de `JwtAuthenticatedSubscriber.php` :
     - Personnalisation des réponses d'authentification
     - Ajout d'informations utilisateur dans le payload JWT
     - Gestion des cookies pour le refresh token

### Documentation

- Création du fichier `JWT_AUTH.md` : Documentation complète sur l'authentification JWT
     - Explication du fonctionnement de JWT
     - Guide d'implémentation et d'utilisation
     - Recommandations de sécurité

## Instructions d'installation et de configuration

### 1. Installation des packages

Sur le serveur de production (Debian), exécutez :

```bash
cd /chemin/vers/Projet-Annuel-ESGI2/OMNIOWL
composer require lexik/jwt-authentication-bundle
composer require gesdinet/jwt-refresh-token-bundle
```

### 2. Génération des clés JWT

Sur le serveur de production, exécutez :

```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

Lors de la génération, vous serez invité à définir une phrase secrète. Conservez-la pour l'étape suivante.

### 3. Configuration de l'environnement

Ajoutez la phrase secrète dans le fichier `.env.local` :

```
###> lexik/jwt-authentication-bundle ###
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=votre_phrase_secrete
###< lexik/jwt-authentication-bundle ###
```

### 4. Mise à jour de la base de données

Pour créer les tables nécessaires au refresh token, exécutez :

```bash
php bin/console doctrine:schema:update --force
```

ou

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### 5. Vérification de l'installation

Pour vérifier que tout fonctionne correctement, utilisez la commande :

```bash
php bin/console debug:router | grep token
```

Vous devriez voir les routes JWT répertoriées.
