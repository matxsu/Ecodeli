# Documentation des Contrôleurs OMNIOWL

## Vue d'ensemble

Les contrôleurs OMNIOWL suivent une architecture MVC avec Symfony 7.0. Ils sont organisés en deux catégories principales :

- **Contrôleurs Web** : Gèrent les vues et l'interaction utilisateur
- **Contrôleurs API** : Fournissent des endpoints REST pour l'application

---

## Patterns Communs et Éléments Réutilisés

### 1. Structure de Base des Contrôleurs

#### Pattern d'héritage

```php
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class MonController extends AbstractController
{
    // Tous les contrôleurs héritent d'AbstractController
}
```

#### Injection de dépendances commune

```php
private $entityManager;
private $repository;
private $apiLogger; // Pour les contrôleurs API

public function __construct(
    EntityManagerInterface $entityManager,
    MonRepository $repository,
    ApiLoggerService $apiLogger = null
) {
    $this->entityManager = $entityManager;
    $this->repository = $repository;
    $this->apiLogger = $apiLogger;
}
```

### 2. Gestion de l'Authentification (Pattern Unifié)

**Utilisé dans** : Tous les contrôleurs web et API

```php
// Vérification session standard
$session = $request->getSession();
if (!$session->has('user_id')) {
    return $this->redirectToRoute('login_page'); // Web
    // OU
    return $this->json(['status' => 'error', 'message' => 'Non authentifié'], 401); // API
}

$userId = $session->get('user_id');
```

### 3. Forward vers API (Pattern DashboardController)

**Utilisé dans** : `DashboardController`, `AnnoncesController`, `HomeController`

```php
// Pattern de communication interne avec l'API
$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
$userData = json_decode($userResponse->getContent(), true);

// Validation de la réponse
if (!$userData || !isset($userData['status']) || $userData['status'] !== 'success') {
    // Gestion d'erreur
}
```

### 4. Gestion des Erreurs et Logging (Pattern API)

**Utilisé dans** : Tous les contrôleurs API

```php
try {
    // Logique métier

    // Logging des actions importantes
    $this->apiLogger->logCreate('ENTITY', $entity->getId(), $user, $contextData);

    return $this->json(['status' => 'success', 'data' => $data]);

} catch (\Exception $e) {
    return $this->json([
        'status' => 'error',
        'message' => 'Description : ' . $e->getMessage()
    ], Response::HTTP_INTERNAL_SERVER_ERROR);
}
```

### 5. Pagination Standard (Pattern API)

**Utilisé dans** : `UserApiController`, `AnnoncesApiController`, `LieuxApiController`, `ColisApiController`

```php
$page = max(1, $request->query->getInt('page', 1));
$limit = min(100, max(1, $request->query->getInt('limit', 50)));
$offset = ($page - 1) * $limit;

// Dans la réponse
'pagination' => [
    'page' => $page,
    'limit' => $limit,
    'total' => $total
]
```

### 6. Validation des Données (Pattern API)

**Utilisé dans** : Tous les contrôleurs API pour les créations/modifications

```php
// Validation des champs requis
$required = ['champ1', 'champ2', 'champ3'];
foreach ($required as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        return $this->json([
            'status' => 'error',
            'message' => "Le champ '$field' est requis"
        ], Response::HTTP_BAD_REQUEST);
    }
}
```

### 7. Formatage des Données d'Entités (Pattern API)

**Utilisé dans** : Tous les contrôleurs API retournant des entités

```php
// Transformation sécurisée des entités en arrays
$entitiesData = array_map(function ($entity) {
    return [
        'id' => $entity->getId(),
        'property1' => $entity->getProperty1(),
        'property2' => $entity->getProperty2(),
        // Relations transformées de manière sécurisée
        'relation' => $entity->getRelation() ? [
            'id' => $entity->getRelation()->getId(),
            'nom' => $entity->getRelation()->getNom()
        ] : null
    ];
}, $entities);
```

