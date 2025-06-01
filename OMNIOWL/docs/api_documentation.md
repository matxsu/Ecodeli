# OMNIOWL API Documentation

This document describes the REST API endpoints available for the EcoDeli CrowdShipping platform.

## Authentication

### Login

- **URL**: `/api/auth/login`
- **Method**: `POST`
- **Request Body**:
     ```json
     {
     	"email": "user@example.com",
     	"password": "password123"
     }
     ```
- **Response Success** (200 OK):
     ```json
     {
     	"message": "Connexion réussie",
     	"user": {
     		"id": 1,
     		"email": "user@example.com",
     		"nom": "Doe",
     		"prenom": "John",
     		"isAdmin": false,
     		"isCommercant": false,
     		"isLivreur": false,
     		"isPrestataire": false,
     		"isParticulier": true,
     		"roles": ["ROLE_USER", "ROLE_PARTICULIER"]
     	}
     }
     ```
- **Response Error** (401 Unauthorized):
     ```json
     {
     	"message": "Email ou mot de passe incorrect"
     }
     ```

### Register

- **URL**: `/api/auth/register`
- **Method**: `POST`
- **Request Body**:
     ```json
     {
     	"email": "new_user@example.com",
     	"password": "password123",
     	"nom": "Smith",
     	"prenom": "Jane",
     	"date_naissance": "1990-01-01",
     	"account_type": "particulier",
     	"ville_habituelle": "Paris",
     	"code_postal": "75001"
     }
     ```
- **Response Success** (201 Created):
     ```json
     {
     	"message": "Compte créé avec succès",
     	"id": 1
     }
     ```
- **Response Error** (400 Bad Request):
     ```json
     {
     	"message": "Tous les champs sont requis"
     }
     ```

### Request Role

- **URL**: `/api/auth/request-role`
- **Method**: `POST`
- **Authentication**: Required
- **Request Body**:
     ```json
     {
     	"role": "prestataire"
     }
     ```
     or
     ```json
     {
     	"role": "livreur",
     	"numero_permis": "123ABC456"
     }
     ```
- **Response Success** (200 OK):
     ```json
     {
     	"message": "Vous êtes maintenant prestataire"
     }
     ```
- **Response Error** (401 Unauthorized):
     ```json
     {
     	"message": "Vous devez être connecté pour effectuer cette action"
     }
     ```

## Users API

### Get all users

- **URL**: `/api/users`
- **Method**: `GET`
- **Response**: List of all users with basic information

### Get user by ID

- **URL**: `/api/users/{id}`
- **Method**: `GET`
- **Response**: Detailed information about a specific user

### Create user

- **URL**: `/api/users`
- **Method**: `POST`
- **Request Body**: User information (email, nom, prenom, date_naissance, passwd)
- **Response**: Created user details

### Update user

- **URL**: `/api/users/{id}`
- **Method**: `PUT`
- **Request Body**: Updated user information
- **Response**: Updated user details

### Delete user

- **URL**: `/api/users/{id}`
- **Method**: `DELETE`
- **Response**: Success message

## Annonces API

### Get all annonces

- **URL**: `/api/annonces`
- **Method**: `GET`
- **Response**: List of all announcements with basic information

### Get annonce by ID

- **URL**: `/api/annonces/{id}`
- **Method**: `GET`
- **Response**: Detailed information about a specific announcement

### Get all annonces de livraison

- **URL**: `/api/annonces/livraisons`
- **Method**: `GET`
- **Response**: List of all delivery announcements

### Get all annonces de prestataire

- **URL**: `/api/annonces/prestataires`
- **Method**: `GET`
- **Response**: List of all service provider announcements

### Get all annonces de trajet

- **URL**: `/api/annonces/trajets`
- **Method**: `GET`
- **Response**: List of all trip announcements

### Create annonce de livraison

- **URL**: `/api/annonces/livraisons`
- **Method**: `POST`
- **Request Body**: Delivery announcement information
- **Response**: Created delivery announcement details

### Create annonce de prestataire

- **URL**: `/api/annonces/prestataires`
- **Method**: `POST`
- **Request Body**: Service provider announcement information
- **Response**: Created service provider announcement details

### Create annonce de trajet

- **URL**: `/api/annonces/trajets`
- **Method**: `POST`
- **Request Body**: Trip announcement information
- **Response**: Created trip announcement details

### Delete annonce

- **URL**: `/api/annonces/{id}`
- **Method**: `DELETE`
- **Response**: Success message

## Livraisons API

### Get all livraisons

- **URL**: `/api/livraisons`
- **Method**: `GET`
- **Response**: List of all deliveries with basic information

### Get livraison by ID

- **URL**: `/api/livraisons/{id}`
- **Method**: `GET`
- **Response**: Detailed information about a specific delivery

### Create livraison

- **URL**: `/api/livraisons`
- **Method**: `POST`
- **Request Body**: Delivery information
- **Response**: Created delivery details

### Update livraison status

- **URL**: `/api/livraisons/{id}/status`
- **Method**: `PATCH`
- **Request Body**: New status information
- **Response**: Updated delivery details

### Delete livraison

- **URL**: `/api/livraisons/{id}`
- **Method**: `DELETE`
- **Response**: Success message

### Get livraisons by livreur

- **URL**: `/api/livraisons/by-livreur/{livreur_id}`
- **Method**: `GET`
- **Response**: List of deliveries assigned to a specific delivery person

## Data Formats

### User Object

```json
{
	"id": 1,
	"email": "user@example.com",
	"nom": "Doe",
	"prenom": "John",
	"date_naissance": "1990-01-01",
	"date_creation_compte": "2023-01-01T12:00:00+00:00"
}
```

### Annonce Object

```json
{
	"id": 1,
	"titre": "Livraison de colis",
	"description": "Livraison d'un petit colis",
	"prix": 15.5,
	"timestamp_upload": "2023-05-01T12:00:00+00:00",
	"date_heure_debut_intervalle": "2023-05-02T10:00:00+00:00",
	"date_heure_fin_intervalle": "2023-05-02T18:00:00+00:00",
	"statut": "ACTIVE",
	"auteur": { "id": 1, "nom": "Doe", "prenom": "John" },
	"lieu_depart_connu": { "id": 1, "adresse": "123 Rue Example" }
}
```

### Livraison Object

```json
{
	"id": 1,
	"statut": "EN_COURS",
	"date_prise_en_charge": "2023-05-02T12:00:00+00:00",
	"date_livraison": null,
	"annonce_livraison": { "id": 1 },
	"livreur": { "id": 1, "nom": "Doe", "prenom": "John" }
}
```
