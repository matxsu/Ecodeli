# 🚀 Documentation API EcoDeli

## Vue d'ensemble

L'API EcoDeli fournit un accès programmatique complet aux fonctionnalités de la plateforme. Cette documentation couvre tous les endpoints disponibles pour la gestion des lieux, colis et données personnelles.

### Base URL

```
https://votre-domaine.com/api
```

### Authentification

La plupart des endpoints nécessitent une authentification par session. L'utilisateur doit être connecté pour accéder aux endpoints protégés.

---

## 📍 API des Lieux (LieuxApiController)

### 1. Lister les lieux

**Endpoint :** `GET /api/lieux`

**Description :** Récupère la liste des lieux avec pagination et filtrage optionnel.

**Paramètres de requête :**

- `page` (int, optionnel) : Numéro de page (défaut: 1)
- `limit` (int, optionnel) : Nombre d'éléments par page (défaut: 50, max: 100)
- `user_id` (int, optionnel) : ID utilisateur pour prioriser ses lieux

**Exemple de requête :**

```bash
curl -X GET "https://votre-domaine.com/api/lieux?page=1&limit=20&user_id=123"
```

**Réponse de succès (200) :**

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
			"num_rue": 15,
			"code_postal": "75001",
			"description": "Proche du Louvre",
			"compte_submit_id": 123,
			"adresse_complete": "15 Rue de Rivoli, Paris 75001"
		}
	],
	"pagination": {
		"page": 1,
		"limit": 20,
		"total": 1
	}
}
```

### 2. Récupérer un lieu spécifique

**Endpoint :** `GET /api/lieux/{id}`

**Description :** Récupère les détails d'un lieu par son ID.

**Paramètres :**

- `id` (int) : ID du lieu

**Exemple de requête :**

```bash
curl -X GET "https://votre-domaine.com/api/lieux/1"
```

**Réponse de succès (200) :**

```json
{
	"status": "success",
	"data": {
		"id": 1,
		"pays": "France",
		"region": "Île-de-France",
		"ville": "Paris",
		"nom_rue": "Rue de Rivoli",
		"num_rue": 15,
		"code_postal": "75001",
		"description": "Proche du Louvre",
		"compte_submit_id": 123,
		"adresse_complete": "15 Rue de Rivoli, Paris 75001"
	}
}
```

### 3. Créer un nouveau lieu

**Endpoint :** `POST /api/lieux`

**Description :** Crée un nouveau lieu.

**Corps de la requête (JSON) :**

```json
{
	"pays": "France",
	"region": "Île-de-France",
	"ville": "Lyon",
	"nom_rue": "Rue de la République",
	"num_rue": 25,
	"code_postal": "69002",
	"description": "Centre ville",
	"compte_submit_id": 123
}
```

**Champs requis :**

- `pays` (string)
- `region` (string)
- `ville` (string)
- `nom_rue` (string)
- `num_rue` (int)
- `code_postal` (string, 5 chiffres)
- `compte_submit_id` (int)

**Champs optionnels :**

- `description` (string)

**Exemple de requête :**

```bash
curl -X POST "https://votre-domaine.com/api/lieux" \
  -H "Content-Type: application/json" \
  -d '{
    "pays": "France",
    "region": "Auvergne-Rhône-Alpes",
    "ville": "Lyon",
    "nom_rue": "Rue de la République",
    "num_rue": 25,
    "code_postal": "69002",
    "description": "Centre ville",
    "compte_submit_id": 123
  }'
```

**Réponse de succès (201) :**

```json
{
	"status": "success",
	"message": "Lieu créé avec succès",
	"data": {
		"id": 2,
		"pays": "France",
		"region": "Auvergne-Rhône-Alpes",
		"ville": "Lyon",
		"nom_rue": "Rue de la République",
		"num_rue": 25,
		"code_postal": "69002",
		"description": "Centre ville",
		"compte_submit_id": 123,
		"adresse_complete": "25 Rue de la République, Lyon 69002"
	}
}
```

### 4. Mettre à jour un lieu

**Endpoint :** `PUT /api/lieux/{id}`

**Description :** Met à jour un lieu existant (seul le propriétaire peut modifier).

**Paramètres :**

- `id` (int) : ID du lieu

**Corps de la requête (JSON) :**

```json
{
	"pays": "France",
	"region": "Auvergne-Rhône-Alpes",
	"ville": "Lyon",
	"nom_rue": "Place Bellecour",
	"num_rue": 1,
	"code_postal": "69002",
	"description": "Grande place piétonne"
}
```

**Exemple de requête :**

```bash
curl -X PUT "https://votre-domaine.com/api/lieux/2" \
  -H "Content-Type: application/json" \
  -d '{
    "ville": "Lyon",
    "nom_rue": "Place Bellecour",
    "num_rue": 1,
    "description": "Grande place piétonne"
  }'
