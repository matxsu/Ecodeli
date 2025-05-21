<?php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Vérification de l'authentification
if (!isAuthenticated()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Récupération des données du formulaire
$annonce_id = isset($_POST['annonce_id']) ? (int)$_POST['annonce_id'] : 0;
$vehicle_type = isset($_POST['vehicle_type']) ? $_POST['vehicle_type'] : '';
$available_date = isset($_POST['available_date']) ? $_POST['available_date'] : '';
$available_time_start = isset($_POST['available_time_start']) ? $_POST['available_time_start'] : '';
$available_time_end = isset($_POST['available_time_end']) ? $_POST['available_time_end'] : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

// Validation des données
$errors = [];

if (empty($annonce_id)) {
    $errors[] = "L'identifiant de l'annonce est manquant.";
}

if (empty($vehicle_type)) {
    $errors[] = "Veuillez sélectionner un type de véhicule.";
}

if (empty($available_date)) {
    $errors[] = "Veuillez indiquer une date de disponibilité.";
}

if (empty($available_time_start) || empty($available_time_end)) {
    $errors[] = "Veuillez indiquer vos heures de disponibilité.";
}

if (empty($message)) {
    $errors[] = "Veuillez rédiger un message pour l'expéditeur.";
}

// Si pas d'erreurs, traitement de la candidature
if (empty($errors)) {
    // Simulation de traitement réussi
    $success = true;
    
    // Envoi d'un email de confirmation (simulation)
    $to = "user@example.com";
    $subject = "Confirmation de votre candidature";
    $email_message = "Votre candidature pour la livraison a bien été enregistrée.\n\n";
    $email_message .= "Nous vous contacterons dès que l'expéditeur aura pris une décision.";
    
    // mail($to, $subject, $email_message);
}
?>

<div class="container">
    <div class="process-result fade-in">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <h2>Erreur lors de la soumission</h2>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="alert-actions">
                    <a href="devenir-livreur.php?annonce=<?php echo $annonce_id; ?>" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i>
                        Retour au formulaire
                    </a>
                </div>
            </div>
        <?php elseif ($success): ?>
            <div class="alert alert-success">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2>Candidature envoyée avec succès !</h2>
                <p>Votre candidature pour cette livraison a bien été enregistrée. L'expéditeur sera notifié et pourra vous contacter pour plus d'informations.</p>
                
                <div class="next-steps">
                    <h3>Prochaines étapes :</h3>
                    <ul>
                        <li>
                            <i class="fas fa-bell"></i>
                            Vous recevrez une notification lorsque l'expéditeur aura pris une décision
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            Un email de confirmation a été envoyé à votre adresse
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            Vous pouvez suivre l'état de votre candidature dans votre espace personnel
                        </li>
                    </ul>
                </div>

                <div class="alert-actions">
                    <a href="annonce.php?id=<?php echo $annonce_id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Retour à l'annonce
                    </a>
                    <a href="espace-personnel.php" class="btn btn-primary">
                        <i class="fas fa-user"></i>
                        Voir mon espace personnel
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.process-result {
    margin: var(--spacing-xl) 0;
}

.alert {
    background: var(--white);
    padding: var(--spacing-xl);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
    text-align: center;
}

.alert-error {
    border-left: 4px solid var(--error-color);
}

.alert-success {
    border-left: 4px solid var(--success-color);
}

.alert h2 {
    color: var(--text-color);
    margin-bottom: var(--spacing-md);
    font-size: 1.8rem;
}

.success-icon {
    font-size: 4rem;
    color: var(--success-color);
    margin-bottom: var(--spacing-md);
}

.error-list {
    list-style: none;
    padding: 0;
    margin-bottom: var(--spacing-lg);
}

.error-list li {
    color: var(--error-color);
    margin-bottom: var(--spacing-xs);
}

.next-steps {
    margin: var(--spacing-lg) 0;
    text-align: left;
}

.next-steps h3 {
    color: var(--primary-color);
    margin-bottom: var(--spacing-md);
    font-size: 1.3rem;
}

.next-steps ul {
    list-style: none;
    padding: 0;
}

.next-steps li {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    margin-bottom: var(--spacing-sm);
    color: var(--text-light);
}

.next-steps i {
    color: var(--accent-color);
}

.alert-actions {
    display: flex;
    gap: var(--spacing-md);
    justify-content: center;
    margin-top: var(--spacing-lg);
}

@media screen and (max-width: 768px) {
    .alert {
        padding: var(--spacing-lg);
    }

    .alert-actions {
        flex-direction: column;
    }

    .alert-actions .btn {
        width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>