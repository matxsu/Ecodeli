<?php
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/shipping_types.php';

// Fonctions utilitaires

// Formatage du prix
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' €';
}

// Formatage de la date
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Rayon de la Terre en km

    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);

    $dlat = $lat2 - $lat1;
    $dlon = $lon2 - $lon1;

    $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earth_radius * $c;

    return round($distance);
}

function estimateDeliveryTime($distance, $vehicle_type) {
    $average_speed = [
        'bike' => 15,    // km/h
        'scooter' => 30, // km/h
        'car' => 50,     // km/h
        'van' => 45      // km/h
    ];

    $speed = $average_speed[$vehicle_type] ?? 30;
    $hours = $distance / $speed;
    
    return ceil($hours * 60); // Retourne en minutes
}

function calculatePrice($distance, $weight, $delivery_type) {
    $base_price = 5; // Prix de base
    $price_per_km = 0.5; // Prix par kilomètre
    $price_per_kg = 0.2; // Prix par kilogramme
    
    // Multiplicateur selon le type de livraison
    $type_multiplier = [
        'standard' => 1,
        'express' => 1.5,
        'fragile' => 1.3,
        'refrigerated' => 1.4
    ];

    $multiplier = $type_multiplier[$delivery_type] ?? 1;
    
    return round($base_price + ($distance * $price_per_km) + ($weight * $price_per_kg) * $multiplier, 2);
}

// Récupération des annonces
function getAnnonces($pdo = null, $limit = 12, $offset = 0, $category = null, $search = null) {
    // Simulation d'annonces de livraison
    $annonces = [
        [
            'id' => 1,
            'titre' => 'Livraison Paris - Lyon',
            'description' => 'Petit colis de documents à livrer',
            'prix' => 45,
            'ville_depart' => 'Paris',
            'ville_arrivee' => 'Lyon',
            'date_depart' => '2024-03-25 10:00:00',
            'date_arrivee' => '2024-03-25 14:00:00',
            'type' => 'standard',
            'categorie' => 'documents',
            'poids' => 1.5,
            'volume' => 0.01,
            'statut' => 'pending',
            'image' => 'https://picsum.photos/400/300?random=1'
        ],
        [
            'id' => 2,
            'titre' => 'Colis Marseille - Nice',
            'description' => 'Livraison de vêtements',
            'prix' => 30,
            'ville_depart' => 'Marseille',
            'ville_arrivee' => 'Nice',
            'date_depart' => '2024-03-26 09:00:00',
            'date_arrivee' => '2024-03-26 11:00:00',
            'type' => 'express',
            'categorie' => 'clothing',
            'poids' => 5,
            'volume' => 0.05,
            'statut' => 'pending',
            'image' => 'https://picsum.photos/400/300?random=2'
        ],
        [
            'id' => 3,
            'titre' => 'Livraison urgente Bordeaux - Toulouse',
            'description' => 'Transport de produits frais',
            'prix' => 55,
            'ville_depart' => 'Bordeaux',
            'ville_arrivee' => 'Toulouse',
            'date_depart' => '2024-03-24 08:00:00',
            'date_arrivee' => '2024-03-24 10:00:00',
            'type' => 'refrigerated',
            'categorie' => 'food',
            'poids' => 8,
            'volume' => 0.08,
            'statut' => 'pending',
            'image' => 'https://picsum.photos/400/300?random=3'
        ],
        [
            'id' => 4,
            'titre' => 'Petit colis Lille - Bruxelles',
            'description' => 'Livraison d\'électronique',
            'prix' => 40,
            'ville_depart' => 'Lille',
            'ville_arrivee' => 'Bruxelles',
            'date_depart' => '2024-03-27 14:00:00',
            'date_arrivee' => '2024-03-27 16:00:00',
            'type' => 'fragile',
            'categorie' => 'electronics',
            'poids' => 3,
            'volume' => 0.03,
            'statut' => 'pending',
            'image' => 'https://picsum.photos/400/300?random=4'
        ]
    ];

    // Filtrage par catégorie
    if ($category) {
        $annonces = array_filter($annonces, function($annonce) use ($category) {
            return $annonce['categorie'] === $category;
        });
    }

    // Filtrage par recherche
    if ($search) {
        $search = strtolower($search);
        $annonces = array_filter($annonces, function($annonce) use ($search) {
            return strpos(strtolower($annonce['titre']), $search) !== false ||
                   strpos(strtolower($annonce['description']), $search) !== false ||
                   strpos(strtolower($annonce['ville_depart']), $search) !== false ||
                   strpos(strtolower($annonce['ville_arrivee']), $search) !== false;
        });
    }

    // Pagination
    return array_slice($annonces, $offset, $limit);
}

// Comptage total des annonces
function countAnnonces($pdo = null, $category = null, $search = null) {
    // Simulation du nombre total d'annonces
    return 1234;
}

// Récupération des catégories
function getCategories($pdo = null) {
    global $package_categories;
    return $package_categories;
}

function getShippingTypes($pdo = null) {
    global $shipping_types;
    return $shipping_types;
}

function getDeliveryStatus($pdo = null) {
    global $delivery_status;
    return $delivery_status;
}

function getVehicleTypes($pdo = null) {
    global $vehicle_types;
    return $vehicle_types;
}

// Upload d'image
function uploadImage($file, $destination) {
    if (!validateImage($file)) {
        return false;
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $target = $destination . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target)) {
        return $filename;
    }
    
    return false;
}
function generatePagination($currentPage, $totalPages) {
    $html = '<div class="pagination">';
    
    // Bouton précédent
    if ($currentPage > 1) {
        $html .= '<a href="?page=' . ($currentPage - 1) . '" class="page-link"><i class="fas fa-chevron-left"></i></a>';
    }
    
    // Pages
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i == $currentPage) {
            $html .= '<span class="page-link active">' . $i . '</span>';
        } else {
            $html .= '<a href="?page=' . $i . '" class="page-link">' . $i . '</a>';
        }
    }
    
    // Bouton suivant
    if ($currentPage < $totalPages) {
        $html .= '<a href="?page=' . ($currentPage + 1) . '" class="page-link"><i class="fas fa-chevron-right"></i></a>';
    }
    
    $html .= '</div>';
    return $html;
}