# Guide de la Console de Débogage EcoDeli

## Vue d'ensemble

La console de débogage EcoDeli est un outil intégré qui permet de tester facilement l'API, inspecter les données de session et déboguer les fonctionnalités du site directement depuis le navigateur.

## Activation et Utilisation

### Ouverture de la Console

- **Raccourci clavier** : `Ctrl + Shift + D`
- **Alternative** : Tapez `window.ecoDebug.showConsole()` dans la console navigateur

### Interface

La console s'affiche dans une fenêtre flottante en haut à droite avec :

- 🚚 **En-tête** : Titre et bouton de fermeture
- 📊 **Zone d'affichage** : Résultats des commandes avec horodatage
- ⌨️ **Zone de saisie** : Input pour taper les commandes (Entrée pour exécuter)

## Commandes Disponibles

### 🔍 Test de l'API

#### `testAPI()`

Test la connexion de base à l'API.

```javascript
testAPI();
```

**Résultat** : Status de la connexion et données de réponse

#### `testLogin(email, password)`

Test la connexion avec des identifiants spécifiques.

```javascript
testLogin("mr.elattar.hicham@gmail.com", "azerty");
```

**Résultat** :

- ✅ Succès : Informations utilisateur et types de comptes disponibles
- ❌ Échec : Message d'erreur détaillé

#### `testUsers()`

Récupère la liste de tous les utilisateurs.

```javascript
testUsers();
```

#### `testAnnonces()`

Récupère la liste de toutes les annonces.

```javascript
testAnnonces();
```

### 🗃️ Gestion des Sessions

#### `showSession()`

Affiche toutes les données de session (PHP, sessionStorage, localStorage).

```javascript
showSession();
```

#### `clearSession()`

Vide complètement le sessionStorage et localStorage.

```javascript
clearSession();
```

### 🔧 Utilitaires

#### `help()`

Affiche l'aide complète dans la console.

```javascript
help();
```

#### `setApiUrl(url)`

Change l'URL de base de l'API.

```javascript
setApiUrl("http://localhost:8000/api");
```

## Exemples Pratiques

### Scénario 1 : Tester la Connexion

```javascript
// 1. Vérifier que l'API est accessible
testAPI();

// 2. Tester avec les identifiants d'Ahmed (multi-rôles)
testLogin("mr.elattar.hicham@gmail.com", "azerty");

// 3. Voir les données stockées après connexion
showSession();
```

### Scénario 2 : Déboguer un Problème de Session

```javascript
// 1. Vider les données existantes
clearSession();

// 2. Tenter une nouvelle connexion
testLogin("user@example.com", "password");

// 3. Vérifier ce qui a été stocké
showSession();
```

### Scénario 3 : Tester les Différents Endpoints

```javascript
// 1. Lister les utilisateurs
testUsers();

// 2. Lister les annonces
testAnnonces();

// 3. Tester avec une autre URL d'API
setApiUrl("http://192.168.1.212:727/api");
testAPI();
```

## Types de Messages

La console utilise un code couleur pour les messages :

| Couleur   | Type    | Description          |
| --------- | ------- | -------------------- |
| 🟢 Vert   | Success | Opération réussie    |
| 🔴 Rouge  | Error   | Erreur rencontrée    |
| 🔵 Bleu   | API     | Appel API en cours   |
| 🟠 Orange | Warning | Avertissement        |
| ⚪ Blanc  | Info    | Information générale |

## Codes d'Erreur Courants

### Erreurs de Connexion API

#### `Method Not Allowed (Allow: POST)`

```
❌ Erreur: Method Not Allowed (Allow: POST)
```

**Cause** : Tentative d'accès GET à un endpoint POST
**Solution** : Vérifier que la méthode HTTP est correcte

#### `Failed to fetch`

```
❌ Erreur API: Failed to fetch
```

**Cause** : Serveur inaccessible ou CORS
**Solutions** :

- Vérifier que le serveur est démarré sur le bon port
- Contrôler la configuration CORS
- Tester avec `setApiUrl()` pour changer l'URL

#### `401 Unauthorized`

```
❌ Connexion échouée: Identifiants invalides
```

**Cause** : Email/mot de passe incorrect
**Solution** : Vérifier les identifiants dans la base de données

### Erreurs de Session

#### `Session Storage Empty`

```
📭 SessionStorage vide
```

**Normal** : Après `clearSession()` ou première visite

