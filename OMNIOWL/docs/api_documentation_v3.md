# API Documentation v3 - EcoDeli Crowdshipping Platform

## Vue d'ensemble

L'API EcoDeli v3 est une API RESTful complète qui gère tous les aspects de la plateforme de crowdshipping. Cette version respecte l'architecture API-first où tous les contrôleurs web utilisent exclusivement les APIs pour l'accès aux données.

### URL de base

```
http://localhost:727/api
```

### Format de réponse

Toutes les réponses de l'API suivent ce format standard :

```json
{
	"status": "success|error",
	"message": "Message descriptif",
	"data": {}, // Données de la réponse
	"pagination": {}, // Si applicable
	"meta": {} // Métadonnées additionnelles
}
```

### Codes de statut HTTP

- `200` : Succès
- `201` : Créé avec succès
- `400` : Requête invalide
- `401` : Non authentifié
- `403` : Accès interdit
- `404` : Ressource non trouvée
- `422` : Entité non traitable (erreurs de validation)
- `500` : Erreur serveur interne

---

## 1. Authentification

### POST /api/auth/login

Authentification des utilisateurs.

**Paramètres :**

```json
{
	"email": "user@example.com",
	"password": "password123"
}
```

**Réponse :**

```json
{
	"status": "success",
	"message": "Connexion réussie",
	"data": {
		"user": {
			"id": 1,
			"email": "user@example.com",
			"nom": "Dupont",
			"prenom": "Jean",
			"date_creation_compte": "2024-01-15T10:30:00Z",
			"available_types": ["particulier", "livreur"]
		},
		"token": "jwt_token_here" // Si JWT implémenté
	}
}
```

---

## 2. Gestion des Utilisateurs

### GET /api/users

Récupérer la liste des utilisateurs.

**Paramètres de requête :**

- `page` (int) : Numéro de page (défaut: 1)
- `limit` (int) : Nombre d'éléments par page (défaut: 20)
- `search` (string) : Recherche par nom/email
- `type` (string) : Filtrer par type d'utilisateur

**Réponse :**

```json
{
    "status": "success",
    "data": [
        {
            "id": 1,
            "email": "user@example.com",
            "nom": "Dupont",
            "prenom": "Jean",
            "date_naissance": "1990-05-15",
            "date_creation_compte": "2024-01-15T10:30:00Z",
            "particulier": {...},
            "livreur": {...},
            "prestataire": {...},
            "commercant": {...},
            "admin": {...}
        }
    ],
    "pagination": {
        "current_page": 1,
        "total_pages": 5,
        "per_page": 20,
        "total_items": 95
    }
}
```

### GET /api/users/{id}

Récupérer un utilisateur spécifique.

### GET /api/users/{id}/stats

Récupérer les statistiques d'un utilisateur.

**Réponse :**

```json
{
	"status": "success",
	"data": {
		"user_id": 1,
		"annonces_count": 25,
		"livraisons_count": 12,
		"prestations_count": 8,
		"note_moyenne": 4.7,
		"total_revenus": 1250.5
	}
}
```

### POST /api/users

Créer un nouvel utilisateur.

### PUT /api/users/{id}

Mettre à jour un utilisateur.

### DELETE /api/users/{id}

Supprimer un utilisateur.

---

## 3. Gestion des Annonces

### GET /api/annonces

Récupérer les annonces.

**Paramètres de requête :**

- `user_id` (int) : Filtrer par utilisateur
- `type` (string) : livraison|prestation|trajet
- `status` (string) : active|inactive|completed
- `lieu_depart` (int) : ID du lieu de départ
- `lieu_arrivee` (int) : ID du lieu d'arrivée
- `prix_min` (float) : Prix minimum
- `prix_max` (float) : Prix maximum
- `date_debut` (date) : Date de début
- `date_fin` (date) : Date de fin
- `page` (int) : Pagination
- `limit` (int) : Limite par page

**Réponse :**