---

## Contrôleurs Web

### HomeController

**Responsabilités** :

- Page d'accueil
- Gestion de l'authentification (login/logout)
- Redirection vers les dashboards

**Éléments spécifiques** :

- Utilise `HttpClientInterface` pour communiquer avec l'API d'authentification
- Définit la constante `ROOT_SERVER` pour l'URL de l'API
- Gère les sessions PHP pour l'authentification

### DashboardController

**Responsabilités** :

- Sélection du type de dashboard
- Dashboards spécialisés par rôle (particulier, livreur, prestataire, commerçant, admin)
- Mise à jour des profils
- Gestion des annonces de prestataires

**Éléments spécifiques** :

- **Auto-création d'entités** : Crée automatiquement les entités de rôle si elles n'existent pas
- **Multicast de rôles** : Un utilisateur peut avoir plusieurs types de dashboards
- **Statistiques dynamiques** : Calcule les métriques en temps réel
- **Gestion des prestations acceptées** : Logique complexe d'acceptation d'annonces

**Routes principales** :

- `/dashboard/selection` : Choix du type de dashboard
- `/dashboard/{type}` : Dashboard spécialisé
- `/dashboard/{type}/profile/update` : Mise à jour profil
- `/dashboard/prestataire/annonce/{id}` : Détails annonce
- `/dashboard/prestataire/annonce/{id}/accept` : Acceptation annonce

### AnnoncesController

**Responsabilités** :

- Liste et affichage des annonces
- Création d'annonces (livraison, prestation, trajet)
- Modification et suppression d'annonces

**Éléments spécifiques** :

- **Ordre critique des routes** : Les routes statiques doivent être avant les routes avec paramètres
- **Méthodes privées communes** : `createAnnonce()` et `updateAnnonce()` pour éviter la duplication
- **Chargement des données auxiliaires** : Récupère lieux, colis, types de prestation via API

**Architecture des routes** :

```php
// 1. Routes statiques (priorité haute)
#[Route('/', name: 'annonces_list')]
#[Route('/nouvelle', name: 'annonces_create')]

// 2. Routes POST de création
#[Route('/nouvelle/{type}', methods: ['POST'])]

// 3. Routes spécifiques avec paramètres
#[Route('/{id}/edit', requirements: ['id' => '\d+'])]
#[Route('/{id}/update/{type}', methods: ['POST'])]

// 4. Route générale (priorité basse)
#[Route('/{id}', requirements: ['id' => '\d+'])]
```

---

## Contrôleurs API

### Pattern de Base API

**Utilisé par** : Tous les contrôleurs API

```php
#[Route('/api/resource')]
class ResourceApiController extends AbstractController
{
    // CRUD standard
    #[Route('', methods: ['GET'])]    // Liste
    #[Route('/{id}', methods: ['GET'])]  // Détails
    #[Route('', methods: ['POST'])]   // Création
    #[Route('/{id}', methods: ['PUT'])]  // Modification
    #[Route('/{id}', methods: ['DELETE'])] // Suppression
}
```

### UserApiController

**Spécificités** :

- **Gestion multi-rôles** : Un utilisateur peut avoir plusieurs entités de rôle
- **Auto-création d'entités** : Crée les entités de rôle à la demande
- **Système de statut** : Utilise des statuts 'active'/'inactive' plutôt que suppression physique
- **Dashboard availability** : Détermine les dashboards disponibles selon les entités actives

**Méthodes spécialisées** :

- `add{Role}()` / `remove{Role}()` : Gestion des rôles
- `getStats()` : Statistiques utilisateur
- `getProfile()` : Profil avec auto-création PARTICULIER

### AnnoncesApiController

**Spécificités** :

- **Gestion des sous-types** : Livraisons, prestations, trajets
- **Validation métier** : Utilise `AnnonceValidationService`
- **Acceptation de prestations** : Logique complexe pour les prestataires
- **Debug endpoints** : Routes spéciales pour le débogage

