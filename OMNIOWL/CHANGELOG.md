# CHANGELOG - EcoDeli (OMNIOWL)

## [Version 2.2.0] - 2024-12-16

### 🐛 Corrections majeures

#### Récupération des vraies données via API

- **Dashboard Livreur** : Correction de la récupération des annonces de livraison via l'API `indexLivraisons`
- **Dashboard Prestataire** : Maintien de la récupération des annonces via l'API `getAvailableForPrestataires`
- **Templates** : Remplacement des données simulées par les vraies données depuis la base
- **DashboardController** : Ajout de la récupération des annonces livraison dans `livreur()` avec passage des variables `annonces` et `total_annonces` au template

#### Nettoyage des logs JavaScript

- **Suppression des logs verbeux** : Retrait des logs de scroll, survol et interactions mineures
- **Conservation des logs essentiels** : Garde uniquement les logs d'actions importantes pour le debugging
- **Templates concernés** :
     - `dashboard/prestataire.html.twig` : Nettoyage complet des logs de simulation
     - `dashboard/livreur.html.twig` : Nettoyage complet des logs de simulation
     - `includes/header.html.twig` : Suppression des logs de scroll et survol
     - `home/index.html.twig` : Suppression des logs de survol des cartes

### ✨ Améliorations des templates

#### Dashboard Prestataire

- **Données réelles** : Utilisation de la variable `{{ annonces }}` passée par le controller
- **Filtrage fonctionnel** : Implémentation du filtrage par titre et type de prestation
- **Actions réelles** : Redirection vers les vraies pages de consultation d'annonces
- **Interface** : Conservation du design moderne avec glassmorphism
- **Statistiques** : Animation des compteurs avec les vraies valeurs

#### Dashboard Livreur

- **Données réelles** : Utilisation des annonces de livraison depuis l'API
- **Structure** : Accès aux données via `annonce.annonce_parent` et `annonce.lieu_arrivee`
- **Filtrage** : Recherche par titre et filtrage par ville de destination
- **Actions** : Consultation et acceptation des vraies livraisons
- **Responsive** : Design adapté mobile avec animations fluides

### 🔧 Modifications techniques

#### API Integration

```php
// DashboardController::livreur() - Ajout récupération API
$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::indexLivraisons');
$annoncesData = json_decode($annoncesResponse->getContent(), true);
$annonces = $annoncesData['status'] === 'success' ? $annoncesData['data'] : [];
```

#### Template Data Binding

```twig
{# Prestataire - Utilisation vraies données #}
{% for annonce in annonces %}
  <div class="annonce-card {{ annonce.est_mon_annonce ? 'disabled' : '' }}">
    <h3>{{ annonce.titre }}</h3>
    <span>{{ annonce.type_prestation.nom }}</span>
  </div>
{% endfor %}

{# Livreur - Utilisation vraies données #}
{% for annonce in annonces %}
  <div class="livraison-card">
    <h3>{{ annonce.annonce_parent.titre }}</h3>
    <span>{{ annonce.lieu_arrivee.ville }}</span>
  </div>
{% endfor %}
```

#### JavaScript Logging

```javascript
// AVANT (trop verbeux)
console.log("👁️ [DASHBOARD] Survol annonce ID: " + id);
console.log("📜 [HEADER] Scroll à " + scrollY + "px");

// APRÈS (essentiel uniquement)
console.log("🎯 Sélection service:", title);
console.log("🔗 Navigation:", text, "→", href);
```

### 📋 Actions APIs utilisées

#### Pour les prestataires