## Configuration et Personnalisation

### Changer l'URL de l'API

Par défaut : `http://192.168.1.212:727/api`

```javascript
// Temporaire (session actuelle)
setApiUrl("http://localhost:8000/api");

// Permanent (modifier debug-console.js)
// Ligne 6: this.apiBaseUrl = 'votre-nouvelle-url';
```

### Ajouter des Commandes Personnalisées

Éditez `public/assets/js/debug-console.js` dans la méthode `addGlobalHelpers()` :

```javascript
window.maCommande = async () => {
  this.log("🔧 Ma commande personnalisée", "api");
  try {
    // Votre code ici
    const result = await fetch(`${this.apiBaseUrl}/mon-endpoint`);
    const data = await result.json();
    this.log(`✅ Résultat: ${JSON.stringify(data)}`, "success");
    return data;
  } catch (error) {
    this.log(`❌ Erreur: ${error.message}`, "error");
  }
};
```

## Intégration avec le Flux de Développement

### Phase 1 : Développement API

```javascript
// Tester les nouveaux endpoints
testAPI();
testUsers();
testAnnonces();
```

### Phase 2 : Test Authentification

```javascript
// Tester différents comptes utilisateur
testLogin("admin@ecodeli.com", "password");
testLogin("user@ecodeli.com", "password");
```

### Phase 3 : Débogage Session

```javascript
// Analyser le stockage des données
showSession();
// Nettoyer pour tests
clearSession();
```

## Sécurité et Limitations

### ⚠️ Utilisation en Développement Uniquement

- La console utilise `eval()` pour exécuter les commandes
- **NE PAS utiliser en production**
- Réservée aux environnements de développement et test

### Données Sensibles

- Les mots de passe apparaissent en clair dans la console
- Éviter d'utiliser avec de vraies données utilisateur
- Utiliser uniquement des comptes de test

### CORS et Restrictions

- L'API doit autoriser les requêtes depuis le frontend
- Certains endpoints peuvent nécessiter une authentification préalable

## Intégration avec d'Autres Outils

### Console Navigateur

La console de débogage complète la console du navigateur :

```javascript
// Dans la console navigateur
window.ecoDebug; // Accès à l'instance de la console
window.testLogin; // Fonctions disponibles globalement
window.showSession; // etc.
```

### Outils de Développement

Utilisez conjointement avec :

- **DevTools Network** : Voir les requêtes HTTP réelles
- **DevTools Application** : Inspecter sessionStorage/localStorage
- **DevTools Console** : Logs détaillés et stack traces

## Résolution de Problèmes

### La Console ne s'Ouvre Pas

1. Vérifier que le script est chargé : `F12 > Sources > assets/js/debug-console.js`
2. Essayer d'ouvrir manuellement : `window.ecoDebug.showConsole()`
3. Vérifier les erreurs JavaScript dans la console navigateur

### Les Commandes ne Fonctionnent Pas

1. Vérifier la connexion réseau
2. Tester l'URL API avec `setApiUrl()`
3. Contrôler les logs dans DevTools Network

### Problèmes de Performance

- La console stocke tous les logs en mémoire
- Rafraîchir la page pour vider l'historique
- Limiter l'utilisation avec de gros volumes de données

## Raccourcis et Astuces

### Raccourcis Clavier

- `Ctrl + Shift + D` : Ouvrir/fermer la console
- `Entrée` : Exécuter la commande
- `Échap` : Fermer la console (dans l'input)

### Commandes Rapides

```javascript
// Tests rapides
testAPI();
testLogin("mr.elattar.hicham@gmail.com", "azerty");
showSession();

// Nettoyage rapide
clearSession();

// Aide rapide
help();
```

### Copier-Coller

Les résultats JSON peuvent être copiés depuis la console pour analyse externe.

---

## Maintenance et Évolution

### Mise à Jour de l'URL API

Quand l'IP du serveur change, mettre à jour la ligne 6 de `debug-console.js` :

```javascript
this.apiBaseUrl = "http://NOUVELLE-IP:727/api";
```

### Ajout de Nouveaux Endpoints

Pour chaque nouvel endpoint API, ajouter une fonction de test correspondante.

### Version de Production

Avant la mise en production, supprimer ou désactiver :

```html
<!-- Retirer cette ligne du template base.html.twig -->
<script src="{{ asset('assets/js/debug-console.js') }}"></script>
```
