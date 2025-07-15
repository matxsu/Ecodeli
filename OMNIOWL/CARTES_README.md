# 🗺️ Implémentation des Cartes OMNIOWL

## 📋 Vue d'ensemble

Cette implémentation ajoute des cartes interactives OpenStreetMap aux pages de détails d'annonces pour améliorer l'expérience utilisateur et la visualisation des lieux.

## 🎯 Fonctionnalités

### Types de cartes par annonce :

1. **Prestations** 🔧

      - Carte centrée sur la ville de la prestation
      - Marqueur sur l'adresse exacte d'intervention
      - Contours de la ville/arrondissement (quand disponibles)

2. **Livraisons** 🚚

      - Carte avec point de départ et point d'arrivée
      - Ligne de trajet indicative entre les deux points
      - Zoom automatique pour voir les deux points

3. **Trajets** 🚗
      - Carte avec départ et destination
      - Ligne de trajet indicative
      - Information sur le nombre de places disponibles

## 🏗️ Architecture

### Backend (Symfony)

#### `MapService` (`src/Service/MapService.php`)

- **Géocodage** : Conversion adresses → coordonnées GPS via API Nominatim
- **Contours** : Récupération des contours de ville via API Overpass
- **Génération** : Création des données de carte pour chaque type d'annonce
- **Fallback** : Position par défaut (Paris) si géocodage échoue

#### Contrôleurs modifiés :

- `DashboardController` : Ajout du MapService pour toutes les vues d'annonces
- `AnnoncesController` : Nouveau contrôleur pour les pages publiques
- `TestMapController` : Tests et démonstrations

### Frontend

#### `templates/components/map.html.twig`

- Composant réutilisable pour afficher les cartes
- Icônes personnalisées par type de point
- Contrôles plein écran
- JavaScript Leaflet pour les interactions

#### Intégrations :

- `templates/annonces/show.html.twig` : Pages publiques d'annonces
- `templates/dashboard/annonce_show.html.twig` : Dashboard particulier
- `templates/dashboard/prestataire_annonce_details.html.twig` : Vue prestataire
- `templates/dashboard/livreur_annonce_*_details.html.twig` : Vues livreur

## 🚀 Installation

### 1. Dépendances déjà ajoutées

Les CDN Leaflet sont automatiquement inclus dans `base.html.twig` :

- Leaflet.js v1.9.4
- Plugin Fullscreen
- CSS et JS via CDN

### 2. Services Symfony

Le `MapService` est automatiquement injecté par l'autowiring Symfony.

### 3. APIs externes utilisées

- **Nominatim** : Géocodage gratuit d'OpenStreetMap
- **Overpass API** : Données géographiques avancées (contours)

## 🧪 Tests

### Page de démonstration

Accédez à `/test-map` pour :

- Tester le géocodage
- Voir des exemples de chaque type de carte
- Debugger les erreurs éventuelles

### Tests API individuels

- `/test-map/geocode-test` : Test de géocodage
- `/test-map/prestation` : Test carte prestation
- `/test-map/livraison` : Test carte livraison
- `/test-map/trajet` : Test carte trajet

## 📱 Responsive

Les cartes sont entièrement responsives :

- Hauteur adaptative (400px desktop, 300px mobile)
- Contrôles tactiles sur mobile
- Interface optimisée pour tous les écrans

## 🔧 Configuration

### Customisation des cartes

#### Modifier les icônes dans `components/map.html.twig` :

```javascript
const icons = {
    prestation: L.divIcon({...}),
    start: L.divIcon({...}),
    end: L.divIcon({...})
};
```

#### Ajuster les niveaux de zoom dans `MapService.php` :

```php
private function getZoomLevelFromDistance(float $distanceKm): int
{
    if ($distanceKm < 1) return 15;
    // ... personnaliser selon vos besoins
}
```

## 🌐 APIs externes

### Limitations de taux

- **Nominatim** : 1 requête/seconde max (respectée automatiquement)
- **Overpass** : Timeout de 30s pour les contours complexes

### Fallbacks

En cas d'échec des APIs :

1. Position par défaut : Paris (48.8566, 2.3522)
2. Carte simple sans contours spéciaux
3. Messages d'erreur dans les logs (pas visibles pour l'utilisateur)

## 🐛 Debugging

### Logs de développement

```bash
# Voir les erreurs de géocodage
tail -f var/log/dev.log | grep "🗺️"
```

### Console browser

Les cartes loggent leurs actions dans la console :

```javascript
// Carte initialisée avec succès: prestation
console.log("🗺️ Page de test des cartes OMNIOWL chargée");
```

## 🔮 Améliorations futures

### Possibles extensions :

1. **Cache** : Mise en cache des résultats de géocodage
2. **Routing** : Vrais itinéraires via API de routage
3. **Traffic** : Intégration données de trafic en temps réel
4. **Offline** : Cartes hors ligne pour mobile
5. **3D** : Vue 3D pour certaines prestations

### Optimisations performance :

1. **Lazy loading** : Charger les cartes seulement quand visibles
2. **WebP** : Tuiles optimisées pour mobile
3. **CDN** : Hébergement local des assets Leaflet

## 📞 Support

En cas de problème :

1. Vérifier `/test-map` pour identifier la source
2. Consulter les logs Symfony
3. Tester les APIs externes manuellement
4. S'assurer que les adresses en base sont valides

## 🎉 Résultat

Les utilisateurs voient maintenant :

- **Particuliers** : Cartes sur leurs propres annonces et celles qu'ils consultent
- **Prestataires** : Localisation précise des interventions avec contours de ville
- **Livreurs** : Trajets visuels avec points A et B pour livraisons et covoiturage

L'expérience utilisateur est considérablement améliorée avec une visualisation claire et interactive des lieux d'intervention ! 🚀
