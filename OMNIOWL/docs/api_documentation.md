# Documentation API OMNIOWL

## Vue d'ensemble

L'API OMNIOWL est une API REST qui permet l'interaction avec toutes les fonctionnalités de la plateforme EcoDeli. Elle utilise des réponses JSON et suit les standards HTTP pour les codes de statut.

**URL de base** : `http://192.168.1.212:727/api`

## Structure des réponses

Toutes les réponses de l'API suivent ce format :

```json
{
	"status": "success|error",
	"message": "Message descriptif (optionnel)",
	"data": {},
	"pagination": {} // Pour les listes paginées
}
```

## Authentification

### POST `/auth/login`

**Description** : Authentifie un utilisateur et retourne ses informations de session.

**Corps de la requête** :

```json
{
	"email": "user@example.com",
	"password": "motdepasse"
}
```

**Réponse de succès** :

```json
{
	"status": "success",
	"message": "Login successful",
	"data": {
		"user": {
			"id": 1,
			"email": "user@example.com",
			"nom": "Doe",
			"prenom": "John",
			"available_types": ["particulier", "livreur"]
		}
	}
}
```

---

## Gestion des utilisateurs

### GET `/users`

**Description** : Récupère la liste de tous les utilisateurs (pour administration).

**Réponse** :

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"email": "user@example.com",
			"nom": "Doe",
			"prenom": "John",
			"date_creation": "2024-01-01 12:00:00",
			"particulier": {
				"ville_habituelle": "Paris",
				"code_postal": "75001"
			},
			"livreur": {
				"note_moyenne": 4.5,
				"numero_permis": "123456"
			}
		}
	]
}
```

### GET `/users/{id}`

**Description** : Récupère les détails d'un utilisateur spécifique.

**Paramètres URL** :

- `id` : ID de l'utilisateur

**Paramètres de requête optionnels** :

- `create_prestataire=true` : Auto-crée l'entité prestataire si elle n'existe pas

**Réponse** :

```json
{
	"status": "success",
	"data": {
		"id": 1,
		"email": "user@example.com",
		"nom": "Doe",
		"prenom": "John",
		"date_naissance": "1990-01-01",
		"date_creation_compte": "2024-01-01 12:00:00",
		"available_dashboards": {
			"particulier": true,
			"livreur": true,
			"prestataire": false,
			"commercant": false,
			"admin": false
		},
		"available_types": ["particulier", "livreur"],
		"particulier": {
			"ville_habituelle": "Paris",
			"code_postal": "75001"
		}
	}
}
```

### GET `/users/{id}/profile`

**Description** : Récupère le profil de l'utilisateur (auto-crée l'entité PARTICULIER si nécessaire).

### PUT `/users/{id}`

**Description** : Met à jour les informations d'un utilisateur.

**Corps de la requête** :

```json
{
	"email": "newemail@example.com",
	"nom": "NewNom",
	"prenom": "NewPrenom",
	"date_naissance": "1990-01-01",
	"particulier": {
		"ville_habituelle": "Lyon",
		"code_postal": "69000"
	}
}
```

### POST `/users`

**Description** : Crée un nouveau compte utilisateur.

**Corps de la requête** :

```json
{
	"email": "user@example.com",
	"nom": "Doe",
	"prenom": "John",
	"date_naissance": "1990-01-01",
	"password": "motdepasse"
}
```

### DELETE `/users/{id}`

**Description** : Supprime un utilisateur.

### Gestion des rôles

#### POST `/users/{id}/add-particulier`

**Description** : Ajoute le rôle particulier à un utilisateur.

#### POST `/users/{id}/add-prestataire`

**Description** : Ajoute le rôle prestataire à un utilisateur.

#### POST `/users/{id}/add-livreur`

**Description** : Ajoute le rôle livreur à un utilisateur.

#### POST `/users/{id}/add-commercant`

**Description** : Ajoute le rôle commerçant à un utilisateur.

#### DELETE `/users/{id}/remove-{role}`

**Description** : Supprime un rôle spécifique (`particulier`, `prestataire`, `livreur`, `commercant`).

### GET `/users/{id}/stats`

**Description** : Récupère les statistiques d'un utilisateur.

---

## Gestion des annonces

### GET `/annonces`

**Description** : Récupère la liste des annonces.

**Paramètres de requête** :

- `user_id` : Filtrer par utilisateur
- `page` : Numéro de page (défaut: 1)
- `limit` : Nombre d'éléments par page (défaut: 10)

**Réponse** :

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"titre": "Livraison urgente",
			"description": "Besoin d'une livraison rapide",
			"prix": 25.5,
			"statut": "en_attente",
			"type": "livraison",
			"timestamp_upload": "2024-01-01 12:00:00",
			"auteur": {
				"id": 1,
				"nom": "Doe",
				"prenom": "John",
				"email": "user@example.com"
			},
			"lieu_depart": {
				"id": 1,
				"ville": "Paris",
				"code_postal": "75001",
				"adresse": "123 Rue de Rivoli"
			},
			"details": {
				"lieu_arrivee": {
					"ville": "Lyon",
					"code_postal": "69000"
				},
				"colis": { "id": 1, "nom": "Colis fragile" }
			}
		}
	]
}
```

