# Fonctionnement Détaillé : AnnoncesApiController.php

## Vue d'ensemble

Le `AnnoncesApiController` est le **cœur de l'API pour la gestion des annonces** dans OMNIOWL. Il gère trois types d'annonces :

- **Livraisons** : Transport de colis d'un point A à un point B
- **Prestations** : Services offerts par des prestataires
- **Trajets** : Covoiturage avec places disponibles

---

## 1. Structure et Dépendances

### Déclaration de la classe

```php
#[Route('/api/annonces')]
class AnnoncesApiController extends AbstractController
```

**Explication** :

- `#[Route('/api/annonces')]` : Toutes les routes de ce contrôleur commencent par `/api/annonces`
- Hérite d'`AbstractController` de Symfony pour avoir accès aux méthodes de base

### Injection de dépendances

```php
private $serializer;                    // Conversion objets ↔ JSON
private $entityManager;                 // Gestion base de données
private $annoncesRepository;            // Requêtes table ANNONCES
private $annoncesLivraisonsRepository;  // Requêtes table ANNONCESLIVRAISONS
private $annoncesPrestataireRepository; // Requêtes table ANNONCESPRESTATAIRE
private $annoncesTrajetsRepository;     // Requêtes table ANNONCESTRAJETS
private ApiLoggerService $apiLogger;    // Logging des actions API
private AnnonceValidationService $validationService; // Validation des données
```

**Pourquoi ces dépendances ?**

- **EntityManager** : Persiste et gère les entités Doctrine
- **Repositories** : Effectuent les requêtes SQL optimisées
- **ApiLogger** : Trace toutes les actions pour audit et debug
- **ValidationService** : Centralise la validation métier

---

## 2. Architecture des Entités

### Relation Parent-Enfant

```
ANNONCES (table parent)
├── ANNONCESLIVRAISONS (spécialisée livraison)
├── ANNONCESPRESTATAIRE (spécialisée prestation)
└── ANNONCESTRAJETS (spécialisée trajet)
```

**Principe** :

1. **ANNONCES** contient les données communes (titre, prix, auteur, lieu départ...)
2. **Tables spécialisées** contiennent les données spécifiques à chaque type
3. **Relation 1:1** entre ANNONCES et sa spécialisation

---

## 3. Méthodes Principales

### 3.1 `index()` - Liste des annonces

```php
#[Route('', name: 'api_annonces_index', methods: ['GET'])]
public function index(Request $request): JsonResponse
```

**Fonctionnement** :

#### Étape 1 : Filtrage par utilisateur

```php
$userId = $request->query->get('user_id');
if ($userId) {
    $user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
    $annonces = $this->annoncesRepository->findBy(['auteur' => $user], ['timestamp_upload' => 'DESC']);
} else {
    $annonces = $this->annoncesRepository->findAll();
}
```

#### Étape 2 : Transformation sécurisée des données

```php
$annoncesData = array_map(function ($annonce) {
    $data = [
        'id' => $annonce->getId(),
        'titre' => $annonce->getTitre(),
        'description' => $annonce->getDescription(),
        'prix' => $annonce->getPrix(),
        'statut' => $annonce->getStatut() ? $annonce->getStatut()->value : 'unknown',
        // ... autres champs communs
    ];
```

**Pourquoi cette transformation ?**

- **Évite les références circulaires** dans la sérialisation JSON
- **Contrôle exact des données exposées** (sécurité)
- **Format cohérent** pour le frontend/mobile

#### Étape 3 : Détermination du type et détails spécifiques

```php
if ($annonce->getAnnonceLivraison()) {
    $data['type'] = 'livraison';
    $data['details'] = [
        'lieu_arrivee' => [...],
        'colis' => [...]
    ];
} elseif ($annonce->getAnnoncePrestataire()) {
    $data['type'] = 'prestation';
    $data['details'] = [
        'type_prestation' => [...]
    ];
} elseif ($annonce->getAnnonceTrajet()) {
    $data['type'] = 'trajet';
    $data['details'] = [
        'lieu_destination' => [...],
        'nb_places' => $annonce->getAnnonceTrajet()->getNombrePassager()
    ];
}
```

