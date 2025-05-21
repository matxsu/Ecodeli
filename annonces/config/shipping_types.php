<?php
// Types de services de livraison
$shipping_types = [
    'standard' => [
        'id' => 'standard',
        'name' => 'Livraison Standard',
        'description' => 'Livraison classique avec suivi',
        'icon' => 'fa-box',
        'max_weight' => 30, // kg
        'max_volume' => 0.5, // m³
    ],
    'express' => [
        'id' => 'express',
        'name' => 'Livraison Express',
        'description' => 'Livraison rapide sous 24h',
        'icon' => 'fa-truck-fast',
        'max_weight' => 20,
        'max_volume' => 0.3,
    ],
    'fragile' => [
        'id' => 'fragile',
        'name' => 'Colis Fragile',
        'description' => 'Livraison spéciale pour objets fragiles',
        'icon' => 'fa-box-open',
        'max_weight' => 15,
        'max_volume' => 0.2,
    ],
    'refrigerated' => [
        'id' => 'refrigerated',
        'name' => 'Livraison Réfrigérée',
        'description' => 'Transport de produits frais',
        'icon' => 'fa-temperature-low',
        'max_weight' => 10,
        'max_volume' => 0.1,
    ]
];

// Catégories de colis
$package_categories = [
    'documents' => [
        'id' => 'documents',
        'name' => 'Documents',
        'icon' => 'fa-file-alt',
        'max_weight' => 2,
    ],
    'electronics' => [
        'id' => 'electronics',
        'name' => 'Électronique',
        'icon' => 'fa-laptop',
        'max_weight' => 15,
    ],
    'clothing' => [
        'id' => 'clothing',
        'name' => 'Vêtements',
        'icon' => 'fa-tshirt',
        'max_weight' => 10,
    ],
    'furniture' => [
        'id' => 'furniture',
        'name' => 'Meubles',
        'icon' => 'fa-couch',
        'max_weight' => 30,
    ],
    'food' => [
        'id' => 'food',
        'name' => 'Alimentation',
        'icon' => 'fa-utensils',
        'max_weight' => 20,
    ],
    'other' => [
        'id' => 'other',
        'name' => 'Autre',
        'icon' => 'fa-box',
        'max_weight' => 30,
    ]
];

// Statuts de livraison
$delivery_status = [
    'pending' => [
        'id' => 'pending',
        'name' => 'En attente',
        'color' => '#F1C40F',
        'icon' => 'fa-clock'
    ],
    'accepted' => [
        'id' => 'accepted',
        'name' => 'Acceptée',
        'color' => '#3498DB',
        'icon' => 'fa-check-circle'
    ],
    'in_progress' => [
        'id' => 'in_progress',
        'name' => 'En cours',
        'color' => '#2ECC71',
        'icon' => 'fa-truck'
    ],
    'delivered' => [
        'id' => 'delivered',
        'name' => 'Livrée',
        'color' => '#27AE60',
        'icon' => 'fa-check-double'
    ],
    'cancelled' => [
        'id' => 'cancelled',
        'name' => 'Annulée',
        'color' => '#E74C3C',
        'icon' => 'fa-times-circle'
    ]
];

// Types de véhicules pour les livreurs
$vehicle_types = [
    'bike' => [
        'id' => 'bike',
        'name' => 'Vélo',
        'icon' => 'fa-bicycle',
        'max_weight' => 10,
        'max_distance' => 10 // km
    ],
    'scooter' => [
        'id' => 'scooter',
        'name' => 'Scooter',
        'icon' => 'fa-motorcycle',
        'max_weight' => 20,
        'max_distance' => 30
    ],
    'car' => [
        'id' => 'car',
        'name' => 'Voiture',
        'icon' => 'fa-car',
        'max_weight' => 100,
        'max_distance' => 100
    ],
    'van' => [
        'id' => 'van',
        'name' => 'Fourgon',
        'icon' => 'fa-truck',
        'max_weight' => 500,
        'max_distance' => 200
    ]
]; 