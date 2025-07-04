# 🚀 Console de Débogage - Démarrage Rapide

## 🎯 Première Utilisation

### 1. Ouvrir la Console

1. Aller sur `http://192.168.1.212:727/`
2. Appuyer sur `Ctrl + Shift + D`
3. Une fenêtre de console s'ouvre en haut à droite

### 2. Tests de Base

Dans la console, taper ces commandes une par une :

```javascript
// Test de connexion API
testAPI();
```

```javascript
// Test de connexion utilisateur
testLogin("mr.elattar.hicham@gmail.com", "azerty");
```

```javascript
// Voir les données de session
showSession();
```

## 🔧 Commandes Essentielles

| Commande                 | Description        | Exemple                                  |
| ------------------------ | ------------------ | ---------------------------------------- |
| `testAPI()`              | Test connexion API | `testAPI()`                              |
| `testLogin(email, pass)` | Test connexion     | `testLogin('user@test.com', 'password')` |
| `showSession()`          | Voir session       | `showSession()`                          |
| `clearSession()`         | Vider session      | `clearSession()`                         |
| `help()`                 | Aide complète      | `help()`                                 |

## 🐛 Résolution Erreurs Courantes

### ❌ "Method Not Allowed"

**Problème** : L'endpoint API n'accepte pas la méthode HTTP
**Solution** : Vérifier que l'API est configurée pour POST sur `/auth/login`

### ❌ "Failed to fetch"

**Problème** : Serveur non accessible
**Solutions** :

1. Vérifier que le serveur Symfony est démarré
2. Tester avec une autre URL : `setApiUrl('http://localhost:727/api')`

### ❌ "401 Unauthorized"

**Problème** : Identifiants incorrects
**Solution** : Vérifier les identifiants en base de données

## 📊 Comptes de Test Disponibles

| Email                              | Mot de passe | Types de compte       |
| ---------------------------------- | ------------ | --------------------- |
| `mr.elattar.hicham@gmail.com`      | `azerty`     | Particulier + Livreur |
| _(autres comptes selon votre BDD)_ |              |                       |

## 🔍 Diagnostic Rapide

### Test complet en 30 secondes :

```javascript
// 1. API accessible ?
testAPI();

// 2. Login fonctionne ?
testLogin("mr.elattar.hicham@gmail.com", "azerty");

// 3. Session créée ?
showSession();

// 4. Aide si besoin
help();
```

## ⚡ Raccourcis

- `Ctrl + Shift + D` : Ouvrir/fermer console
- `Entrée` : Exécuter commande
- `×` (bouton) : Fermer console

---

## 📞 Support

En cas de problème :

1. Consulter `docs/debug_console_guide.md` pour la documentation complète
2. Vérifier la console navigateur (F12) pour les erreurs JavaScript
3. Tester avec `setApiUrl()` pour changer l'URL API

**Console prête ! 🎉**