```

### 5. Supprimer un lieu

**Endpoint :** `DELETE /api/lieux/{id}`

**Description :** Supprime un lieu (seul le propriétaire peut supprimer).

**Paramètres :**

- `id` (int) : ID du lieu

**Exemple de requête :**

```bash
curl -X DELETE "https://votre-domaine.com/api/lieux/2"
```

### 6. Rechercher des lieux

**Endpoint :** `GET /api/lieux/search`

**Description :** Recherche des lieux par critères.

**Paramètres de requête :**

- `q` (string) : Terme de recherche
- `ville` (string, optionnel) : Filtrer par ville
- `code_postal` (string, optionnel) : Filtrer par code postal

**Exemple de requête :**

```bash
curl -X GET "https://votre-domaine.com/api/lieux/search?q=paris&ville=Paris"
```

---

## 📦 API des Colis Personnels (ColisPersonalApiController)

### 1. Créer un colis personnel

**Endpoint :** `POST /api/colis-personal`

**Description :** Crée un nouveau colis dans la bibliothèque personnelle de l'utilisateur connecté.

**Corps de la requête (Form Data) :**

- `nom` (string, requis) : Nom du colis
- `hauteur` (float, requis) : Hauteur en cm
- `longueur` (float, requis) : Longueur en cm
- `largeur` (float, requis) : Largeur en cm
- `poids` (float, requis) : Poids en kg
- `infos` (string, optionnel) : Informations supplémentaires
- `fragile` (boolean, optionnel) : Indique si le colis est fragile

**Exemple de requête :**

```bash
curl -X POST "https://votre-domaine.com/api/colis-personal" \
  -d "nom=Ordinateur portable" \
  -d "hauteur=3.0" \
  -d "longueur=35.0" \
  -d "largeur=25.0" \
  -d "poids=2.5" \
  -d "infos=MacBook Pro 13 pouces" \
  -d "fragile=true"
```

**Réponse de succès (201) :**

```json
{
	"status": "success",
	"message": "Colis créé avec succès",
	"data": {
		"id": 1,
		"nom": "Ordinateur portable",
		"hauteur": 3.0,
		"longueur": 35.0,
		"largeur": 25.0,
		"poids": 2.5,
		"infos": "MacBook Pro 13 pouces",
		"fragile": true
	}
}
```

### 2. Mettre à jour un colis personnel

**Endpoint :** `PUT /api/colis-personal/{id}`

**Description :** Met à jour un colis existant (seul le propriétaire peut modifier).

**Paramètres :**

- `id` (int) : ID du colis

**Corps de la requête (Form Data) :**

```
nom=Ordinateur portable mis à jour
hauteur=3.2
poids=2.8
infos=MacBook Pro 13 pouces - version 2024
```

**Exemple de requête :**

```bash
curl -X PUT "https://votre-domaine.com/api/colis-personal/1" \
  -d "nom=Ordinateur portable mis à jour" \
  -d "hauteur=3.2" \
  -d "poids=2.8" \
  -d "infos=MacBook Pro 13 pouces - version 2024"
