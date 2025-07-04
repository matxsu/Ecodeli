# Fonctionnalité de Modification des Annonces - EcoDeli

## 🎯 Vue d'ensemble

Cette fonctionnalité permet aux utilisateurs particuliers de modifier leurs annonces existantes directement depuis l'interface web. Elle prend en charge les trois types d'annonces : **Livraison**, **Prestation**, et **Trajet**.

## 🚀 Fonctionnalités implémentées

### ✅ Endpoints API (Backend)

**Nouveaux endpoints de modification dans `AnnoncesApiController.php` :**

- `PUT /api/annonces/livraisons/{id}` - Modification d'annonce de livraison
- `PUT /api/annonces/prestataires/{id}` - Modification d'annonce de prestation
- `PUT /api/annonces/trajets/{id}` - Modification d'annonce de trajet

**Caractéristiques :**

- Validation complète des données d'entrée
- Vérification des permissions (propriétaire uniquement)
- Gestion des relations entre entités
- Gestion d'erreurs robuste avec codes HTTP appropriés
- Support de la mise à jour partielle (seuls les champs fournis sont modifiés)

### ✅ Routes Web (Interface utilisateur)

**Nouvelles routes dans `AnnoncesController.php` :**

- `GET /annonces/{id}/edit` - Affichage du formulaire d'édition
- `POST /annonces/{id}/update/livraison` - Traitement modification livraison
- `POST /annonces/{id}/update/prestation` - Traitement modification prestation
- `POST /annonces/{id}/update/trajet` - Traitement modification trajet

**Caractéristiques :**

- Vérification d'authentification et de propriétaire
- Pré-remplissage automatique du formulaire avec les données existantes
- Logging automatique des modifications via `ApiLoggerService`
- Validation côté serveur et retours JSON

### ✅ Interface utilisateur

**Template d'édition `edit.html.twig` :**

- Design moderne et responsive
- Formulaire adaptatif selon le type d'annonce
- Champs pré-remplis avec les valeurs existantes
- Validation en temps réel côté client
- Messages de feedback utilisateur
- Interface AJAX pour une expérience fluide

**Amélioration de la liste `list.html.twig` :**

- Nouveau bouton "✏️ Modifier" sur chaque annonce
- Réorganisation des boutons d'action
- Styles améliorés pour tous les boutons

## 🎨 Interface utilisateur

### Page d'édition

L'interface d'édition s'adapte automatiquement selon le type d'annonce :

#### 🚚 Livraison

- Titre, description, prix, dates
- Lieu de départ et lieu d'arrivée
- Sélection du colis à livrer

#### 🔧 Prestation

- Titre, description, prix, dates
- Lieu de la prestation
- Type de prestation (sélection dans une liste)

#### 🚗 Trajet

- Titre, description, prix, dates
- Lieu de départ et destination
- Nombre de passagers

### Fonctionnalités UX

- **Pré-remplissage automatique** : Tous les champs sont remplis avec les valeurs actuelles
- **Validation temps réel** : Messages d'erreur instantanés
- **État de chargement** : Interface désactivée pendant la soumission
- **Messages de feedback** : Succès/erreur clairement affichés
- **Navigation intuitive** : Boutons de retour et liens contextuels

## 🔧 Utilisation

### Pour les utilisateurs

1. **Accéder à la liste des annonces** : `/annonces/`
2. **Cliquer sur "✏️ Modifier"** sur l'annonce souhaitée
3. **Modifier les champs** souhaités dans le formulaire
4. **Cliquer sur "💾 Enregistrer"** pour sauvegarder
5. **Redirection automatique** vers la liste des annonces

### Pour les développeurs

#### Test des endpoints API

```bash
# Modification d'une annonce de livraison
curl -X PUT http://localhost:727/api/annonces/livraisons/1 \
  -H "Content-Type: application/json" \
  -d '{
    "titre": "Nouveau titre",
    "description": "Nouvelle description",
    "prix": 25.50,
    "date_heure_debut": "2024-01-15T10:00:00",
    "lieu_depart_id": 1,
    "lieu_arrivee_id": 2,
    "colis_id": 1
  }'
```

