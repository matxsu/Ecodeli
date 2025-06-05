# 🛠️ Diagnostic Erreur 401 Unauthorized

## 🎯 Problème Identifié

```
Erreur de connexion: HTTP/1.1 401 Unauthorized returned for "http://192.168.1.212:727/api/auth/login"
```

## 🔍 Diagnostic avec la Console

### Étape 1 : Diagnostic Complet

Ouvrez la console de débogage (`Ctrl + Shift + D`) et lancez :

```javascript
diagnoseAPI();
```

Cette commande va tester :

- ✅ Accessibilité du serveur
- ✅ Endpoint API racine
- ⚠️ Endpoint auth/login (GET vs POST)
- 📤 POST avec données vides
- 📋 Autres routes disponibles

### Étape 2 : Test Login Spécifique

```javascript
testLogin("mr.elattar.hicham@gmail.com", "azerty");
```

### Étape 3 : Vérifier la Session

```javascript
showSession();
```

## 🔧 Causes Possibles de l'Erreur 401

### 1. **Problème d'Authentification API**

- ❌ Identifiants incorrects en base de données
- ❌ Hash du mot de passe ne correspond pas
- ❌ Utilisateur inexistant ou désactivé

### 2. **Problème de Configuration API**

- ❌ Endpoint `/api/auth/login` non configuré correctement
- ❌ Controller `AuthApiController` non fonctionnel
- ❌ Route API non accessible

### 3. **Problème de Base de Données**

- ❌ Connexion BDD impossible
- ❌ Table `COMPTE` non accessible
- ❌ Données utilisateur corrompues

## 🛠️ Solutions par Ordre de Priorité

### Solution 1 : Vérifier l'API Directement

#### Test avec cURL :

```bash
curl -X POST http://192.168.1.212:727/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"mr.elattar.hicham@gmail.com","password":"azerty"}'
```

#### Test avec la Console (plus simple) :

```javascript
// Dans la console de débogage
diagnoseAPI();
testLogin("mr.elattar.hicham@gmail.com", "azerty");
```

### Solution 2 : Vérifier la Base de Données

#### Vérification SQL directe :

```sql
-- Vérifier si l'utilisateur existe
SELECT * FROM COMPTE WHERE email = 'mr.elattar.hicham@gmail.com';

-- Vérifier le hash du mot de passe
SELECT email, password FROM COMPTE WHERE email = 'mr.elattar.hicham@gmail.com';
```

#### Via l'API (test indirect) :

```javascript
// Tester si l'API users fonctionne
testUsers();
```

### Solution 3 : Vérifier le Controller AuthApiController

#### Localisation : `src/Controller/AuthApiController.php`

Points à vérifier :

1. ✅ Route `/api/auth/login` configurée
2. ✅ Méthode POST acceptée
3. ✅ Validation des données reçues
4. ✅ Hash password correct
5. ✅ Réponse JSON correcte

### Solution 4 : Configuration Symfony

#### Vérifier les routes :

```bash
php bin/console debug:router | grep auth
```

#### Vérifier la configuration API :

```bash
php bin/console debug:container | grep api
```

## 📊 Interprétation des Résultats

### Si `diagnoseAPI()` retourne :

#### ✅ **Tous les tests passent SAUF auth/login**

**Problème** : Controller AuthApiController spécifique
**Action** : Vérifier le code du controller et la logique d'authentification

#### ❌ **Serveur inaccessible**

**Problème** : Serveur Symfony arrêté ou IP incorrecte
**Action** :

```bash
php bin/console server:start 192.168.1.212:727
```

#### ❌ **API inaccessible mais serveur OK**

**Problème** : Configuration des routes API
**Action** : Vérifier la configuration des routes dans `config/routes.yaml`

#### ⚠️ **POST auth/login retourne 400/422**

**Problème** : Structure des données envoyées
**Action** : Vérifier le format JSON attendu par l'API

## 🔍 Tests Avancés

### Test avec Différents Identifiants

```javascript
// Test avec d'autres comptes (si disponibles)
testLogin("admin@test.com", "admin");
testLogin("test@test.com", "test");

// Test avec identifiants invalides (pour voir le comportement)
testLogin("inexistant@test.com", "mauvais");
```

### Test de la Structure de Réponse

```javascript
// Voir exactement ce que retourne l'API
fetch("http://192.168.1.212:727/api/auth/login", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({
    email: "mr.elattar.hicham@gmail.com",
    password: "azerty",
  }),
})
  .then((response) => {
    console.log("Status:", response.status);
    console.log("Headers:", response.headers);
    return response.text(); // Utiliser text() au lieu de json() au cas où
  })
  .then((data) => console.log("Body:", data))
  .catch((error) => console.error("Error:", error));
```

## 🎯 Action Immédiate Recommandée

1. **Lancez le diagnostic** :

   ```javascript
   diagnoseAPI();
   ```

2. **Analysez les résultats** selon les patterns ci-dessus

3. **Testez avec identifiants** :

   ```javascript
   testLogin("mr.elattar.hicham@gmail.com", "azerty");
   ```

4. **Vérifiez la base de données** si l'API ne répond pas correctement

5. **Consultez les logs Symfony** : `var/log/dev.log`

## 📞 Support Debug

Si le problème persiste après ces tests :

1. **Copiez les résultats** de `diagnoseAPI()`
2. **Copiez les résultats** de `testLogin()`
3. **Vérifiez les logs** Symfony pour les erreurs serveur
4. **Testez avec cURL** pour éliminer les problèmes JavaScript

La console de débogage va vous donner toutes les informations nécessaires pour identifier la cause exacte de l'erreur 401 ! 🎯