- `GET /api/annonces/prestataires/available` - Annonces de prestation disponibles
- Filtre automatique des annonces (exclut les annonces de l'utilisateur)
- Données incluant : `titre`, `description`, `prix`, `type_prestation`, `lieu_depart`, `auteur`

#### Pour les livreurs

- `GET /api/annonces/livraisons` - Toutes les annonces de livraison
- Structure : `ANNONCESLIVRAISONS` avec relations vers `ANNONCES` parent et `LIEUXCONNU`
- Données incluant : `annonce_parent`, `lieu_arrivee`, `colis`

### 🎯 Objectifs atteints

1. ✅ **Récupération vraies données** : Fin des simulations, utilisation exclusive des APIs
2. ✅ **Logs optimisés** : Suppression du bruit, conservation du debugging utile
3. ✅ **Performance améliorée** : Moins de logs = interface plus fluide
4. ✅ **Debugging facilité** : Logs clairs et pertinents pour les problèmes réels
5. ✅ **UX préservée** : Design et animations maintenues intégralement

---

## [Version 2.1.3] - 2025-01-29

### 🔒 Améliorations de logique métier

- **Dashboard Livreur** : Empêchement de l'acceptation de ses propres annonces
     - Ajout de vérification `auteur.id == user_id` pour désactiver le bouton "Accepter"
     - Bouton remplacé par "🚫 Votre annonce" avec style désactivé
     - Message d'aide contextuel : "Vous ne pouvez pas accepter votre propre annonce"
     - Style CSS `.btn-disabled` pour les boutons non disponibles

### 🧹 Nettoyage de l'interface utilisateur

- **Dashboard Prestataire** : Suppression des boutons de création/gestion d'annonces
     - Retrait des boutons "Créer une annonce" et "Mes annonces" du header
     - Suppression de la section "Actions rapides" complète
     - Simplification de l'empty state avec bouton "Retour à l'accueil"
     - Suppression des fonctions JavaScript associées : `navigateTo()`, `showPrestataires()`, `showStatistics()`
- **Dashboard Livreur** : Suppression du bouton de gestion des livraisons
     - Retrait du bouton "Mes livraisons" du header pour cohérence
- **Dashboard Sélection** : Suppression du bouton debug
     - Retrait du bouton "🔍 DEBUG - Test Création Lieu" obsolète

### 📋 Séparation des responsabilités

- **Dashboards** : Focus exclusif sur la consultation des annonces disponibles
- **Création/Gestion** : Relegation vers les sections dédiées (hors dashboards)
- **UX** : Interface plus claire et moins encombrée
- **Logique** : Prévention des conflits d'intérêts (auto-acceptation)

## [Version 2.1.2] - 2025-01-29

### 🛡️ Corrections de sécurité Twig critiques

- **Dashboard Livreur** : Correction de l'erreur `Key "nom" does not exist`
     - Ajout de vérifications complètes pour `annonce.annonce_parent.auteur` et ses propriétés
     - Vérifications de sécurité pour `lieu_depart_connu`, `lieu_arrivee`, `colis`
     - Gestion robuste des propriétés nulles avec messages par défaut appropriés
- **Dashboard Prestataire** : Harmonisation des vérifications de sécurité
     - Ajout de vérifications pour `annonce.auteur` et ses propriétés
     - Cohérence dans l'affichage des informations client

### 🔒 Améliorations de robustesse

- **Template Twig** : Vérifications systématiques avec conditions `{% if %}` au lieu de simples `|default`
- **JavaScript** : Harmonisation des data-attributes avec les vérifications Twig
- **Filtrage** : Gestion sécurisée des villes nulles dans les filtres de recherche
- **Affichage** : Messages par défaut cohérents : "Non spécifié", "Client non spécifié", "Standard"

## [Version 2.1.1] - 2025-01-29

### 🐛 Corrections d'erreurs critiques

- **Dashboard Livreur** : Correction de l'erreur Twig `Key "compte" does not exist`
     - Remplacement de `annonce.annonce_parent.compte` par `annonce.annonce_parent.auteur`
     - Remplacement de `annonce.annonce_parent.date_creation` par `annonce.annonce_parent.timestamp_upload`
     - Correction de `lieu_depart` vers `lieu_depart_connu`
     - Ajout de vérifications de sécurité pour `delai_livraison`
- **Dashboard Prestataire & Livreur** : Correction des erreurs JavaScript
     - Suppression des références problématiques aux variables `header`, `mobileMenuButton`, `mobileMenu`
- **Header** : Ajout de vérifications de sécurité pour les éléments DOM
     - Déclaration appropriée des variables avec `querySelector`
     - Vérifications d'existence avant utilisation des éléments

### 🧹 Nettoyage des données fictives

- **Statistiques Livreur** :
     - Remplacement des valeurs hardcodées par des calculs basés sur les annonces réelles
     - `data-target="{{ annonces|length }}"` pour livraisons et missions
     - Remise à zéro des revenus et notes en attente de données réelles
- **Statistiques Prestataire** :
     - Remplacement des valeurs hardcodées (1250€, 23 clients) par des données réelles
     - `data-target="{{ annonces|length }}"` pour missions disponibles
     - Restructuration des statistiques : missions, prestations, revenus, note
- **Code JavaScript** : Suppression du commentaire "Simulation" dans `accepterLivraison()`

### ✅ Améliorations techniques

- **Structure des entités** : Alignement parfait avec le modèle de données Symfony
     - Utilisation correcte de `ANNONCES.auteur` (COMPTE)
     - Utilisation correcte de `ANNONCES.lieu_depart_connu` (LIEUXCONNU)
     - Utilisation correcte de `ANNONCESLIVRAISONS.colis` (COLIS)
- **API Integration** : Utilisation exclusive des données provenant des APIs
     - Dashboard Livreur : `indexLivraisons` via AnnoncesApiController
     - Dashboard Prestataire : `getAvailableForPrestataires` via AnnoncesApiController
- **Template Twig** : Robustesse accrue avec gestion des valeurs nulles

## [Version 2.1.0] - 2025-01-29

### ✨ Refonte complète des dashboards

- Nouveau design moderne avec glassmorphism
- Animation des statistiques
- Interface responsive mobile-first
- Système de logging complet

### 🎨 Homepage redesign

- Gradient arrière-plan moderne
- Focus prestataire/livreur
- Cartes de service interactives
- Section statistiques animées

### 🔧 Header responsive

- Menu hamburger mobile
- Navigation backdrop-filter
- Boutons gradient avec animations
- Gestion scroll dynamique

## [Version 2.2.1] - 2025-01-29

### 🎨 Amélioration de la palette de couleurs

- **Problème résolu** : Remplacement des couleurs grises qui contrastaient mal avec le violet
- **Nouvelle palette harmonieuse** :
     - Textes principaux : `#2d3748` (gris-bleu foncé)
     - Textes secondaires : `#4a5568` (gris-bleu moyen)
     - Description hero : `rgba(255, 255, 255, 0.9)` (blanc translucide)

### ✨ Couleurs d'accentuation thématiques

- **Icônes de services** :
     - 🛠️ Prestations : `#9b30ff` (violet)
     - 🚚 Livraisons : `#4ecdc4` (turquoise)
     - 🚗 Trajets : `#f7b731` (orange)
- **Icônes d'avantages** :
     - 🌱 Écologique : `#38a169` (vert)
     - 🛡️ Sécurisé : `#3182ce` (bleu)
     - ⚡ Rapide : `#d69e2e` (jaune)
     - 💰 Économique : `#9b30ff` (violet)

### 🎯 Améliorations visuelles

- **Effets de survol** : Ombres avec teinte violet pour cohérence
- **Bouton secondaire** : Dégradé violet au survol au lieu du violet plat
- **Contraste amélioré** : Lisibilité optimale sur tous les arrière-plans
- **Harmonie chromatique** : Palette cohérente violet/turquoise/orange

## [Version 2.2.0] - 2025-01-29

### 🎨 Refonte complète de la page d'accueil

- **Transformation** : Page d'accès aux dashboards → Page de présentation professionnelle
- **Nouveau contenu** :
     - Description enrichie d'EcoDeli et de sa mission écologique
     - Présentation des 3 services : Prestations, Livraisons, Partage de trajets
     - Section "Pourquoi choisir EcoDeli ?" avec 4 avantages clés
     - Call-to-action simplifié : "Se connecter" et "Créer un compte"

### ✨ Amélioration de l'expérience utilisateur

- **Design** : Interface plus professionnelle et informative
- **Navigation** : Simplification avec boutons de connexion uniques
- **Responsive** : Adaptation mobile optimisée pour tous les écrans
- **Performance** : JavaScript allégé et focalisé sur l'essentiel

### 🧹 Nettoyage technique

- **Suppression** : Boutons spécifiques aux rôles (prestataire/livreur)
- **Simplification** : Logique JavaScript réduite aux interactions essentielles
- **CSS** : Styles modernisés avec glassmorphism et animations fluides
- **Architecture** : Séparation claire entre présentation et fonctionnalité

### 📋 Structure de la nouvelle page

1. **Hero Section** : Présentation d'EcoDeli
2. **Services Section** : 3 cartes de présentation des services
3. **Avantages Section** : 4 points forts de la plateforme
4. **CTA Section** : Boutons de connexion et inscription