### GET `/annonces/livraisons`

**Description** : Récupère uniquement les annonces de livraison.

### GET `/annonces/prestataires`

**Description** : Récupère uniquement les annonces de prestation.

### GET `/annonces/trajets`

**Description** : Récupère uniquement les annonces de trajet.

### POST `/annonces/livraisons`

**Description** : Crée une nouvelle annonce de livraison.

**Corps de la requête** :

```json
{
	"titre": "Livraison urgente",
	"description": "Description détaillée",
	"prix": 25.5,
	"date_heure_debut_intervalle": "2024-01-15 09:00:00",
	"date_heure_fin_intervalle": "2024-01-15 18:00:00",
	"lieu_depart_id": 1,
	"lieu_arrivee_id": 2,
	"colis_id": 1,
	"auteur_id": 1
}
```

### POST `/annonces/prestataires`

**Description** : Crée une nouvelle annonce de prestation.

**Corps de la requête** :

```json
{
	"titre": "Service de nettoyage",
	"description": "Nettoyage professionnel",
	"prix": 50.0,
	"date_heure_debut_intervalle": "2024-01-15 14:00:00",
	"date_heure_fin_intervalle": "2024-01-15 17:00:00",
	"lieu_depart_id": 1,
	"type_prestation_id": 1,
	"auteur_id": 1
}
```

### POST `/annonces/trajets`

**Description** : Crée une nouvelle annonce de trajet.

**Corps de la requête** :

```json
{
	"titre": "Covoiturage Paris-Lyon",
	"description": "Trajet confortable",
	"prix": 30.0,
	"date_heure_debut_intervalle": "2024-01-15 08:00:00",
	"lieu_depart_id": 1,
	"lieu_destination_id": 2,
	"nombre_passager": 3,
	"auteur_id": 1
}
```

### GET `/annonces/{id}`

**Description** : Récupère les détails d'une annonce spécifique.

### PUT `/annonces/livraisons/{id}`

**Description** : Met à jour une annonce de livraison.

### PUT `/annonces/prestataires/{id}`

**Description** : Met à jour une annonce de prestation.

### PUT `/annonces/trajets/{id}`

**Description** : Met à jour une annonce de trajet.

### DELETE `/annonces/{id}`

**Description** : Supprime une annonce.

### GET `/annonces/prestataires/available`

**Description** : Récupère les annonces de prestation disponibles pour un prestataire.

**Paramètres de requête** :

- `prestataire_id` : ID du prestataire

### POST `/annonces/prestataires/{id}/accept`

**Description** : Permet à un prestataire d'accepter une annonce.

**Corps de la requête** :

```json
{
	"prestataire_id": 1,
	"message": "Je suis disponible pour cette prestation"
}
```

### GET `/annonces/prestataires/{id}/details`

**Description** : Récupère les détails d'une annonce de prestation.

---

## Gestion des lieux

### GET `/lieux`

**Description** : Récupère la liste des lieux connus.

**Paramètres de requête** :

- `page` : Numéro de page (défaut: 1)
- `limit` : Nombre d'éléments par page (défaut: 50, max: 100)
- `user_id` : Priorité aux lieux de l'utilisateur

**Réponse** :

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"pays": "France",
			"region": "Île-de-France",
			"ville": "Paris",
			"nom_rue": "Rue de Rivoli",
			"num_rue": 123,
			"code_postal": "75001",
			"description": "Près du Louvre",
			"compte_submit_id": 1,
			"adresse_complete": "123 Rue de Rivoli, Paris 75001"
		}
	],
	"pagination": {
		"page": 1,
		"limit": 50,
		"total": 25
	}
}
```

### GET `/lieux/{id}`

**Description** : Récupère les détails d'un lieu spécifique.

### POST `/lieux`

**Description** : Crée un nouveau lieu.

**Corps de la requête** :

```json
{
	"pays": "France",
	"region": "Île-de-France",
	"ville": "Paris",
	"nom_rue": "Avenue des Champs-Élysées",
	"num_rue": 100,
	"code_postal": "75008",
	"description": "Centre commercial",
	"compte_submit_id": 1
}
```

### PUT `/lieux/{id}`

**Description** : Met à jour un lieu existant.

### DELETE `/lieux/{id}`

**Description** : Supprime un lieu.

### GET `/lieux/user/{userId}`

**Description** : Récupère les lieux créés par un utilisateur spécifique.

### GET `/lieux/search`

**Description** : Recherche des lieux par critères.

**Paramètres de requête** :

- `ville` : Filtrer par ville
- `code_postal` : Filtrer par code postal
- `region` : Filtrer par région

---

## Gestion des colis

### GET `/colis`

**Description** : Récupère la liste des colis.

**Paramètres de requête** :

- `page` : Numéro de page
- `limit` : Nombre d'éléments par page
- `user_id` : Priorité aux colis de l'utilisateur

**Réponse** :

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"nom": "Colis fragile",
			"hauteur": 30.5,
			"longueur": 40.0,
			"largeur": 25.0,
			"poids": 2.5,
			"couleur_maj": "Rouge",
			"materiau_maj": "Carton",
			"fragile": true,
			"infos": "Manipuler avec précaution",
			"compte_submit_id": 1,
			"description_complete": "Colis fragile (2.5kg, fragile)",
			"is_user_colis": true
		}
	]
}
```