**Architecture des données** :

```php
// Données communes à toutes les annonces
'id', 'titre', 'description', 'prix', 'statut', 'timestamp_upload'

// Type spécifique déterminé dynamiquement
'type' => 'livraison|prestation|trajet'
'details' => [
    // Données spécifiques au type
]
```

### LieuxApiController & ColisApiController

**Spécificités communes** :

- **Priorisation utilisateur** : Les éléments de l'utilisateur connecté apparaissent en premier
- **Validation métier** : Codes postaux, dimensions, poids
- **Recherche avancée** : Endpoints de recherche avec filtres
- **Gestion des dépendances** : Vérification avant suppression

### TypesPrestationApiController

**Spécificités** :

- **Statistiques d'utilisation** : Compte l'usage dans les annonces
- **Validation d'unicité** : Empêche les doublons de noms
- **Filtrage par utilisateur** : Peut retourner seulement les types de l'utilisateur

---

## Services Communs Utilisés

### ApiLoggerService

**Utilisé dans** : Tous les contrôleurs API

**Méthodes principales** :

- `logCreate($entityType, $entityId, $user, $context)`
- `logUpdate($entityType, $entityId, $user, $context)`
- `logDelete($entityType, $entityId, $user, $context)`

### EntityManagerInterface

**Utilisé dans** : Tous les contrôleurs

**Pattern d'utilisation** :

```php
$this->entityManager->persist($entity);
$this->entityManager->flush();
```

### Repository Pattern

**Utilisé dans** : Tous les contrôleurs

**Méthodes communes** :

- `find($id)` : Récupération par ID
- `findBy($criteria, $orderBy, $limit, $offset)` : Recherche avec critères
- `createQueryBuilder()` : Requêtes complexes

---

## Gestion des Erreurs Communes

### Erreurs d'Authentification

```php
// Web
return $this->redirectToRoute('login_page');

// API
return $this->json(['status' => 'error', 'message' => 'Non authentifié'], 401);
```

### Erreurs de Validation

```php
// Flash message (Web)
$this->addFlash('error', 'Message d\'erreur');

// JSON Response (API)
return $this->json(['status' => 'error', 'message' => 'Erreur'], 400);
```

### Erreurs de Ressource Non Trouvée

```php
return $this->json(['status' => 'error', 'message' => 'Ressource non trouvée'], 404);
```

---

## Patterns de Sécurité

### Vérification de Propriété

**Utilisé dans** : Contrôleurs de modification/suppression

```php
// S'assurer que l'utilisateur peut modifier la ressource
if ($entity->getAuteur()->getId() !== $userId) {
    return $this->json(['status' => 'error', 'message' => 'Non autorisé'], 403);
}
```

### Validation des Relations

```php
// Vérifier l'existence des entités liées
$relatedEntity = $this->entityManager->getRepository(Related::class)->find($relatedId);
if (!$relatedEntity) {
    return $this->json(['status' => 'error', 'message' => 'Entité liée non trouvée'], 400);
}
```

---

## Recommandations pour Modifications

### 1. Ajout de Nouveaux Endpoints

- Suivre le pattern CRUD standard
- Implémenter la pagination pour les listes
- Ajouter la validation des données
- Inclure le logging des actions

### 2. Modification des Contrôleurs Existants

- Respecter l'ordre des routes dans `AnnoncesController`
- Utiliser les méthodes communes pour éviter la duplication
- Maintenir la cohérence des réponses JSON

### 3. Gestion des Erreurs

- Toujours retourner des messages d'erreur explicites
- Utiliser les codes HTTP appropriés
- Logger les erreurs importantes

### 4. Performance

- Utiliser la pagination pour les grandes listes
- Optimiser les requêtes avec QueryBuilder
- Éviter les requêtes N+1 avec les relations

### 5. Sécurité

- Toujours vérifier l'authentification
- Valider les permissions sur les ressources
- Échapper les données d'entrée
