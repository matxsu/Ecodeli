<?php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Récupération des annonces récentes
$annonces = getAnnonces(null, 6);
$categories = getCategories();
$shipping_types = getShippingTypes();
?>

<div class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1>Livraison collaborative</h1>
            <p class="hero-subtitle">Confiez vos colis à des livreurs de confiance</p>
            
            <form action="recherche.php" method="GET" class="search-form">
                <div class="search-grid">
                    <div class="form-group">
                        <label for="depart">Ville de départ</label>
                        <input type="text" id="depart" name="depart" placeholder="Ex: Paris" required>
                    </div>
                    <div class="form-group">
                        <label for="arrivee">Ville d'arrivée</label>
                        <input type="text" id="arrivee" name="arrivee" placeholder="Ex: Lyon" required>
                    </div>
                    <div class="form-group">
                        <label for="date">Date souhaitée</label>
                        <input type="date" id="date" name="date" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary search-btn">
                        <i class="fas fa-search"></i>
                        Rechercher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="features-section">
    <div class="container">
        <div class="features-grid">
            <div class="feature-card">
                <i class="fas fa-box"></i>
                <h3>Envoyez vos colis</h3>
                <p>Confiez vos envois à des livreurs de confiance</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-truck"></i>
                <h3>Devenez livreur</h3>
                <p>Gagnez de l'argent en livrant des colis</p>
            </div>
            <div class="feature-card">
                <i class="fas fa-shield-alt"></i>
                <h3>Livraison sécurisée</h3>
                <p>Suivi en temps réel et assurance incluse</p>
            </div>
        </div>
    </div>
</div>

<div class="recent-deliveries">
    <div class="container">
        <h2>Livraisons récentes</h2>
        <div class="deliveries-grid">
            <?php foreach ($annonces as $annonce): ?>
            <div class="delivery-card">
                <div class="delivery-image">
                    <img src="<?php echo $annonce['image']; ?>" alt="<?php echo $annonce['titre']; ?>">
                    <span class="delivery-type">
                        <i class="fas <?php echo $shipping_types[$annonce['type']]['icon']; ?>"></i>
                        <?php echo $shipping_types[$annonce['type']]['name']; ?>
                    </span>
                </div>
                <div class="delivery-content">
                    <h3><?php echo $annonce['titre']; ?></h3>
                    <div class="delivery-route">
                        <span class="route-point">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo $annonce['ville_depart']; ?>
                        </span>
                        <i class="fas fa-arrow-right"></i>
                        <span class="route-point">
                            <i class="fas fa-flag-checkered"></i>
                            <?php echo $annonce['ville_arrivee']; ?>
                        </span>
                    </div>
                    <div class="delivery-meta">
                        <span class="delivery-date">
                            <i class="fas fa-calendar"></i>
                            <?php echo formatDate($annonce['date_depart']); ?>
                        </span>
                        <span class="delivery-price">
                            <?php echo formatPrice($annonce['prix']); ?>
                        </span>
                    </div>
                    <a href="annonce.php?id=<?php echo $annonce['id']; ?>" class="btn btn-secondary w-100">
                        Voir les détails
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center">
            <a href="recherche.php" class="btn btn-primary">
                Voir toutes les livraisons
            </a>
        </div>
    </div>
</div>

<div class="how-it-works">
    <div class="container">
        <h2>Comment ça marche ?</h2>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-number">1</div>
                <h3>Créez votre annonce</h3>
                <p>Décrivez votre colis et définissez votre trajet</p>
            </div>
            <div class="step-card">
                <div class="step-number">2</div>
                <h3>Choisissez un livreur</h3>
                <p>Sélectionnez parmi les propositions reçues</p>
            </div>
            <div class="step-card">
                <div class="step-number">3</div>
                <h3>Suivez la livraison</h3>
                <p>Recevez des mises à jour en temps réel</p>
            </div>
        </div>
    </div>
</div>

<style>
.hero-section {
    background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://picsum.photos/1920/600') center/cover;
    color: var(--white);
    padding: var(--spacing-xl) 0;
    margin-bottom: var(--spacing-xl);
}

.hero-content {
    text-align: center;
    max-width: 800px;
    margin: 0 auto;
}

.hero-content h1 {
    font-size: 3rem;
    margin-bottom: var(--spacing-md);
}

.hero-subtitle {
    font-size: 1.2rem;
    margin-bottom: var(--spacing-lg);
    opacity: 0.9;
}

.search-form {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
}

.search-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr) auto;
    gap: var(--spacing-md);
    align-items: end;
}

.search-btn {
    height: 42px;
}

.features-section {
    padding: var(--spacing-xl) 0;
    background: var(--background-color);
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--spacing-lg);
}

.feature-card {
    text-align: center;
    padding: var(--spacing-lg);
    background: var(--white);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
    transition: transform 0.3s;
}

.feature-card:hover {
    transform: translateY(-5px);
}

.feature-card i {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: var(--spacing-md);
}

.feature-card h3 {
    color: var(--text-color);
    margin-bottom: var(--spacing-sm);
}

.feature-card p {
    color: var(--text-light);
}

.recent-deliveries {
    padding: var(--spacing-xl) 0;
}

.recent-deliveries h2 {
    text-align: center;
    margin-bottom: var(--spacing-lg);
    color: var(--text-color);
}

.deliveries-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--spacing-lg);
    margin-bottom: var(--spacing-lg);
}

.delivery-card {
    background: var(--white);
    border-radius: var(--border-radius-md);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: transform 0.3s;
}

.delivery-card:hover {
    transform: translateY(-5px);
}

.delivery-image {
    position: relative;
    height: 200px;
}

.delivery-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.delivery-type {
    position: absolute;
    top: var(--spacing-sm);
    right: var(--spacing-sm);
    background: var(--primary-color);
    color: var(--white);
    padding: 0.5rem 1rem;
    border-radius: var(--border-radius-sm);
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.delivery-content {
    padding: var(--spacing-lg);
}

.delivery-content h3 {
    color: var(--text-color);
    margin-bottom: var(--spacing-sm);
    font-size: 1.2rem;
}

.delivery-route {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--spacing-md);
    color: var(--text-light);
}

.route-point {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.delivery-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--spacing-md);
    color: var(--text-light);
}

.delivery-price {
    font-weight: 700;
    color: var(--primary-color);
}

.how-it-works {
    padding: var(--spacing-xl) 0;
    background: var(--background-color);
}

.how-it-works h2 {
    text-align: center;
    margin-bottom: var(--spacing-lg);
    color: var(--text-color);
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--spacing-lg);
}

.step-card {
    text-align: center;
    padding: var(--spacing-lg);
    background: var(--white);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
    position: relative;
}

.step-number {
    width: 40px;
    height: 40px;
    background: var(--primary-color);
    color: var(--white);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    margin: 0 auto var(--spacing-md);
}

.step-card h3 {
    color: var(--text-color);
    margin-bottom: var(--spacing-sm);
}

.step-card p {
    color: var(--text-light);
}

.text-center {
    text-align: center;
}

@media screen and (max-width: 768px) {
    .search-grid {
        grid-template-columns: 1fr;
    }

    .features-grid,
    .deliveries-grid,
    .steps-grid {
        grid-template-columns: 1fr;
    }

    .hero-content h1 {
        font-size: 2rem;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 
<?php require_once 'includes/footer.php'; ?> 