# Documentation API OMNIOWL

## Table des matières

1. [Informations générales](#informations-générales)
2. [Authentification](#authentification)
3. [Annonces](#annonces)
4. [Propositions](#propositions)
5. [Événements](#événements)
6. [Utilisateurs](#utilisateurs)
7. [Colis](#colis)
8. [Lieux](#lieux)
9. [Types de prestation](#types-de-prestation)
10. [Livraisons](#livraisons)
11. [Trajets](#trajets)
12. [Colis personnels](#colis-personnels)
13. [Vérification des dépendances](#vérification-des-dépendances)
14. [Documentation et santé](#documentation-et-santé)

---

## Informations générales

- **Version** : 1.0.0
- **Base URL** : `/api`
- **Format de réponse** : JSON
- **Authentification** : Session-based

### Structure des réponses

```json
{
  "status": "success|error",
  "message": "Message descriptif",
  "data": {...}
}
```

---

## Authentification

### `POST /api/auth/login`

- **Fonction** : Authentification utilisateur
- **Paramètres** :
     - `email` (string, requis) : Adresse e-mail
     - `password` (string, requis) : Mot de passe
- **Réponse** : Informations utilisateur avec rôles disponibles

---

## Annonces

### `GET /api/annonces`

- **Fonction** : Récupérer toutes les annonces ou celles d'un utilisateur
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur pour filtrer
- **Réponse** : Liste des annonces avec détails complets

### `GET /api/annonces/livraisons`

- **Fonction** : Récupérer uniquement les annonces de livraison
- **Réponse** : Liste des annonces de livraison

### `GET /api/annonces/prestataires`

- **Fonction** : Récupérer uniquement les annonces de prestation
- **Réponse** : Liste des annonces de prestation

### `GET /api/annonces/trajets`

- **Fonction** : Récupérer uniquement les annonces de trajet
- **Réponse** : Liste des annonces de trajet

### `POST /api/annonces/livraisons`

- **Fonction** : Créer une nouvelle annonce de livraison
- **Paramètres** :
     - `titre` (string, requis) : Titre de l'annonce
     - `description` (string, requis) : Description
     - `prix` (float, requis) : Prix proposé
     - `lieu_depart_id` (int, requis) : ID du lieu de départ
     - `lieu_arrivee_id` (int, requis) : ID du lieu d'arrivée
     - `colis_id` (int, requis) : ID du colis
     - `date_heure_debut` (datetime, requis) : Date/heure de début
     - `date_heure_fin` (datetime, requis) : Date/heure de fin
- **Réponse** : Annonce créée avec détails

### `POST /api/annonces/prestataires`

- **Fonction** : Créer une nouvelle annonce de prestation
- **Paramètres** :
     - `titre` (string, requis) : Titre de l'annonce
     - `description` (string, requis) : Description
     - `prix` (float, requis) : Prix proposé
     - `lieu_depart_id` (int, requis) : ID du lieu de prestation
     - `type_prestation_id` (int, requis) : ID du type de prestation
     - `date_heure_debut` (datetime, requis) : Date/heure de début
     - `date_heure_fin` (datetime, optionnel) : Date/heure de fin
- **Réponse** : Annonce créée avec détails

### `POST /api/annonces/trajets`

- **Fonction** : Créer une nouvelle annonce de trajet
- **Paramètres** :
     - `titre` (string, requis) : Titre de l'annonce
     - `description` (string, requis) : Description
     - `prix` (float, requis) : Prix proposé
     - `lieu_depart_id` (int, requis) : ID du lieu de départ
     - `lieu_destination_id` (int, requis) : ID du lieu de destination
     - `nb_places` (int, requis) : Nombre de places disponibles
     - `date_heure_debut` (datetime, requis) : Date/heure de début
     - `date_heure_fin` (datetime, requis) : Date/heure de fin
- **Réponse** : Annonce créée avec détails

### `GET /api/annonces/{id}`

- **Fonction** : Récupérer une annonce spécifique
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce
- **Réponse** : Détails complets de l'annonce

### `PUT /api/annonces/livraisons/{id}`

- **Fonction** : Mettre à jour une annonce de livraison
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de livraison
     - `titre` (string, optionnel) : Nouveau titre
     - `description` (string, optionnel) : Nouvelle description
     - `prix` (float, optionnel) : Nouveau prix
     - `lieu_depart_id` (int, optionnel) : Nouveau lieu de départ
     - `lieu_arrivee_id` (int, optionnel) : Nouveau lieu d'arrivée
     - `colis_id` (int, optionnel) : Nouveau colis
     - `date_heure_debut` (datetime, optionnel) : Nouvelle date/heure de début
     - `date_heure_fin` (datetime, optionnel) : Nouvelle date/heure de fin
- **Réponse** : Annonce de livraison mise à jour

### `PUT /api/annonces/prestataires/{id}`

- **Fonction** : Mettre à jour une annonce de prestation
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de prestation
     - `titre` (string, optionnel) : Nouveau titre
     - `description` (string, optionnel) : Nouvelle description
     - `prix` (float, optionnel) : Nouveau prix
     - `lieu_depart_id` (int, optionnel) : Nouveau lieu de prestation
     - `type_prestation_id` (int, optionnel) : Nouveau type de prestation
     - `date_heure_debut` (datetime, optionnel) : Nouvelle date/heure de début
     - `date_heure_fin` (datetime, optionnel) : Nouvelle date/heure de fin
- **Réponse** : Annonce de prestation mise à jour

### `PUT /api/annonces/trajets/{id}`

- **Fonction** : Mettre à jour une annonce de trajet
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de trajet
     - `titre` (string, optionnel) : Nouveau titre
     - `description` (string, optionnel) : Nouvelle description
     - `prix` (float, optionnel) : Nouveau prix
     - `lieu_depart_id` (int, optionnel) : Nouveau lieu de départ
     - `lieu_destination_id` (int, optionnel) : Nouveau lieu de destination
     - `nombre_passager` (int, optionnel) : Nouveau nombre de passagers
     - `date_heure_debut` (datetime, optionnel) : Nouvelle date/heure de début
     - `date_heure_fin` (datetime, optionnel) : Nouvelle date/heure de fin
- **Réponse** : Annonce de trajet mise à jour

### `DELETE /api/annonces/{id}`

- **Fonction** : Supprimer une annonce
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce
- **Réponse** : Confirmation de suppression

### `GET /api/annonces/prestataires/available`

- **Fonction** : Récupérer les annonces disponibles pour les prestataires
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur prestataire
- **Réponse** : Liste des annonces disponibles

### `GET /api/annonces/livraisons/available`

- **Fonction** : Récupérer les annonces de livraison disponibles
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur livreur
- **Réponse** : Liste des annonces de livraison disponibles

### `GET /api/annonces/trajets/available`

- **Fonction** : Récupérer les annonces de trajet disponibles
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur conducteur
- **Réponse** : Liste des annonces de trajet disponibles

### `POST /api/annonces/prestataires/{id}/accept`

- **Fonction** : Accepter une annonce de prestation
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce
- **Réponse** : Confirmation d'acceptation

### `GET /api/annonces/prestataires/{id}/details`

- **Fonction** : Récupérer les détails d'une annonce de prestation
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce
- **Réponse** : Détails complets avec informations prestataire

### `GET /api/annonces/{id}/prestation-acceptee`

- **Fonction** : Récupérer les informations de prestation acceptée
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce
- **Réponse** : Informations de la prestation acceptée

### `POST /api/annonces/{id}/cancel-prestation`

- **Fonction** : Annuler une prestation
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce
- **Réponse** : Confirmation d'annulation

### `GET /api/annonces/debug/prestations-acceptees`

- **Fonction** : Debug - Lister toutes les prestations acceptées
- **Réponse** : Liste des prestations acceptées

### `GET /api/annonces/debug/prestataires`

- **Fonction** : Debug - Informations sur les prestataires
- **Réponse** : Informations de debug prestataires

### `GET /api/annonces/debug/prestataires-diagnostic`

- **Fonction** : Debug - Diagnostic des prestataires
- **Réponse** : Diagnostic complet des prestataires

### `GET /api/annonces/prestataires/debug-all`

- **Fonction** : Debug - Toutes les informations prestataires
- **Réponse** : Informations de debug détaillées

---

## Propositions

### `POST /api/annonces/prestataires/{id}/propose`

- **Fonction** : Faire une proposition sur une annonce de prestation
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de prestation
     - `user_id` (int, requis) : ID de l'utilisateur prestataire
     - `message` (string, requis) : Message de la proposition
     - `prix_propose` (float, optionnel) : Prix proposé
- **Réponse** : Proposition créée avec détails

### `GET /api/annonces/prestataires/{id}/propositions`

- **Fonction** : Récupérer les propositions pour une annonce de prestation
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de prestation
     - `user_id` (int, optionnel) : ID utilisateur pour filtrer les permissions
- **Réponse** : Liste des propositions avec détails

### `POST /api/annonces/livraisons/{id}/propose`

- **Fonction** : Faire une proposition sur une annonce de livraison
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de livraison
     - `user_id` (int, requis) : ID de l'utilisateur livreur
     - `message` (string, requis) : Message de la proposition
     - `prix_propose` (float, optionnel) : Prix proposé
     - `lieu_arrivee_proposed_id` (int, optionnel) : ID du lieu d'arrivée proposé
     - `date_time_proposed` (datetime, optionnel) : Date/heure proposée
     - `date_time_arrivee_proposed` (datetime, optionnel) : Date/heure d'arrivée proposée
- **Réponse** : Proposition créée avec détails

### `GET /api/annonces/livraisons/{id}/propositions`

- **Fonction** : Récupérer les propositions pour une annonce de livraison
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de livraison
     - `user_id` (int, optionnel) : ID utilisateur pour filtrer les permissions
- **Réponse** : Liste des propositions avec détails

### `POST /api/annonces/trajets/{id}/propose`

- **Fonction** : Faire une proposition sur une annonce de trajet
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de trajet
     - `user_id` (int, requis) : ID de l'utilisateur conducteur
     - `message` (string, requis) : Message de la proposition
     - `prix_propose` (float, optionnel) : Prix proposé
     - `date_heure_proposed` (datetime, optionnel) : Date/heure proposée
     - `date_heure_fin_proposed` (datetime, optionnel) : Date/heure de fin proposée
- **Réponse** : Proposition créée avec détails

### `GET /api/annonces/trajets/{id}/propositions`

- **Fonction** : Récupérer les propositions pour une annonce de trajet
- **Paramètres** :
     - `id` (int, path) : ID de l'annonce de trajet
     - `user_id` (int, optionnel) : ID utilisateur pour filtrer les permissions
- **Réponse** : Liste des propositions avec détails

### `POST /api/annonces/propositions/{propositionId}/respond`

- **Fonction** : Répondre à une proposition générale
- **Paramètres** :
     - `propositionId` (int, path) : ID de la proposition
     - `user_id` (int, requis) : ID de l'utilisateur
     - `action` (string, requis) : "accept" ou "refuse"
     - `message` (string, optionnel) : Message de réponse
- **Réponse** : Confirmation de réponse

### `POST /api/annonces/prestations/propositions/{propositionId}/respond`

- **Fonction** : Répondre à une proposition de prestation
- **Paramètres** :
     - `propositionId` (int, path) : ID de la proposition
     - `user_id` (int, requis) : ID de l'utilisateur
     - `action` (string, requis) : "accept" ou "refuse"
     - `message` (string, optionnel) : Message de réponse
- **Réponse** : Confirmation de réponse avec création d'événement si accepté

### `POST /api/annonces/livraisons/propositions/{propositionId}/respond`

- **Fonction** : Répondre à une proposition de livraison
- **Paramètres** :
     - `propositionId` (int, path) : ID de la proposition
     - `user_id` (int, requis) : ID de l'utilisateur
     - `action` (string, requis) : "accept" ou "refuse"
     - `message` (string, optionnel) : Message de réponse
- **Réponse** : Confirmation de réponse avec création d'événement si accepté

### `POST /api/annonces/trajets/propositions/{propositionId}/respond`

- **Fonction** : Répondre à une proposition de trajet
- **Paramètres** :
     - `propositionId` (int, path) : ID de la proposition
     - `user_id` (int, requis) : ID de l'utilisateur
     - `action` (string, requis) : "accept" ou "refuse"
     - `message` (string, optionnel) : Message de réponse
- **Réponse** : Confirmation de réponse avec création d'événement si accepté

### `POST /api/annonces/propositions/{propositionId}/respond/old`

- **Fonction** : Répondre à une proposition (ancienne version)
- **Paramètres** :
     - `propositionId` (int, path) : ID de la proposition
     - `user_id` (int, requis) : ID de l'utilisateur
     - `action` (string, requis) : "accept" ou "refuse"
     - `message` (string, optionnel) : Message de réponse
- **Réponse** : Confirmation de réponse

---

## Événements

### `GET /api/evenements/upcoming/{userId}`

- **Fonction** : Récupérer les événements à venir d'un utilisateur
- **Paramètres** :
     - `userId` (int, path) : ID de l'utilisateur
     - `user_type` (string, optionnel) : Type d'utilisateur (particulier, prestataire, livreur)
- **Réponse** : Liste des événements à venir avec détails

### `GET /api/evenements/week/{userId}`

- **Fonction** : Récupérer les événements de la semaine d'un utilisateur
- **Paramètres** :
     - `userId` (int, path) : ID de l'utilisateur
     - `user_type` (string, optionnel) : Type d'utilisateur (particulier, prestataire, livreur)
- **Réponse** : Liste des événements de la semaine avec détails

---

## Utilisateurs

### `GET /api/users`

- **Fonction** : Récupérer tous les utilisateurs
- **Réponse** : Liste des utilisateurs avec informations basiques

### `GET /api/users/{id}`

- **Fonction** : Récupérer un utilisateur spécifique
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
     - `create_prestataire` (bool, optionnel) : Créer entité prestataire si manquante
- **Réponse** : Détails complets de l'utilisateur avec rôles

### `GET /api/users/{id}/profile`

- **Fonction** : Récupérer le profil détaillé d'un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Profil détaillé avec statistiques

### `POST /api/users`

- **Fonction** : Créer un nouvel utilisateur
- **Paramètres** :
     - `email` (string, requis) : Adresse e-mail
     - `password` (string, requis) : Mot de passe
     - `nom` (string, requis) : Nom
     - `prenom` (string, requis) : Prénom
- **Réponse** : Utilisateur créé

### `PUT /api/users/{id}`

- **Fonction** : Mettre à jour un utilisateur
- **Paramètres** : Données utilisateur à modifier
- **Réponse** : Utilisateur mis à jour

### `DELETE /api/users/{id}`

- **Fonction** : Supprimer un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Confirmation de suppression

### `POST /api/users/{id}/add-particulier`

- **Fonction** : Ajouter le rôle particulier à un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
     - `ville_habituelle` (string, optionnel) : Ville habituelle
     - `code_postal` (string, optionnel) : Code postal
- **Réponse** : Rôle ajouté

### `POST /api/users/{id}/add-prestataire`

- **Fonction** : Ajouter le rôle prestataire à un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Rôle ajouté

### `POST /api/users/{id}/add-livreur`

- **Fonction** : Ajouter le rôle livreur à un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
     - `numero_permis` (string, optionnel) : Numéro de permis
- **Réponse** : Rôle ajouté

### `POST /api/users/{id}/add-commercant`

- **Fonction** : Ajouter le rôle commerçant à un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
     - `nom_societe` (string, requis) : Nom de la société
     - `siren` (string, requis) : Numéro SIREN
- **Réponse** : Rôle ajouté

### `DELETE /api/users/{id}/remove-particulier`

- **Fonction** : Supprimer le rôle particulier d'un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Confirmation de suppression

### `DELETE /api/users/{id}/remove-prestataire`

- **Fonction** : Supprimer le rôle prestataire d'un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Confirmation de suppression

### `DELETE /api/users/{id}/remove-livreur`

- **Fonction** : Supprimer le rôle livreur d'un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Confirmation de suppression

### `DELETE /api/users/{id}/remove-commercant`

- **Fonction** : Supprimer le rôle commerçant d'un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Confirmation de suppression

### `GET /api/users/{id}/stats`

- **Fonction** : Récupérer les statistiques d'un utilisateur
- **Paramètres** :
     - `id` (int, path) : ID de l'utilisateur
- **Réponse** : Statistiques complètes

---

## Colis

### `GET /api/colis`

- **Fonction** : Récupérer tous les colis avec pagination
- **Paramètres** :
     - `page` (int, optionnel) : Numéro de page (défaut: 1)
     - `limit` (int, optionnel) : Nombre d'éléments par page (défaut: 50, max: 100)
     - `user_id` (int, optionnel) : Prioriser les colis de l'utilisateur
- **Réponse** : Liste paginée des colis

### `GET /api/colis/{id}`

- **Fonction** : Récupérer un colis spécifique
- **Paramètres** :
     - `id` (int, path) : ID du colis
- **Réponse** : Détails complets du colis

### `POST /api/colis`

- **Fonction** : Créer un nouveau colis
- **Paramètres** :
     - `nom` (string, requis) : Nom du colis
     - `hauteur` (float, optionnel) : Hauteur (défaut: 10.0)
     - `longueur` (float, optionnel) : Longueur (défaut: 10.0)
     - `largeur` (float, optionnel) : Largeur (défaut: 10.0)
     - `poids` (float, optionnel) : Poids (défaut: 1.0)
     - `couleur_maj` (string, optionnel) : Couleur majoritaire
     - `materiau_maj` (string, optionnel) : Matériau majoritaire
     - `fragile` (bool, optionnel) : Fragile (défaut: false)
     - `description` (string, optionnel) : Description
- **Réponse** : Colis créé

### `PUT /api/colis/{id}`

- **Fonction** : Mettre à jour un colis
- **Paramètres** : Mêmes que la création
- **Réponse** : Colis mis à jour

### `DELETE /api/colis/{id}`

- **Fonction** : Supprimer un colis
- **Paramètres** :
     - `id` (int, path) : ID du colis
- **Réponse** : Confirmation de suppression

### `GET /api/colis/user/{userId}`

- **Fonction** : Récupérer les colis d'un utilisateur
- **Paramètres** :
     - `userId` (int, path) : ID de l'utilisateur
- **Réponse** : Liste des colis de l'utilisateur

### `GET /api/colis/search`

- **Fonction** : Rechercher des colis
- **Paramètres** :
     - `q` (string, optionnel) : Terme de recherche
     - `fragile` (bool, optionnel) : Filtrer par fragile
- **Réponse** : Résultats de recherche

---

## Lieux

### `GET /api/lieux`

- **Fonction** : Récupérer tous les lieux avec pagination
- **Paramètres** :
     - `page` (int, optionnel) : Numéro de page (défaut: 1)
     - `limit` (int, optionnel) : Nombre d'éléments par page (défaut: 50, max: 100)
     - `user_id` (int, optionnel) : Prioriser les lieux de l'utilisateur
- **Réponse** : Liste paginée des lieux

### `GET /api/lieux/{id}`

- **Fonction** : Récupérer un lieu spécifique
- **Paramètres** :
     - `id` (int, path) : ID du lieu
- **Réponse** : Détails complets du lieu

### `POST /api/lieux`

- **Fonction** : Créer un nouveau lieu
- **Paramètres** :
     - `ville` (string, requis) : Ville
     - `code_postal` (string, requis) : Code postal (5 chiffres)
     - `pays` (string, optionnel) : Pays (défaut: France)
     - `region` (string, optionnel) : Région (défaut: Île-de-France)
     - `nom_rue` (string, optionnel) : Nom de rue
     - `num_rue` (int, optionnel) : Numéro de rue
     - `description` (string, optionnel) : Description
- **Réponse** : Lieu créé

### `PUT /api/lieux/{id}`

- **Fonction** : Mettre à jour un lieu
- **Paramètres** : Mêmes que la création
- **Réponse** : Lieu mis à jour

### `DELETE /api/lieux/{id}`

- **Fonction** : Supprimer un lieu
- **Paramètres** :
     - `id` (int, path) : ID du lieu
- **Réponse** : Confirmation de suppression

### `GET /api/lieux/user/{userId}`

- **Fonction** : Récupérer les lieux d'un utilisateur
- **Paramètres** :
     - `userId` (int, path) : ID de l'utilisateur
- **Réponse** : Liste des lieux de l'utilisateur

### `GET /api/lieux/search`

- **Fonction** : Rechercher des lieux
- **Paramètres** :
     - `q` (string, optionnel) : Terme de recherche
     - `ville` (string, optionnel) : Filtrer par ville
     - `code_postal` (string, optionnel) : Filtrer par code postal
- **Réponse** : Résultats de recherche

### `GET /api/lieux/stats`

- **Fonction** : Récupérer les lieux avec statistiques d'utilisation
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur
- **Réponse** : Lieux avec statistiques

---

## Types de prestation

### `GET /api/types-prestation`

- **Fonction** : Récupérer tous les types de prestation
- **Paramètres** :
     - `page` (int, optionnel) : Numéro de page (défaut: 1)
     - `limit` (int, optionnel) : Nombre d'éléments par page (défaut: 50, max: 100)
     - `user_id` (int, optionnel) : Récupérer avec statistiques utilisateur
- **Réponse** : Liste paginée des types de prestation

### `GET /api/types-prestation/{id}`

- **Fonction** : Récupérer un type de prestation spécifique
- **Paramètres** :
     - `id` (int, path) : ID du type de prestation
- **Réponse** : Détails du type de prestation

### `POST /api/types-prestation`

- **Fonction** : Créer un nouveau type de prestation
- **Paramètres** :
     - `nom` (string, requis) : Nom du type
     - `description` (string, requis) : Description
- **Réponse** : Type de prestation créé

### `PUT /api/types-prestation/{id}`

- **Fonction** : Mettre à jour un type de prestation
- **Paramètres** : Mêmes que la création
- **Réponse** : Type de prestation mis à jour

### `DELETE /api/types-prestation/{id}`

- **Fonction** : Supprimer un type de prestation
- **Paramètres** :
     - `id` (int, path) : ID du type de prestation
- **Réponse** : Confirmation de suppression

### `GET /api/types-prestation/user/{userId}`

- **Fonction** : Récupérer les types de prestation d'un utilisateur
- **Paramètres** :
     - `userId` (int, path) : ID de l'utilisateur
- **Réponse** : Liste des types de prestation de l'utilisateur

---

## Livraisons

### `GET /api/livraisons`

- **Fonction** : Récupérer toutes les livraisons
- **Réponse** : Liste des livraisons

### `GET /api/livraisons/{id}`

- **Fonction** : Récupérer une livraison spécifique
- **Paramètres** :
     - `id` (int, path) : ID de la livraison
- **Réponse** : Détails de la livraison

### `POST /api/livraisons`

- **Fonction** : Créer une nouvelle livraison
- **Paramètres** :
     - `annonce_livraison_id` (int, requis) : ID de l'annonce de livraison
     - `livreur_id` (int, requis) : ID du livreur
     - `heure_depart` (datetime, optionnel) : Heure de départ
     - `duree_prevu` (time, optionnel) : Durée prévue
     - `duree_totale` (time, optionnel) : Durée totale (défaut: 1h)
     - `note` (string, optionnel) : Note
     - `commentaire` (string, optionnel) : Commentaire
- **Réponse** : Livraison créée

### `PATCH /api/livraisons/{id}/status`

- **Fonction** : Mettre à jour le statut d'une livraison
- **Paramètres** :
     - `id` (int, path) : ID de la livraison
     - `heure_depart_reel` (datetime, optionnel) : Heure de départ réelle
     - `duree_prevu` (time, optionnel) : Durée prévue
     - `duree_totale` (time, optionnel) : Durée totale
     - `note` (string, optionnel) : Note
     - `commentaire` (string, optionnel) : Commentaire
- **Réponse** : Livraison mise à jour

### `DELETE /api/livraisons/{id}`

- **Fonction** : Supprimer une livraison
- **Paramètres** :
     - `id` (int, path) : ID de la livraison
- **Réponse** : Confirmation de suppression

### `GET /api/livraisons/by-livreur/{livreur_id}`

- **Fonction** : Récupérer les livraisons d'un livreur
- **Paramètres** :
     - `livreur_id` (int, path) : ID du livreur
- **Réponse** : Liste des livraisons du livreur

---

## Trajets

### `GET /api/trajets`

- **Fonction** : Récupérer tous les trajets
- **Réponse** : Liste des trajets

### `GET /api/trajets/{id}`

- **Fonction** : Récupérer un trajet spécifique
- **Paramètres** :
     - `id` (int, path) : ID du trajet
- **Réponse** : Détails du trajet

### `POST /api/trajets`

- **Fonction** : Créer un nouveau trajet
- **Paramètres** :
     - `annonce_trajet_id` (int, requis) : ID de l'annonce de trajet
     - `conducteur_id` (int, requis) : ID du conducteur
     - `heure_depart` (datetime, optionnel) : Heure de départ
     - `duree_prevu` (time, optionnel) : Durée prévue
     - `duree_totale` (time, optionnel) : Durée totale
     - `note` (string, optionnel) : Note
     - `commentaire` (string, optionnel) : Commentaire
- **Réponse** : Trajet créé

### `PATCH /api/trajets/{id}/status`

- **Fonction** : Mettre à jour le statut d'un trajet
- **Paramètres** :
     - `id` (int, path) : ID du trajet
     - `heure_depart_reel` (datetime, optionnel) : Heure de départ réelle
     - `duree_prevu` (time, optionnel) : Durée prévue
     - `duree_totale` (time, optionnel) : Durée totale
     - `note` (string, optionnel) : Note
     - `commentaire` (string, optionnel) : Commentaire
- **Réponse** : Trajet mis à jour

### `DELETE /api/trajets/{id}`

- **Fonction** : Supprimer un trajet
- **Paramètres** :
     - `id` (int, path) : ID du trajet
- **Réponse** : Confirmation de suppression

### `GET /api/trajets/by-conducteur/{conducteur_id}`

- **Fonction** : Récupérer les trajets d'un conducteur
- **Paramètres** :
     - `conducteur_id` (int, path) : ID du conducteur
- **Réponse** : Liste des trajets du conducteur

---

## Colis personnels

### `GET /api/colis-personal`

- **Fonction** : Récupérer les colis personnels d'un utilisateur
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur (sinon session)
- **Réponse** : Liste des colis personnels

### `GET /api/colis-personal/stats`

- **Fonction** : Récupérer les colis personnels avec statistiques d'utilisation
- **Paramètres** :
     - `user_id` (int, optionnel) : ID utilisateur (sinon session)
- **Réponse** : Colis personnels avec statistiques

### `POST /api/colis-personal`

- **Fonction** : Créer un nouveau colis personnel
- **Paramètres** :
     - `nom` (string, requis) : Nom du colis
     - `hauteur` (float, requis) : Hauteur
     - `longueur` (float, requis) : Longueur
     - `largeur` (float, requis) : Largeur
     - `poids` (float, requis) : Poids
     - `infos` (string, optionnel) : Informations supplémentaires
     - `fragile` (bool, optionnel) : Fragile
- **Réponse** : Colis personnel créé

### `PUT /api/colis-personal/{id}`

- **Fonction** : Mettre à jour un colis personnel
- **Paramètres** : Mêmes que la création
- **Réponse** : Colis personnel mis à jour

### `DELETE /api/colis-personal/{id}`

- **Fonction** : Supprimer un colis personnel
- **Paramètres** :
     - `id` (int, path) : ID du colis personnel
- **Réponse** : Confirmation de suppression

---

## Vérification des dépendances

### `GET /api/dependencies/lieu/{id}`

- **Fonction** : Vérifier les dépendances d'un lieu
- **Paramètres** :
     - `id` (int, path) : ID du lieu
- **Réponse** : Informations sur les dépendances (annonces utilisant ce lieu)

### `GET /api/dependencies/colis/{id}`

- **Fonction** : Vérifier les dépendances d'un colis
- **Paramètres** :
     - `id` (int, path) : ID du colis
- **Réponse** : Informations sur les dépendances (annonces utilisant ce colis)

### `GET /api/dependencies/type-prestation/{id}`

- **Fonction** : Vérifier les dépendances d'un type de prestation
- **Paramètres** :
     - `id` (int, path) : ID du type de prestation
- **Réponse** : Informations sur les dépendances (annonces utilisant ce type)

### `POST /api/dependencies/bulk-check`

- **Fonction** : Vérifier les dépendances en lot
- **Paramètres** :
     - `checks` (array, requis) : Liste des vérifications à effectuer
          - `type` (string) : Type (lieu, colis, type-prestation)
          - `id` (int) : ID de l'élément
- **Réponse** : Résultats des vérifications

---

## Documentation et santé

### `GET /api`

- **Fonction** : Point d'entrée de l'API avec liens vers tous les endpoints
- **Réponse** : Index de l'API avec URLs complètes

### `GET /api/health`

- **Fonction** : Vérifier la santé de l'API
- **Réponse** : Statut de l'API et informations système

---

## Codes de statut HTTP

- **200 OK** : Succès
- **201 Created** : Ressource créée avec succès
- **400 Bad Request** : Données invalides
- **401 Unauthorized** : Non authentifié
- **403 Forbidden** : Accès interdit
- **404 Not Found** : Ressource non trouvée
- **409 Conflict** : Conflit (ex: proposition déjà répondue)
- **500 Internal Server Error** : Erreur serveur

---

## Authentification

L'API utilise l'authentification basée sur les sessions. Les utilisateurs doivent se connecter via `/api/auth/login` pour obtenir une session active. Cette session est maintenue via les cookies et permet d'accéder aux endpoints protégés.

## Pagination

Les endpoints de liste supportent la pagination avec les paramètres :

- `page` : Numéro de page (commence à 1)
- `limit` : Nombre d'éléments par page (max 100)

## Système de propositions

Le système de propositions permet aux prestataires, livreurs et conducteurs de faire des propositions sur les annonces. Les propositions peuvent inclure :

- **Prestations** : Prix et message
- **Livraisons** : Prix, message, lieu d'arrivée alternatif, dates proposées
- **Trajets** : Prix, message, dates proposées

Les auteurs d'annonces peuvent accepter ou refuser les propositions via les endpoints de réponse.

## Logging

Toutes les opérations importantes sont loggées automatiquement via `ApiLoggerService` pour traçabilité et audit.

## Permissions

- **Auteurs d'annonces** : Peuvent voir et répondre aux propositions
- **Proposants** : Peuvent voir leurs propres propositions
- **Utilisateurs généraux** : Accès limité selon leur rôle

---

_Documentation mise à jour - Version 1.0.0_