```json
{
    "status": "success",
    "data": [
        {
            "id": 1,
            "titre": "Livraison Paris-Lyon",
            "description": "Transport de colis urgent",
            "prix": 45.00,
            "statut": "active",
            "type": "livraison",
            "timestamp_upload": "2024-01-15T10:30:00Z",
            "date_heure_debut_intervalle": "2024-01-20T08:00:00Z",
            "date_heure_fin_intervalle": "2024-01-20T18:00:00Z",
            "auteur": {
                "id": 1,
                "nom": "Dupont",
                "prenom": "Jean",
                "email": "jean.dupont@example.com"
            },
            "lieu_depart": {
                "id": 1,
                "ville": "Paris",
                "code_postal": "75001",
                "adresse": "Place Vendôme"
            },
            "details": {
                // Détails spécifiques selon le type
                "lieu_arrivee": {...}, // Pour livraisons et trajets
                "colis": {...}, // Pour livraisons
                "type_prestation": {...}, // Pour prestations
                "nb_places": 3 // Pour trajets
            }
        }
    ]
}
```

### GET /api/annonces/{id}

Récupérer une annonce spécifique avec tous ses détails.

### POST /api/annonces

Créer une nouvelle annonce.

**Paramètres :**

```json
{
	"type": "livraison|prestation|trajet",
	"titre": "Titre de l'annonce",
	"description": "Description détaillée",
	"prix": 45.0,
	"date_debut": "2024-01-20T08:00:00Z",
	"date_fin": "2024-01-20T18:00:00Z",
	"lieu_depart_id": 1,
	"user_id": 1,
	// Champs spécifiques selon le type
	"lieu_arrivee_id": 2, // Pour livraisons et trajets
	"colis_id": 1, // Pour livraisons
	"type_prestation_id": 1, // Pour prestations
	"nb_places": 3 // Pour trajets
}
```

### PUT /api/annonces/{id}

Mettre à jour une annonce.

### DELETE /api/annonces/{id}

Supprimer une annonce.

---

## 4. Gestion des Lieux

### GET /api/lieux

Récupérer les lieux connus.

**Paramètres de requête :**

- `user_id` (int) : Filtrer par utilisateur créateur
- `ville` (string) : Filtrer par ville
- `code_postal` (string) : Filtrer par code postal
- `limit` (int) : Limite de résultats
- `search` (string) : Recherche textuelle

**Réponse :**

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"ville": "Paris",
			"code_postal": "75001",
			"adresse": "Place Vendôme",
			"latitude": 48.8566,
			"longitude": 2.3522,
			"compte_submit": {
				"id": 1,
				"nom": "Dupont",
				"prenom": "Jean"
			},
			"usage_stats": {
				"utilisations_depart": 15,
				"utilisations_arrivee": 23
			}
		}
	]
}
```

### GET /api/lieux/stats

Récupérer les lieux avec leurs statistiques d'utilisation.

### GET /api/lieux/{id}

Récupérer un lieu spécifique.

### POST /api/lieux

Créer un nouveau lieu.

### PUT /api/lieux/{id}

Mettre à jour un lieu.

### DELETE /api/lieux/{id}

Supprimer un lieu.

---

## 5. Gestion des Colis

### GET /api/colis

Récupérer les colis (usage administratif).

### GET /api/colis-personal

Récupérer les colis d'un utilisateur spécifique.

**Paramètres de requête :**

- `user_id` (int) : ID de l'utilisateur (requis)
- `limit` (int) : Limite de résultats

**Réponse :**

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"nom": "Colis fragile",
			"description": "Objet en verre",
			"poids": 2.5,
			"dimensions": "30x20x15",
			"valeur": 150.0,
			"fragile": true,
			"compte_submit": {
				"id": 1,
				"nom": "Dupont",
				"prenom": "Jean"
			},
			"usage_stats": {
				"utilisations": 3
			}
		}
	]
}
```

### GET /api/colis-personal/stats

Récupérer les colis avec leurs statistiques d'utilisation.

### POST /api/colis

Créer un nouveau colis.

### PUT /api/colis/{id}

Mettre à jour un colis.

### DELETE /api/colis/{id}

Supprimer un colis.

---

## 6. Types de Prestation

### GET /api/types-prestation

Récupérer les types de prestation disponibles.

**Paramètres de requête :**

- `user_id` (int) : Filtrer ceux créés par l'utilisateur
- `actif` (bool) : Filtrer par statut actif

