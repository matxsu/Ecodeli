# 🛠️ Guide de Résolution - Problèmes de Connexion Utilisateur

## 🎯 Symptôme

Un utilisateur ne peut pas se connecter (erreur 401) alors qu'Ahmed fonctionne.

## 🔍 Diagnostic Rapide

### 1. **Test avec Console de Debug**

```javascript
// Ouvrir la console (Ctrl+Shift+D)
testLogin("email-utilisateur@example.com", "son-mot-de-passe");
```

### 2. **Vérifications Base de Données**

#### Vérifier l'utilisateur existe :

```sql
SELECT * FROM compte WHERE email = 'email-utilisateur@example.com';
```

#### Vérifier le hash du mot de passe :

```sql
SELECT email, passwd_hash FROM compte WHERE email = 'email-utilisateur@example.com';
```

## 🔧 Problèmes Fréquents

### **Problème A : Hash de Mot de Passe Incorrect**

**Cause** : Le mot de passe en BDD n'est pas haché correctement

**Solution** : Regénérer le hash

```php
// Dans un script PHP ou la console Symfony
$password = 'le-mot-de-passe-en-clair';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
```

Puis mettre à jour en BDD :

```sql
UPDATE compte
SET passwd_hash = '$2y$10$nouveau-hash-généré...'
WHERE email = 'email-utilisateur@example.com';
```

### **Problème B : Utilisateur sans Types Associés**

**Cause** : Pas d'entrée dans les tables `particulier`, `livreur`, etc.

**Solution** : L'API gère automatiquement ce cas et assigne le type "particulier" par défaut.

### **Problème C : Format Email Incorrect**

**Cause** : Espaces, casse différente, caractères spéciaux

**Solution** : Vérifier l'email exact

```sql
-- Recherche approximative
SELECT * FROM compte WHERE email LIKE '%partie-email%';
```

## 📋 Checklist de Création d'Utilisateur

### ✅ **Nouvel Utilisateur Manuel**

```sql
INSERT INTO compte (email, nom, prenom, date_naissance, passwd_hash, date_creation_compte)
VALUES (
    'utilisateur@test.com',
    'Nom',
    'Prenom',
    '1990-01-01',
    '$2y$10$hash-généré-avec-password_hash',
    NOW()
);
```

### ✅ **Génération Hash Sécurisé**

```php
// Utiliser toujours password_hash() en PHP
$hash = password_hash('motdepasse', PASSWORD_DEFAULT);
```

### ✅ **Test de Connexion**

```javascript
// Dans la console de debug
testLogin("utilisateur@test.com", "motdepasse");
```

## 🎯 Procédure Complète

1. **Créer l'utilisateur** avec hash correct
2. **Tester la connexion** avec la console debug
3. **Si échec** : vérifier email et hash
4. **Si succès** : utilisateur opérationnel

## 💡 Bonnes Pratiques

### **Hash de Mot de Passe**

- ✅ Utiliser `password_hash()` PHP
- ❌ Jamais MD5, SHA1, ou stockage en clair
- ✅ Tester avec `password_verify()`

### **Types d'Utilisateur**

- L'API assigne automatiquement "particulier" par défaut
- Pour multi-types, créer les entrées dans les tables correspondantes
- Ahmed a les types "particulier" + "livreur" configurés spécialement

### **Test et Debug**

- Toujours utiliser la console de debug en premier
- Vérifier les logs Symfony si problème persistant
- La commande `diagnoseAPI()` donne un aperçu complet

## 🚨 Erreurs à Éviter

- ❌ Copier-coller les hash entre utilisateurs
- ❌ Modifier manuellement les hash sans les régénérer
- ❌ Oublier de tester après création
- ❌ Utiliser des mots de passe faibles en développement

---

**En cas de problème persistant** : utiliser `diagnoseAPI()` dans la console pour un diagnostic complet ! 🔍
