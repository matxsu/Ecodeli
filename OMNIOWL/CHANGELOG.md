# CHANGELOG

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

## [Version 2.1.0] - 2024-12-15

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