```

**Réponse de succès (200) :**

```json
{
	"status": "success",
	"message": "Colis modifié avec succès",
	"data": {
		"id": 1,
		"nom": "Ordinateur portable mis à jour",
		"hauteur": 3.2,
		"longueur": 35.0,
		"largeur": 25.0,
		"poids": 2.8,
		"infos": "MacBook Pro 13 pouces - version 2024",
		"fragile": true
	}
}
```

### 3. Supprimer un colis personnel

**Endpoint :** `DELETE /api/colis-personal/{id}`

**Description :** Supprime un colis de la bibliothèque personnelle.

**Paramètres :**

- `id` (int) : ID du colis

**Exemple de requête :**

```bash
curl -X DELETE "https://votre-domaine.com/api/colis-personal/1"
```

**Réponse de succès (200) :**

```json
{
	"status": "success",
	"message": "Colis supprimé avec succès"
}
```

---

## 🔒 Gestion des Erreurs

### Codes de statut HTTP

- **200 OK** : Requête réussie
- **201 Created** : Ressource créée avec succès
- **400 Bad Request** : Données de requête invalides
- **401 Unauthorized** : Authentification requise
- **403 Forbidden** : Accès interdit (propriété)
- **404 Not Found** : Ressource non trouvée
- **500 Internal Server Error** : Erreur serveur

### Format des erreurs

```json
{
	"status": "error",
	"message": "Description de l'erreur"
}
```

### Exemples d'erreurs courantes

**Champ requis manquant :**

```json
{
	"status": "error",
	"message": "Le champ 'nom' est requis"
}
```

**Utilisateur non authentifié :**

```json
{
	"status": "error",
	"message": "Utilisateur non authentifié"
}
```

**Accès interdit :**

```json
{
	"status": "error",
	"message": "Vous n'êtes pas autorisé à modifier ce colis"
}
```

**Validation échouée :**

```json
{
	"status": "error",
	"message": "Le code postal doit contenir 5 chiffres"
}
```

---

## 📝 Validation des Données

### Lieux

- **Code postal** : Exactement 5 chiffres
- **Numéro de rue** : Nombre entier positif
- **Champs texte** : Non vides pour les champs requis

### Colis

- **Dimensions** : Nombres positifs
- **Poids** : Nombre positif
- **Nom** : Chaîne non vide

---

## 🔐 Sécurité

### Authentification

- Session utilisateur requise pour la plupart des endpoints
- Vérification de l'identité à chaque requête

### Autorisation

- Les utilisateurs ne peuvent modifier que leurs propres données
- Vérification de propriété avant modification/suppression

### Validation

- Tous les inputs sont validés côté serveur
- Protection contre les injections XSS et SQL

---

## 📊 Logging et Audit

### Journalisation automatique

- Toutes les créations, modifications et suppressions sont loggées
- Informations d'audit incluant utilisateur, timestamp et données

### Service ApiLoggerService

- Log de création : `logCreate(entity, id, user, data)`
- Log de modification : `logUpdate(entity, id, user, oldData, newData)`
- Log de suppression : `logDelete(entity, id, user, data)`

---

## 💡 Bonnes Pratiques

### Utilisation de l'API

1. **Authentification** : Toujours vérifier l'authentification avant les requêtes
2. **Gestion d'erreurs** : Implémenter une gestion robuste des erreurs
3. **Validation** : Valider les données côté client ET serveur
4. **Pagination** : Utiliser la pagination pour les listes importantes

### Performance

1. **Limite de résultats** : Ne pas dépasser 100 éléments par page
2. **Cache** : Mettre en cache les données statiques
3. **Requêtes ciblées** : Utiliser les filtres pour réduire les données

### Intégration

1. **Tests** : Tester tous les endpoints avant production
2. **Documentation** : Maintenir la documentation à jour
3. **Monitoring** : Surveiller les performances et erreurs
4. **Versioning** : Planifier les évolutions de l'API

---

## 🛠️ Exemples d'Intégration

### JavaScript/Fetch

```javascript
// Créer un lieu
async function creerLieu(lieuData) {
	try {
		const response = await fetch("/api/lieux", {
			method: "POST",
			headers: {
				"Content-Type": "application/json"
			},
			body: JSON.stringify(lieuData)
		});

		const result = await response.json();

		if (result.status === "success") {
			console.log("Lieu créé:", result.data);
			return result.data;
		} else {
			throw new Error(result.message);
		}
	} catch (error) {
		console.error("Erreur:", error.message);
		throw error;
	}
}
```

### PHP/cURL

```php
function creerColis($colisData) {
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, 'https://votre-domaine.com/api/colis-personal');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($colisData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($response, true);

    if ($httpCode === 201 && $data['status'] === 'success') {
        return $data['data'];
    } else {
        throw new Exception($data['message'] ?? 'Erreur inconnue');
    }
}
```

---

## 📞 Support

Pour toute question concernant l'API, veuillez consulter :

- Cette documentation
- Les logs d'erreur de l'application
- L'équipe de développement EcoDeli