#### Accès direct aux pages

- Édition : `/annonces/{id}/edit`
- Liste : `/annonces/`

## 🛡️ Sécurité

### Contrôles d'accès

- **Authentification requise** : Seuls les utilisateurs connectés peuvent modifier
- **Vérification de propriétaire** : Seul l'auteur peut modifier son annonce
- **Validation des données** : Validation complète côté serveur
- **Validation des relations** : Vérification de l'existence des entités liées

### Logging et audit

- **Logging automatique** : Toutes les modifications sont enregistrées
- **Données avant/après** : Conservation des anciennes et nouvelles valeurs
- **Traçabilité** : Utilisateur, timestamp, et détails de la modification

## 📊 Intégration avec l'existant

### Compatibilité

- **Compatible** avec le système d'authentification existant
- **Réutilise** les entités et repositories existants
- **Intègre** le système de logging `ApiLoggerService`
- **Respecte** les groupes de sérialisation Symfony

### Évolutions futures possibles

- **Modification en lot** : Sélection multiple d'annonces
- **Historique des modifications** : Affichage des versions précédentes
- **Notifications** : Alertes lors de modifications importantes
- **Validation avancée** : Règles métier plus complexes

## 🐛 Résolution de problèmes

### Erreurs courantes

#### 403 Forbidden

**Cause** : L'utilisateur n'est pas propriétaire de l'annonce
**Solution** : Vérifier que l'utilisateur connecté est bien l'auteur

#### 404 Not Found

**Cause** : Annonce inexistante ou type d'annonce incorrect
**Solution** : Vérifier l'ID et le type d'annonce

#### 400 Bad Request

**Cause** : Données de formulaire invalides
**Solution** : Vérifier les champs requis et les formats de données

### Débogage

```javascript
// Console de débogage disponible (Ctrl+Shift+D)
// Test d'accès aux annonces
testAPI();
testAnnonces();
```

## 📝 Structure de données

### Format des données de modification

```json
{
	"titre": "string (requis)",
	"description": "string (requis)",
	"prix": "float (requis, > 0)",
	"date_heure_debut": "datetime (requis)",
	"date_heure_fin": "datetime (optionnel)",
	"lieu_depart_id": "integer (requis)",

	// Spécifique aux livraisons
	"lieu_arrivee_id": "integer",
	"colis_id": "integer",

	// Spécifique aux prestations
	"type_prestation_id": "integer",

	// Spécifique aux trajets
	"lieu_destination_id": "integer",
	"nombre_passager": "integer (1-8)"
}
```

## ✅ Tests recommandés

### Scénarios de test

1. **Modification réussie** de chaque type d'annonce
2. **Tentative de modification** par un utilisateur non-propriétaire
3. **Validation des champs** requis et optionnels
4. **Gestion des erreurs** réseau et serveur
5. **Interface responsive** sur mobile/desktop

### Comptes de test

Utiliser les comptes configurés dans `testing_guide.md` :

- Ahmed El Attar : `mr.elattar.hicham@gmail.com` / `azerty`
- Mathis Ngo : `mathis.ngoo@gmail.com` / `bzerty`

---

## 🎉 Résumé

La fonctionnalité de modification des annonces est maintenant **complètement opérationnelle** avec :

- ✅ **3 endpoints API** de modification
- ✅ **4 nouvelles routes web** (1 GET + 3 POST)
- ✅ **1 template d'édition** adaptatif et moderne
- ✅ **Bouton "Modifier"** dans la liste des annonces
- ✅ **Sécurité et logging** intégrés
- ✅ **Interface utilisateur** intuitive et responsive

Les utilisateurs peuvent maintenant **créer**, **modifier**, **voir** et **supprimer** leurs annonces avec une expérience utilisateur complète et sécurisée ! 🚀