### GET `/colis/{id}`

**Description** : Récupère les détails d'un colis spécifique.

### POST `/colis`

**Description** : Crée un nouveau colis.

**Corps de la requête** :

```json
{
	"nom": "Électronique",
	"hauteur": 15.0,
	"longueur": 30.0,
	"largeur": 20.0,
	"poids": 1.5,
	"couleur_maj": "Noir",
	"materiau_maj": "Plastique",
	"fragile": true,
	"infos": "Smartphone dans boîte",
	"compte_submit_id": 1
}
```

### PUT `/colis/{id}`

**Description** : Met à jour un colis existant.

### DELETE `/colis/{id}`

**Description** : Supprime un colis.

### GET `/colis/user/{userId}`

**Description** : Récupère les colis créés par un utilisateur spécifique.

---

## Gestion des colis personnels

### GET `/colis-personal`

**Description** : API spécialisée pour les colis personnels de l'utilisateur connecté.

### POST `/colis-personal`

**Description** : Crée un colis personnel pour l'utilisateur connecté.

### PUT `/colis-personal/{id}`

**Description** : Met à jour un colis personnel.

### DELETE `/colis-personal/{id}`

**Description** : Supprime un colis personnel.

---

## Gestion des types de prestation

### GET `/types-prestation`

**Description** : Récupère la liste des types de prestation.

**Paramètres de requête** :

- `user_id` : Filtrer par utilisateur (avec statistiques d'utilisation)
- `page` : Numéro de page
- `limit` : Nombre d'éléments par page

**Réponse** :

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"nom": "Nettoyage",
			"description": "Services de nettoyage professionnel",
			"usage_count": 5
		}
	]
}
```

### GET `/types-prestation/{id}`

**Description** : Récupère les détails d'un type de prestation.

### POST `/types-prestation`

**Description** : Crée un nouveau type de prestation.

**Corps de la requête** :

```json
{
	"nom": "Jardinage",
	"description": "Services d'entretien de jardin"
}
```

### PUT `/types-prestation/{id}`

**Description** : Met à jour un type de prestation.

### DELETE `/types-prestation/{id}`

**Description** : Supprime un type de prestation.

---

## Gestion des livraisons

### GET `/livraisons`

**Description** : Récupère la liste des livraisons en cours.

### GET `/livraisons/{id}`

**Description** : Récupère les détails d'une livraison.

### POST `/livraisons`

**Description** : Crée une nouvelle livraison.

### PATCH `/livraisons/{id}/status`

**Description** : Met à jour le statut d'une livraison.

**Corps de la requête** :

```json
{
	"statut": "en_cours",
	"livreur_id": 1
}
```

### DELETE `/livraisons/{id}`

**Description** : Supprime une livraison.

### GET `/livraisons/by-livreur/{livreur_id}`

**Description** : Récupère les livraisons d'un livreur spécifique.

---

## Vérification des dépendances

### GET `/dependencies/lieu/{id}`

**Description** : Vérifie les dépendances d'un lieu avant suppression.

### GET `/dependencies/colis/{id}`

**Description** : Vérifie les dépendances d'un colis avant suppression.

### GET `/dependencies/type-prestation/{id}`

**Description** : Vérifie les dépendances d'un type de prestation avant suppression.

### POST `/dependencies/bulk-check`

**Description** : Vérifie les dépendances de plusieurs éléments en lot.

---

## Codes de statut HTTP

- **200 OK** : Requête réussie
- **201 Created** : Ressource créée avec succès
- **400 Bad Request** : Données de requête invalides
- **401 Unauthorized** : Non authentifié
- **404 Not Found** : Ressource non trouvée
- **500 Internal Server Error** : Erreur serveur

## Gestion des erreurs

Toutes les erreurs retournent un format JSON cohérent :

```json
{
	"status": "error",
	"message": "Description de l'erreur"
}
```

## Logging

L'API utilise le service `ApiLoggerService` pour enregistrer toutes les actions importantes (création, modification, suppression) avec les détails suivants :

- Type d'action
- Entité affectée
- Utilisateur responsable
- Données de contexte

## Notes importantes

1. **Session PHP** : L'API utilise les sessions PHP pour l'authentification (pas de JWT)
2. **Pagination** : Limitée à 100 éléments maximum par page
3. **Validation** : Toutes les données sont validées côté serveur
4. **Relations** : Les entités liées sont automatiquement chargées et formatées
5. **Soft Delete** : Certaines entités utilisent un système de statut plutôt qu'une suppression physique
