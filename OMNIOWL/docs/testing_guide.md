# Guide de Test - Système de Connexion et Dashboards Multiples

## Comptes de Test Disponibles

D'après les données du fichier `remplissage.sql`, voici les comptes disponibles pour les tests :

### 1. Ahmed El Attar (ID: 1)

- **Email** : `mr.elattar.hicham@gmail.com`
- **Mot de passe** : `azerty` (haché)
- **Types disponibles** : Particulier + Livreur
- **Dashboards accessibles** : 🏠 Particulier, 🚚 Livreur

### 2. Mathis Ngo (ID: 2)

- **Email** : `mathis.ngoo@gmail.com`
- **Mot de passe** : `bzerty` (haché)
- **Types disponibles** : Particulier + Livreur
- **Dashboards accessibles** : 🏠 Particulier, 🚚 Livreur

### 3. Arthur Pelcat (ID: 3)

- **Email** : `arthur.pelcat@gmail.com`
- **Mot de passe** : `czerty` (haché)
- **Types disponibles** : Commerçant + Prestataire
- **Dashboards accessibles** : 🏪 Commerçant, 🔧 Prestataire

### 4. Admin Test (ID: 4)

- **Email** : `admin@test.com`
- **Mot de passe** : Le mot de passe est déjà haché dans la BDD
- **Types disponibles** : Admin (+ accès à tous les autres)
- **Dashboards accessibles** : ⚙️ Admin, 🏠 Particulier, 🚚 Livreur, 🔧 Prestataire, 🏪 Commerçant

## Scénarios de Test

### Test 1 : Connexion Utilisateur Multi-Rôles (Ahmed)

1. **Accéder** à la page d'accueil : `http://localhost:727/`
2. **Cliquer** sur le bouton "Connexion" dans le header ou sur la page d'accueil
3. **Vérifier** : Redirection vers `/connexion`
4. **Saisir** :
   - Email : `mr.elattar.hicham@gmail.com`
   - Mot de passe : `azerty`
5. **Cliquer** sur "Se connecter"
6. **Vérifier** : Redirection vers page de sélection de dashboard
7. **Observer** : 2 cartes disponibles (Particulier + Livreur)
8. **Tester** : Clic sur chaque dashboard pour vérifier la navigation

**Résultat attendu** :

- ✅ Connexion réussie
- ✅ Page de sélection affichée avec nom/email de l'utilisateur
- ✅ 2 cartes de dashboard (bleu Particulier + vert Livreur)
- ✅ Navigation vers chaque dashboard fonctionnelle

### Test 2 : Connexion Commerçant (Arthur)

1. **Accéder** à la page d'accueil
2. **Saisir** :
   - Email : `arthur.pelcat@gmail.com`
   - Mot de passe : `czerty`
3. **Cliquer** sur "Se connecter"
4. **Vérifier** : 2 cartes disponibles (Commerçant + Prestataire)

**Résultat attendu** :

- ✅ 2 cartes : violet Commerçant + orange Prestataire
- ✅ Informations business affichées dans le dashboard commerçant

### Test 3 : Connexion Administrateur (Admin)

1. **Accéder** à la page d'accueil
2. **Saisir** :
   - Email : `admin@test.com`
   - Mot de passe : [mot de passe haché en BDD]
3. **Cliquer** sur "Se connecter"
4. **Vérifier** : Toutes les cartes de dashboard disponibles

**Résultat attendu** :

- ✅ 5 cartes de dashboard (tous les types)
- ✅ Dashboard admin avec badge "ADMINISTRATEUR"
- ✅ Statistiques globales affichées

### Test 4 : Gestion des Erreurs

1. **Tenter une connexion** avec des identifiants invalides
2. **Vérifier** : Message d'erreur affiché
3. **Tenter l'accès direct** à `/assets/pages/dashboard_selection.html` sans connexion
4. **Vérifier** : Redirection vers page de connexion

**Résultat attendu** :

- ✅ Messages d'erreur clairs
- ✅ Protection contre l'accès direct aux pages

### Test 5 : Interface et Responsive Design

1. **Tester sur différentes tailles d'écran** :
   - Desktop (1920x1080)
   - Tablet (768x1024)
   - Mobile (375x667)
2. **Vérifier** :
   - Disposition des cartes de dashboard
   - Lisibilité du contenu
   - Interactions tactiles

**Résultat attendu** :

- ✅ Design responsive sur tous les écrans
- ✅ Animations fluides
- ✅ Boutons facilement cliquables

## API Testing

### Test de l'Endpoint d'Authentification

#### Test avec cURL

```bash
# Test connexion réussie
curl -X POST http://localhost:727/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"mr.elattar.hicham@gmail.com","password":"azerty"}'

# Réponse attendue :
{
  "status": "success",
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "email": "mr.elattar.hicham@gmail.com",
      "nom": "El Attar",
      "prenom": "Ahmed",
      "available_types": ["particulier", "livreur"]
    }
  }
}
```

#### Test avec Postman

1. **Méthode** : POST
2. **URL** : `http://localhost:727/api/auth/login`
3. **Headers** : `Content-Type: application/json`
4. **Body** : JSON avec email/password
5. **Vérifier** : Status 200 et structure de réponse

## Checklist de Validation

### ✅ Authentification

- [ ] Connexion avec identifiants valides
- [ ] Rejet des identifiants invalides
- [ ] Messages d'erreur appropriés
- [ ] Sécurité des mots de passe (hashage)

### ✅ Détection des Types d'Utilisateur

- [ ] Utilisateur particulier + livreur → 2 dashboards
- [ ] Utilisateur commerçant + prestataire → 2 dashboards
- [ ] Administrateur → 5 dashboards
- [ ] Utilisateur sans rôles spéciaux → 1 dashboard (particulier)

### ✅ Interface Utilisateur

- [ ] Page de sélection responsive
- [ ] Cartes de dashboard correctement stylées
- [ ] Thèmes couleurs cohérents
- [ ] Animations et transitions fluides
- [ ] Bouton de déconnexion fonctionnel

### ✅ Navigation

- [ ] Redirection après connexion
- [ ] Accès aux différents dashboards
- [ ] Retour à la sélection possible
- [ ] Protection des pages sans authentification

### ✅ Données Utilisateur

- [ ] Transfert correct des données via sessionStorage
- [ ] Affichage du nom/email utilisateur
- [ ] Persistance des données pendant la session
- [ ] Nettoyage à la déconnexion

## Problèmes Potentiels et Solutions

### Problème : Mot de passe non reconnu

**Solution** : Vérifier que les mots de passe en base sont bien hashés avec `password_hash()`

### Problème : Page de sélection vide

**Solution** : Vérifier que les données sont bien stockées en sessionStorage via la console navigateur

### Problème : Dashboards non affichés

**Solution** : Vérifier les relations dans la base de données (tables particulier, livreur, etc.)

### Problème : Erreur 500 sur l'API

**Solution** : Consulter les logs Symfony pour identifier l'erreur de serveur

## Commandes Utiles

### Vérification des Logs Symfony

```bash
cd Projet-Annuel-ESGI2/OMNIOWL
tail -f var/log/dev.log
```

### Clear du Cache Symfony

```bash
php bin/console cache:clear
```

### Vérification de la Base de Données

```bash
php bin/console doctrine:schema:validate
```