---

### 3.2 `createLivraison()` - Création d'annonce de livraison

```php
#[Route('/livraisons', name: 'api_annonces_livraisons_create', methods: ['POST'])]
public function createLivraison(Request $request): JsonResponse
```

#### Étape 1 : Récupération et transformation des données

```php
$data = json_decode($request->getContent(), true);
if (!$data) {
    // Fallback vers formulaire avec transformation des noms
    $data = [
        'titre' => $request->request->get('titre'),
        'date_heure_debut' => $request->request->get('date_debut'), // transformation!
        'lieu_depart_id' => $request->request->get('lieu_depart'), // transformation!
        'auteur_id' => $request->getSession()->get('user_id'), // depuis session
        // ...
    ];
}
```

**Pourquoi cette double gestion ?**

- **JSON** : Pour les appels API directs (mobile, AJAX)
- **Formulaire** : Pour les soumissions HTML classiques
- **Transformation** : Les noms de champs frontend ≠ noms API

#### Étape 2 : Validation des données

```php
if (empty($data['titre']) || empty($data['description']) || /* ... */) {
    return $this->json([
        'status' => 'error',
        'message' => 'Champs obligatoires manquants',
        'received_data' => $data
    ], Response::HTTP_BAD_REQUEST);
}

$errors = $this->validationService->validateLivraisonData($data);
if (!empty($errors)) {
    return $this->json([
        'status' => 'error',
        'message' => 'Validation échouée',
        'errors' => $errors
    ], Response::HTTP_BAD_REQUEST);
}
```

#### Étape 3 : Création de l'entité parent (ANNONCES)

```php
$annonce = new ANNONCES();
$annonce->setTitre($data['titre']);
$annonce->setDescription($data['description']);
$annonce->setPrix($data['prix']);
$annonce->setTimestampUpload(new \DateTimeImmutable());
$annonce->setDateHeureDebutIntervalle(new \DateTime($data['date_heure_debut']));
$annonce->setStatut(\App\Enum\StatutAnnonce::ACTIVE);
```

#### Étape 4 : Liaison des relations

```php
$auteur = $entityManager->getRepository(COMPTE::class)->find($data['auteur_id']);
if (!$auteur) {
    return $this->json(['status' => 'error', 'message' => 'Auteur not found'], 400);
}
$annonce->setAuteur($auteur);

$lieuDepart = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
if (!$lieuDepart) {
    return $this->json(['status' => 'error', 'message' => 'Lieu de départ not found'], 400);
}
$annonce->setLieuDepartConnu($lieuDepart);
```

#### Étape 5 : Création de l'entité spécialisée

```php
$annonceLivraison = new ANNONCESLIVRAISONS();

$lieuArrivee = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_arrivee_id']);
$annonceLivraison->setLieuArrivee($lieuArrivee);

$colis = $entityManager->getRepository(COLIS::class)->find($data['colis_id']);
$annonceLivraison->setColis($colis);

// ⚠️ IMPORTANT : Liaison bidirectionnelle
$annonceLivraison->setAnnonceParent($annonce);
```

#### Étape 6 : Persistance et logging

```php
$entityManager->persist($annonce);
$entityManager->persist($annonceLivraison);
$entityManager->flush(); // ⚠️ Transaction atomique

// Logging pour audit
$this->apiLogger->logCreate('ANNONCES', $annonce->getId(), $auteur, [
    'type' => 'livraison',
    'titre' => $annonce->getTitre(),
    'prix' => $annonce->getPrix()
]);
```

---

### 3.3 `show()` - Détails d'une annonce

```php
#[Route('/{id}', name: 'api_annonces_show', methods: ['GET'])]
public function show(int $id): JsonResponse
```

**Particularité importante** :

