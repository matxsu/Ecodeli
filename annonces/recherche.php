<?php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Récupération des paramètres de recherche
$depart = isset($_GET['depart']) ? cleanInput($_GET['depart']) : '';
$arrivee = isset($_GET['arrivee']) ? cleanInput($_GET['arrivee']) : '';
$date = isset($_GET['date']) ? cleanInput($_GET['date']) : '';
$type = isset($_GET['type']) ? cleanInput($_GET['type']) : '';
$categorie = isset($_GET['categorie']) ? cleanInput($_GET['categorie']) : '';

// Paramètres de pagination
$itemsPerPage = 12;
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($currentPage - 1) * $itemsPerPage;

// Récupération des annonces filtrées
$annonces = getAnnonces(null, $itemsPerPage, $offset, $categorie, $depart . ' ' . $arrivee);
$totalAnnonces = countAnnonces(null, $categorie, $depart . ' ' . $arrivee);
$totalPages = ceil($totalAnnonces / $itemsPerPage);

// Récupération des catégories et types de livraison pour les filtres
$categories = getCategories();
$shipping_types = getShippingTypes();
?>

<div class="search-page">
    <div class="container">
        <div class="search-header">
            <h1>Rechercher une livraison</h1>
            <form action="recherche.php" method="GET" class="search-form">
                <div class="search-grid">
                    <div class="form-group">
                        <label for="depart">Ville de départ</label>
                        <input type="text" id="depart" name="depart" value="<?php echo $depart; ?>" placeholder="Ex: Paris">
                    </div>
                    <div class="form-group">
                        <label for="arrivee">Ville d'arrivée</label>
                        <input type="text" id="arrivee" name="arrivee" value="<?php echo $arrivee; ?>" placeholder="Ex: Lyon">
                    </div>
                    <div class="form-group">
                        <label for="date">Date souhaitée</label>
                        <input type="date" id="date" name="date" value="<?php echo $date; ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="type">Type de livraison</label>
                        <select id="type" name="type">
                            <option value="">Tous les types</option>
                            <?php foreach ($shipping_types as $type_id => $type_info): ?>
                            <option value="<?php echo $type_id; ?>" <?php echo $type === $type_id ? 'selected' : ''; ?>>
                                <?php echo $type_info['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="categorie">Catégorie de colis</label>
                        <select id="categorie" name="categorie">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($categories as $cat_id => $cat_info): ?>
                            <option value="<?php echo $cat_id; ?>" <?php echo $categorie === $cat_id ? 'selected' : ''; ?>>
                                <?php echo $cat_info['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary search-btn">
                        <i class="fas fa-search"></i>
                        Rechercher
                    </button>
                </div>
            </form>
        </div>

        <div class="search-results">
            <div class="results-header">
                <h2>Résultats de la recherche</h2>
                <p class="results-count"><?php echo $totalAnnonces; ?> livraisons trouvées</p>
            </div>

            <?php if (empty($annonces)): ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Aucune livraison trouvée</h3>
                <p>Essayez de modifier vos critères de recherche</p>
            </div>
            <?php else: ?>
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

            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php echo generatePagination($currentPage, $totalPages); ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.search-page {
    padding: var(--spacing-xl) 0;
}

.search-header {
    margin-bottom: var(--spacing-xl);
}

.search-header h1 {
    color: var(--text-color);
    margin-bottom: var(--spacing-lg);
    text-align: center;
}

.search-form {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
}

.search-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--spacing-md);
    align-items: end;
}

.search-btn {
    height: 42px;
}

.results-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--spacing-lg);
}

.results-header h2 {
    color: var(--text-color);
    font-size: 1.5rem;
}

.results-count {
    color: var(--text-light);
}

.no-results {
    text-align: center;
    padding: var(--spacing-xl) 0;
    color: var(--text-light);
}

.no-results i {
    font-size: 3rem;
    margin-bottom: var(--spacing-md);
    color: var(--border-color);
}

.no-results h3 {
    color: var(--text-color);
    margin-bottom: var(--spacing-sm);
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

.pagination {
    display: flex;
    justify-content: center;
    gap: var(--spacing-sm);
    margin-top: var(--spacing-lg);
}

.page-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: var(--border-radius-sm);
    background: var(--white);
    color: var(--text-color);
    text-decoration: none;
    transition: all 0.3s;
}

.page-link:hover {
    background: var(--primary-color);
    color: var(--white);
}

.page-link.active {
    background: var(--primary-color);
    color: var(--white);
}

@media screen and (max-width: 768px) {
    .search-grid {
        grid-template-columns: 1fr;
    }

    .deliveries-grid {
        grid-template-columns: 1fr;
    }

    .results-header {
        flex-direction: column;
        gap: var(--spacing-sm);
        text-align: center;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 