**Réponse :**

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"nom": "Plomberie",
			"description": "Services de plomberie générale",
			"prix_base": 50.0,
			"duree_moyenne": "02:00:00",
			"actif": true,
			"compte_submit": {
				"id": 1,
				"nom": "Martin",
				"prenom": "Pierre"
			},
			"usage_stats": {
				"utilisations": 25,
				"note_moyenne": 4.6
			}
		}
	]
}
```

### POST /api/types-prestation

Créer un nouveau type de prestation.

### PUT /api/types-prestation/{id}

Mettre à jour un type de prestation.

### DELETE /api/types-prestation/{id}

Supprimer un type de prestation.

---

## 7. Gestion des Livraisons

### GET /api/livraisons

Récupérer toutes les livraisons.

**Réponse :**

```json
{
	"status": "success",
	"data": [
		{
			"id": 1,
			"nom": "Dupont",
			"prenom": "Jean",
			"telephone": "0123456789",
			"adresse_livraison": "123 Rue de la Paix, Paris",
			"point_relais": "Relais Pickup",
			"instructions_client": "Sonnez 2 fois",
			"type_colis": "Fragile",
			"poids_colis": 2.5,
			"nom_expediteur": "Martin",
			"prenom_expediteur": "Pierre",
			"telephone_expediteur": "0987654321",
			"adresse_expediteur": "456 Avenue des Champs",
			"instructions_expediteur": "Emballer soigneusement",
			"date_creation": "2024-01-15T10:30:00Z",
			"statut": "en_attente"
		}
	]
}
```

### GET /api/livraisons/{id}

Récupérer une livraison spécifique.

### POST /api/livraisons

Créer une nouvelle demande de livraison.

### PUT /api/livraisons/{id}

Mettre à jour une livraison.

### DELETE /api/livraisons/{id}

Supprimer une livraison.

---

## 8. Logging et Audit

Toutes les opérations de modification (POST, PUT, DELETE) sont automatiquement loggées dans la table LOGS via l'ApiLoggerService.

### Structure des logs

```json
{
    "id": 1,
    "table_name": "ANNONCES",
    "record_id": 123,
    "action": "CREATE|UPDATE|DELETE",
    "user_id": 1,
    "old_data": {...}, // Pour UPDATE et DELETE
    "new_data": {...}, // Pour CREATE et UPDATE
    "timestamp": "2024-01-15T10:30:00Z",
    "ip_address": "192.168.1.100",
    "user_agent": "Mozilla/5.0..."
}
```

---

## 9. Gestion des Erreurs

### Erreurs de validation

```json
{
	"status": "error",
	"message": "Erreurs de validation",
	"errors": {
		"email": ["L'email est requis", "Format d'email invalide"],
		"prix": ["Le prix doit être supérieur à 0"]
	}
}
```

### Erreurs d'authentification

```json
{
	"status": "error",
	"message": "Accès non autorisé",
	"code": "UNAUTHORIZED"
}
```

### Erreurs de ressource non trouvée

```json
{
	"status": "error",
	"message": "Ressource non trouvée",
	"code": "NOT_FOUND"
}
```

---

## 10. Sécurité

### Authentification

- Session-based authentication via Symfony
- Protection CSRF sur les formulaires web
- Validation des permissions utilisateur

### Validation des données

- Validation stricte des types de données
- Sanitization des entrées utilisateur
- Protection contre l'injection SQL via Doctrine ORM

### Logging

- Toutes les actions sont loggées avec :
     - Identifiant utilisateur
     - Adresse IP
     - User-Agent
     - Timestamp
     - Données modifiées

---

## 11. Performance et Optimisation

### Pagination

- Limite par défaut : 20 éléments
- Limite maximale : 100 éléments
- Pagination via `page` et `limit`

### Cache

- Cache des requêtes fréquentes
- Invalidation automatique lors des modifications

### Optimisations des requêtes

- Eager loading des relations fréquemment utilisées
- Index de base de données sur les champs de recherche

---

## 12. Versions et Compatibilité

### Version actuelle : v3

- Architecture API-first complète
- Logging automatique de toutes les modifications
- Support complet de tous les types d'utilisateurs
- Gestion avancée des annonces (livraisons, prestations, trajets)

### Changements depuis v2

- Refactorisation complète vers l'architecture API-first
- Ajout du logging automatique via ApiLoggerService
- Amélioration des statistiques et métadonnées
- Optimisation des performances
- Meilleure gestion des erreurs
