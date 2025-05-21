<?php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Récupération de l'ID de l'annonce
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Simulation de récupération d'une annonce
$annonce = [
    'id' => $id,
    'titre' => 'Livraison Paris - Lyon',
    'description' => 'Petit colis de documents à livrer. Dimensions : 30x20x5 cm. Colis fragile, nécessite une manipulation soignée.',
    'prix' => 45,
    'ville_depart' => 'Paris',
    'ville_arrivee' => 'Lyon',
    'adresse_depart' => '15 rue de la Paix, 75001 Paris',
    'adresse_arrivee' => '25 avenue Jean Jaurès, 69007 Lyon',
    'date_depart' => '2024-03-25 10:00:00',
    'date_arrivee' => '2024-03-25 14:00:00',
    'type' => 'standard',
    'categorie' => 'documents',
    'poids' => 1.5,
    'volume' => 0.01,
    'statut' => 'pending',
    'image' => 'https://picsum.photos/800/400?random=' . $id,
    'expediteur' => [
        'nom' => 'Jean Dupont',
        'telephone' => '06 12 34 56 78',
        'email' => 'jean.dupont@email.com',
        'note' => 4.8
    ],
    'livreur' => null
];

// Récupération des types de livraison et catégories
$shipping_types = getShippingTypes();
$package_categories = getCategories();
$delivery_status = getDeliveryStatus();
?>

<div class="container">
    <div class="annonce-detail fade-in">
        <div class="annonce-header">
            <div class="annonce-title-section">
                <h1><?php echo $annonce['titre']; ?></h1>
                <div class="annonce-meta">
                    <span class="badge" style="background-color: <?php echo $delivery_status[$annonce['statut']]['color']; ?>">
                        <i class="fas <?php echo $delivery_status[$annonce['statut']]['icon']; ?>"></i>
                        <?php echo $delivery_status[$annonce['statut']]['name']; ?>
                    </span>
                    <span class="badge">
                        <i class="fas <?php echo $package_categories[$annonce['categorie']]['icon']; ?>"></i>
                        <?php echo $package_categories[$annonce['categorie']]['name']; ?>
                    </span>
                </div>
            </div>
            <div class="annonce-price">
                <?php echo formatPrice($annonce['prix']); ?>
            </div>
        </div>

        <div class="annonce-content">
            <div class="annonce-main">
                <div class="annonce-image">
                    <img src="<?php echo $annonce['image']; ?>" alt="<?php echo $annonce['titre']; ?>">
                </div>

                <div class="annonce-description">
                    <h2>Description</h2>
                    <p><?php echo $annonce['description']; ?></p>
                </div>

                <div class="annonce-details">
                    <h2>Détails de la livraison</h2>
                    <div class="details-grid">
                        <div class="detail-item">
                            <i class="fas fa-weight-hanging"></i>
                            <span>Poids : <?php echo $annonce['poids']; ?> kg</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-box"></i>
                            <span>Volume : <?php echo $annonce['volume']; ?> m³</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-truck"></i>
                            <span>Type : <?php echo $shipping_types[$annonce['type']]['name']; ?></span>
                        </div>
                    </div>
                </div>

                <div class="annonce-route">
                    <h2>Itinéraire</h2>
                    <div class="route-details">
                        <div class="route-point departure">
                            <div class="point-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="point-info">
                                <h3>Départ</h3>
                                <p><?php echo $annonce['adresse_depart']; ?></p>
                                <span class="date"><?php echo formatDateTime($annonce['date_depart']); ?></span>
                            </div>
                        </div>
                        <div class="route-line"></div>
                        <div class="route-point arrival">
                            <div class="point-icon">
                                <i class="fas fa-flag-checkered"></i>
                            </div>
                            <div class="point-info">
                                <h3>Arrivée</h3>
                                <p><?php echo $annonce['adresse_arrivee']; ?></p>
                                <span class="date"><?php echo formatDateTime($annonce['date_arrivee']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="annonce-sidebar">
                <div class="sidebar-card">
                    <h3>Expéditeur</h3>
                    <div class="user-info">
                        <div class="user-name">
                            <i class="fas fa-user"></i>
                            <?php echo $annonce['expediteur']['nom']; ?>
                        </div>
                        <div class="user-rating">
                            <i class="fas fa-star"></i>
                            <?php echo $annonce['expediteur']['note']; ?>/5
                        </div>
                        <div class="user-contact">
                            <a href="tel:<?php echo $annonce['expediteur']['telephone']; ?>" class="btn btn-secondary">
                                <i class="fas fa-phone"></i> Appeler
                            </a>
                            <a href="mailto:<?php echo $annonce['expediteur']['email']; ?>" class="btn btn-secondary">
                                <i class="fas fa-envelope"></i> Email
                            </a>
                        </div>
                    </div>
                </div>

                <?php if (!$annonce['livreur']): ?>
                <div class="sidebar-card">
                    <h3>Devenir livreur</h3>
                    <p>Vous souhaitez livrer ce colis ?</p>
                    <a href="devenir-livreur.php?annonce=<?php echo $annonce['id']; ?>" class="btn btn-primary w-100">
                        <i class="fas fa-truck"></i> Proposer mes services
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.annonce-detail {
    margin: var(--spacing-lg) 0;
}

.annonce-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-lg);
}

.annonce-title-section h1 {
    font-size: 2rem;
    color: var(--text-color);
    margin-bottom: var(--spacing-sm);
}

.annonce-meta {
    display: flex;
    gap: var(--spacing-sm);
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
    padding: 0.5rem 1rem;
    border-radius: var(--border-radius-sm);
    color: var(--white);
    font-size: 0.9rem;
}

.annonce-price {
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary-color);
}

.annonce-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--spacing-lg);
}

.annonce-main {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
}

.annonce-image {
    border-radius: var(--border-radius-md);
    overflow: hidden;
}

.annonce-image img {
    width: 100%;
    height: auto;
    object-fit: cover;
}

.annonce-description,
.annonce-details,
.annonce-route {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
}

.annonce-description h2,
.annonce-details h2,
.annonce-route h2 {
    color: var(--primary-color);
    margin-bottom: var(--spacing-md);
    font-size: 1.5rem;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--spacing-md);
}

.detail-item {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    color: var(--text-light);
}

.detail-item i {
    color: var(--accent-color);
    font-size: 1.2rem;
}

.route-details {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.route-point {
    display: flex;
    gap: var(--spacing-md);
}

.point-icon {
    width: 40px;
    height: 40px;
    background: var(--primary-color);
    color: var(--white);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.point-info h3 {
    color: var(--text-color);
    margin-bottom: var(--spacing-xs);
}

.point-info p {
    color: var(--text-light);
    margin-bottom: var(--spacing-xs);
}

.point-info .date {
    font-size: 0.9rem;
    color: var(--accent-color);
}

.route-line {
    width: 2px;
    background: var(--border-color);
    margin-left: 19px;
    flex: 1;
}

.sidebar-card {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
    margin-bottom: var(--spacing-lg);
}

.sidebar-card h3 {
    color: var(--primary-color);
    margin-bottom: var(--spacing-md);
}

.user-info {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.user-name,
.user-rating {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    color: var(--text-color);
}

.user-rating i {
    color: var(--warning-color);
}

.user-contact {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
    margin-top: var(--spacing-md);
}

@media screen and (max-width: 768px) {
    .annonce-content {
        grid-template-columns: 1fr;
    }

    .details-grid {
        grid-template-columns: 1fr;
    }

    .annonce-header {
        flex-direction: column;
        gap: var(--spacing-md);
    }

    .annonce-price {
        font-size: 1.5rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 