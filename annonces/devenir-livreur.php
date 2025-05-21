<?php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Vérification de l'authentification
if (!isAuthenticated()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Récupération de l'ID de l'annonce
$annonce_id = isset($_GET['annonce']) ? (int)$_GET['annonce'] : 0;

// Simulation de récupération de l'annonce
$annonce = [
    'id' => $annonce_id,
    'titre' => 'Livraison Paris - Lyon',
    'ville_depart' => 'Paris',
    'ville_arrivee' => 'Lyon',
    'date_depart' => '2024-03-25 10:00:00',
    'date_arrivee' => '2024-03-25 14:00:00',
    'prix' => 45,
    'type' => 'standard',
    'poids' => 1.5,
    'volume' => 0.01
];

// Récupération des types de véhicules
$vehicle_types = getVehicleTypes();
?>

<div class="container">
    <div class="become-deliverer fade-in">
        <div class="page-header">
            <h1>Devenir livreur</h1>
            <p class="subtitle">Proposez vos services pour cette livraison</p>
        </div>

        <div class="content-grid">
            <div class="main-content">
                <div class="delivery-summary">
                    <h2>Résumé de la livraison</h2>
                    <div class="summary-card">
                        <div class="route-info">
                            <div class="route-point">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo $annonce['ville_depart']; ?></span>
                            </div>
                            <div class="route-arrow">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                            <div class="route-point">
                                <i class="fas fa-flag-checkered"></i>
                                <span><?php echo $annonce['ville_arrivee']; ?></span>
                            </div>
                        </div>
                        <div class="delivery-details">
                            <div class="detail-item">
                                <i class="fas fa-calendar"></i>
                                <span>Date : <?php echo formatDate($annonce['date_depart']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-weight-hanging"></i>
                                <span>Poids : <?php echo $annonce['poids']; ?> kg</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-box"></i>
                                <span>Volume : <?php echo $annonce['volume']; ?> m³</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-euro-sign"></i>
                                <span>Rémunération : <?php echo formatPrice($annonce['prix']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <form class="deliverer-form" action="process-deliverer.php" method="POST">
                    <input type="hidden" name="annonce_id" value="<?php echo $annonce_id; ?>">
                    
                    <div class="form-section">
                        <h2>Votre véhicule</h2>
                        <div class="form-group">
                            <label for="vehicle_type">Type de véhicule</label>
                            <select name="vehicle_type" id="vehicle_type" required>
                                <option value="">Sélectionnez votre véhicule</option>
                                <?php foreach ($vehicle_types as $type => $info): ?>
                                <option value="<?php echo $type; ?>">
                                    <?php echo $info['name']; ?> 
                                    (Max: <?php echo $info['max_weight']; ?> kg)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Disponibilités</h2>
                        <div class="form-group">
                            <label for="available_date">Date de disponibilité</label>
                            <input type="date" name="available_date" id="available_date" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="available_time_start">Heure de début</label>
                                <input type="time" name="available_time_start" id="available_time_start" required>
                            </div>
                            <div class="form-group">
                                <label for="available_time_end">Heure de fin</label>
                                <input type="time" name="available_time_end" id="available_time_end" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Message pour l'expéditeur</h2>
                        <div class="form-group">
                            <label for="message">Présentez-vous et expliquez pourquoi vous êtes le meilleur choix</label>
                            <textarea name="message" id="message" rows="4" required 
                                      placeholder="Bonjour, je suis disponible pour effectuer cette livraison..."></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i>
                            Proposer mes services
                        </button>
                        <a href="annonce.php?id=<?php echo $annonce_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Retour à l'annonce
                        </a>
                    </div>
                </form>
            </div>

            <div class="sidebar">
                <div class="info-card">
                    <h3>Conseils pour être accepté</h3>
                    <ul class="tips-list">
                        <li>
                            <i class="fas fa-check-circle"></i>
                            Vérifiez que votre véhicule est adapté au colis
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            Assurez-vous d'être disponible sur toute la durée
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            Rédigez un message personnalisé et professionnel
                        </li>
                        <li>
                            <i class="fas fa-check-circle"></i>
                            Précisez votre expérience si vous en avez
                        </li>
                    </ul>
                </div>

                <div class="info-card">
                    <h3>Conditions de livraison</h3>
                    <ul class="terms-list">
                        <li>
                            <i class="fas fa-shield-alt"></i>
                            Assurance obligatoire
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            Respect des délais
                        </li>
                        <li>
                            <i class="fas fa-handshake"></i>
                            Signature du récépissé
                        </li>
                        <li>
                            <i class="fas fa-camera"></i>
                            Photos de preuve
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.become-deliverer {
    margin: var(--spacing-lg) 0;
}

.page-header {
    text-align: center;
    margin-bottom: var(--spacing-xl);
}

.page-header h1 {
    color: var(--primary-color);
    font-size: 2.5rem;
    margin-bottom: var(--spacing-sm);
}

.subtitle {
    color: var(--text-light);
    font-size: 1.1rem;
}

.content-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--spacing-lg);
}

.delivery-summary {
    margin-bottom: var(--spacing-lg);
}

.summary-card {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
}

.route-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--spacing-md);
    padding-bottom: var(--spacing-md);
    border-bottom: 1px solid var(--border-color);
}

.route-point {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    font-size: 1.1rem;
    color: var(--text-color);
}

.route-point i {
    color: var(--primary-color);
}

.route-arrow {
    color: var(--text-light);
}

.delivery-details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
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
}

.deliverer-form {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
}

.form-section {
    margin-bottom: var(--spacing-lg);
}

.form-section h2 {
    color: var(--primary-color);
    font-size: 1.3rem;
    margin-bottom: var(--spacing-md);
}

.form-group {
    margin-bottom: var(--spacing-md);
}

.form-group label {
    display: block;
    margin-bottom: var(--spacing-xs);
    color: var(--text-color);
    font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: var(--spacing-sm);
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius-sm);
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--accent-color);
    outline: none;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--spacing-md);
}

.form-actions {
    display: flex;
    gap: var(--spacing-md);
    margin-top: var(--spacing-lg);
}

.info-card {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
    margin-bottom: var(--spacing-lg);
}

.info-card h3 {
    color: var(--primary-color);
    margin-bottom: var(--spacing-md);
    font-size: 1.2rem;
}

.tips-list,
.terms-list {
    list-style: none;
    padding: 0;
}

.tips-list li,
.terms-list li {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    margin-bottom: var(--spacing-sm);
    color: var(--text-light);
}

.tips-list i {
    color: var(--success-color);
}

.terms-list i {
    color: var(--accent-color);
}

@media screen and (max-width: 768px) {
    .content-grid {
        grid-template-columns: 1fr;
    }

    .delivery-details {
        grid-template-columns: 1fr;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .form-actions {
        flex-direction: column;
    }

    .form-actions .btn {
        width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 