```php
// ✅ Ajouter l'ID spécialisé pour la modification
if ($annonce->getAnnonceLivraison()) {
    $data['type'] = 'livraison';
    $data['specialized_id'] = $annonce->getAnnonceLivraison()->getId(); // ✅ Clé pour modification
    // ...
}
```

**Pourquoi `specialized_id` ?**

- Les routes de modification utilisent l'ID de l'entité spécialisée
- Exemple : `PUT /api/annonces/livraisons/{specialized_id}`
- Permet de distinguer l'ID parent de l'ID enfant

---

### 3.4 `updateLivraison()` - Modification d'annonce

```php
#[Route('/livraisons/{id}', name: 'api_annonces_livraisons_update', methods: ['PUT'])]
public function updateLivraison(int $id, Request $request): JsonResponse
```

**Fonctionnement** :

#### Récupération par ID spécialisé

```php
$annonceLivraison = $this->annoncesLivraisonsRepository->find($id);
$annonce = $annonceLivraison->getAnnonceParent();
```

#### Mise à jour conditionnelle

```php
if (isset($data['titre'])) {
    $annonce->setTitre($data['titre']); // Modification parent
}

if (isset($data['lieu_arrivee_id'])) {
    $lieuArrivee = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_arrivee_id']);
    if ($lieuArrivee) {
        $annonceLivraison->setLieuArrivee($lieuArrivee); // Modification enfant
    }
}
```

---

## 4. Gestion des Prestations Avancée

### 4.1 `getAvailableForPrestataires()` - Annonces disponibles

```php
#[Route('/prestataires/available', name: 'api_annonces_prestataires_available', methods: ['GET'])]
```

**Logique métier complexe** :

```php
$qb = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
    ->join('ap.annonce_parent', 'a')
    ->join('ap.type_presta', 'tp')
    ->join('a.lieu_depart_connu', 'l')
    ->join('a.auteur', 'auteur')
    ->leftJoin('ap.Prestation', 'p') // ⚠️ LEFT JOIN crucial
    ->where('a.statut = :statut')
    ->andWhere('p.id IS NULL') // ✅ Pas encore acceptée
    ->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
    ->orderBy('a.timestamp_upload', 'DESC');
```

**Explication** :

- **LEFT JOIN** sur `Prestation` : Garde les annonces même sans prestation
- **WHERE p.id IS NULL** : Filtre seulement les non-acceptées
- **Résultat** : Annonces disponibles pour acceptation

### 4.2 `acceptAnnonce()` - Acceptation par prestataire

```php
#[Route('/prestataires/{id}/accept', name: 'api_annonces_prestataires_accept', methods: ['POST'])]
```

**Processus d'acceptation** :

#### Vérifications de sécurité

```php
if (!$user || !$user->getPrestataire()) {
    return $this->json(['status' => 'error', 'message' => 'Accès autorisé aux prestataires uniquement'], 403);
}

if ($annoncePrestataire->getPrestation()) {
    return $this->json(['status' => 'error', 'message' => 'Cette annonce a déjà été acceptée'], 409);
}
```

#### Création de la prestation

```php
$prestation = new \App\Entity\PRESTATIONS();
$prestation->setDateHeureRdv(new \DateTime($dateHeureRdv));

// Gestion complexe de la durée
$dureeDateTime = \DateTime::createFromFormat('H:i', $dureePrevu);
if (!$dureeDateTime) {
    $dureeDateTime = \DateTime::createFromFormat('H:i:s', $dureePrevu);
}
$prestation->setDureePrevu($dureeDateTime);

$prestation->setAnnoncePrestationParent($annoncePrestataire);
$prestation->setIdPrestataire($user->getPrestataire());
```

#### Changement de statut

```php
$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE); // ⚠️ Changement d'état crucial
```

---

## 5. Patterns et Bonnes Pratiques

### 5.1 Gestion d'Erreurs Consistante

