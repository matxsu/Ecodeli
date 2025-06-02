# Documentation de l'authentification JWT

## Introduction

Cette documentation explique l'implémentation de l'authentification par JSON Web Token (JWT) dans le projet OMNIOWL.

## Qu'est-ce que JWT ?

JWT (JSON Web Token) est un standard qui définit un format compact et autonome pour transmettre des informations entre parties sous forme d'objet JSON signé. Ces informations peuvent être vérifiées et fiables car elles sont signées numériquement.

Un JWT se compose de trois parties :

- **Header** : contient le type de token et l'algorithme de signature
- **Payload** : contient les revendications (claims) - données utilisateur et métadonnées
- **Signature** : assure l'intégrité du token

## Avantages de JWT

- **Stateless** : Le serveur n'a pas besoin de stocker les sessions
- **Portable** : Le même token peut être utilisé sur plusieurs serveurs
- **Sécurisé** : Signé cryptographiquement
- **Extensible** : Peut contenir différentes informations dans le payload

## Implémentation dans OMNIOWL

### Bibliothèques utilisées

- **lexik/jwt-authentication-bundle** : Gestion principale des JWT
- **gesdinet/jwt-refresh-token-bundle** : Gestion des refresh tokens

### Flux d'authentification

1. **Authentification initiale** :

      - L'utilisateur envoie ses identifiants à `/api/auth/token`
      - En cas de succès, le serveur renvoie un JWT et un refresh token

2. **Utilisation du token** :

      - Le client inclut le JWT dans l'en-tête Authorization de chaque requête
      - Format : `Authorization: Bearer [token]`

3. **Rafraîchissement du token** :
      - Quand le JWT expire, le client peut obtenir un nouveau token
      - Il envoie le refresh token à `/api/auth/token/refresh`
      - Un nouveau JWT est généré sans que l'utilisateur ait à se reconnecter

### Durée de vie des tokens

- **Access token (JWT)** : 1 heure
- **Refresh token** : 30 jours

### Sécurité et stockage des tokens

- **Access token** : Stocké dans le localStorage ou le sessionStorage
- **Refresh token** : Stocké dans un cookie HTTP-only pour plus de sécurité

## Gestion des droits d'accès

Les rôles des utilisateurs sont inclus dans le payload JWT :

```json
{
	"user": {
		"id": 123,
		"email": "user@example.com",
		"roles": ["ROLE_USER", "ROLE_ADMIN"],
		"isAdmin": true,
		"isCommercant": false,
		"isLivreur": false,
		"isPrestataire": false,
		"isParticulier": true
	}
}
```

Ces informations sont utilisées pour :

- Filtrer les données affichées à l'utilisateur
- Restreindre l'accès à certaines routes
- Personnaliser l'interface utilisateur

## Endpoints d'authentification

| Endpoint                  | Méthode | Description                                          |
| ------------------------- | ------- | ---------------------------------------------------- |
| `/api/auth/token`         | POST    | Authentification et obtention du JWT                 |
| `/api/auth/token/refresh` | POST    | Rafraîchissement du JWT                              |
| `/api/auth/register`      | POST    | Enregistrement d'un nouvel utilisateur               |
| `/api/auth/me`            | GET     | Obtention des informations de l'utilisateur connecté |

## Exemple d'utilisation

### Authentification

```javascript
async function login(email, password) {
	const response = await fetch("/api/auth/token", {
		method: "POST",
		headers: { "Content-Type": "application/json" },
		body: JSON.stringify({ email, password })
	});

	const data = await response.json();

	if (response.ok) {
		localStorage.setItem("token", data.token);
		return data;
	} else {
		throw new Error(data.message);
	}
}
```

### Utilisation du token

```javascript
async function fetchProtectedData() {
	const token = localStorage.getItem("token");

	const response = await fetch("/api/protected-data", {
		headers: {
			Authorization: `Bearer ${token}`
		}
	});

	return await response.json();
}
```

### Rafraîchissement du token

```javascript
async function refreshToken() {
	// Le refresh token est automatiquement envoyé via le cookie
	const response = await fetch("/api/auth/token/refresh", {
		method: "POST"
	});

	const data = await response.json();

	if (response.ok) {
		localStorage.setItem("token", data.token);
		return data;
	} else {
		// Rediriger vers la page de connexion si le refresh token est invalide
		window.location.href = "/login";
	}
}
```

## Recommandations de sécurité

1. **Ne stockez jamais de données sensibles** dans le payload JWT
2. **Utilisez HTTPS** pour toutes les communications
3. **Définissez une durée de vie courte** pour les access tokens
4. **Stockez le refresh token** dans un cookie HTTP-only
5. **Invalidez les refresh tokens** quand un utilisateur se déconnecte
6. **Implémentez une liste noire** pour les tokens compromis