```php
try {
    // Logique métier
    $entityManager->flush();

    return $this->json(['status' => 'success', 'data' => $result]);
} catch (\Exception $e) {
    return $this->json([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ], Response::HTTP_INTERNAL_SERVER_ERROR);
}
```

### 5.2 Validation en Cascade

1. **Validation structurelle** : Champs requis présents
2. **Validation métier** : Via `AnnonceValidationService`
3. **Validation relationnelle** : Entités liées existent
4. **Validation de sécurité** : Permissions utilisateur

### 5.3 Logging Systématique

```php
$this->apiLogger->logCreate('ANNONCES', $annonce->getId(), $auteur, [
    'type' => 'livraison',
    'titre' => $annonce->getTitre(),
    'prix' => $annonce->getPrix()
]);
```

**Informations tracées** :

- **Qui** : Utilisateur responsable
- **Quoi** : Type d'action et entité
- **Quand** : Timestamp automatique
- **Contexte** : Données métier importantes

---

## 6. Flux de Données Complet

### Exemple : Création d'une livraison

```mermaid
graph TD
    A[Frontend envoie POST /api/annonces/livraisons] --> B[Réception des données]
    B --> C[Transformation noms de champs]
    C --> D[Validation structurelle]
    D --> E[Validation métier]
    E --> F[Vérification relations]
    F --> G[Création ANNONCES]
    G --> H[Création ANNONCESLIVRAISONS]
    H --> I[Persistance BDD]
    I --> J[Logging action]
    J --> K[Retour JSON succès]
```

### Exemple : Acceptation de prestation

```mermaid
graph TD
    A[Prestataire POST /api/annonces/prestataires/123/accept] --> B[Vérification droits]
    B --> C[Vérification disponibilité]
    C --> D[Création PRESTATIONS]
    D --> E[Changement statut ACCEPTEE]
    E --> F[Persistance atomique]
    F --> G[Logging acceptation]
    G --> H[Retour confirmation]
```

---

## 7. Points Critiques à Retenir

### 7.1 Ordre de Persistance

```php
// ✅ CORRECT : Parent d'abord, enfant ensuite
$entityManager->persist($annonce);        // Parent
$entityManager->persist($annonceLivraison); // Enfant
$entityManager->flush(); // Transaction atomique
```

### 7.2 Gestion des IDs

- **ID parent** (`$annonce->getId()`) : Pour consultation générale
- **ID spécialisé** (`$annonceLivraison->getId()`) : Pour modification spécifique

### 7.3 Statuts d'Annonces

```php
enum StatutAnnonce {
    ACTIVE,    // Disponible
    ACCEPTEE,  // Prise en charge
    TERMINEE,  // Complétée
    ANNULEE    // Annulée
}
```

### 7.4 Sécurité

- **Authentification** : Vérification session sur chaque endpoint
- **Autorisation** : Contrôle des rôles pour certaines actions
- **Validation** : Données nettoyées et validées
- **Logging** : Traçabilité complète des actions

---

## 8. Debug et Maintenance

### Endpoints de Debug

```php
#[Route('/debug/prestations-acceptees')]     // Voir toutes les prestations
#[Route('/debug/prestataires')]              // Statistiques prestataires
```

### Logs Temporaires

```php
error_log("🚀 DEBUG API: Données reçues = " . json_encode($data));
```

**Usage** : Ajouter temporairement pour diagnostiquer des problèmes

---

## Conclusion

Le `AnnoncesApiController` illustre parfaitement l'architecture API d'OMNIOWL :

✅ **Séparation des responsabilités** : Un contrôleur par domaine métier  
✅ **Validation en couches** : Structurelle, métier, relationnelle  
✅ **Gestion d'erreurs robuste** : Codes HTTP appropriés et messages clairs  
✅ **Logging complet** : Traçabilité pour audit et debug  
✅ **Architecture évolutive** : Facilement extensible pour nouveaux types

Ce pattern se retrouve dans tous les contrôleurs API du projet, garantissant une **cohérence et une maintenabilité optimales**.
