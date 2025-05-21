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
    header('Location: deposer.php');
    exit;
}

// Récupération et nettoyage des données
$titre = cleanInput($_POST['titre'] ?? '');
$type = cleanInput($_POST['type'] ?? '');
$categorie = cleanInput($_POST['categorie'] ?? '');
$poids = floatval($_POST['poids'] ?? 0);
$volume = floatval($_POST['volume'] ?? 0);
$description = cleanInput($_POST['description'] ?? '');
$adresse_depart = cleanInput($_POST['adresse_depart'] ?? '');
$adresse_arrivee = cleanInput($_POST['adresse_arrivee'] ?? '');
$date_depart = cleanInput($_POST['date_depart'] ?? '');
$date_arrivee = cleanInput($_POST['date_arrivee'] ?? '');

// Validation des données
$errors = [];

if (empty($titre)) {
    $errors[] = "Le titre est requis";
}

if (empty($type)) {
    $errors[] = "Le type de livraison est requis";
}

if (empty($categorie)) {
    $errors[] = "La catégorie est requise";
}

if ($poids <= 0) {
    $errors[] = "Le poids doit être supérieur à 0";
}

if ($volume <= 0) {
    $errors[] = "Le volume doit être supérieur à 0";
}

if (empty($description)) {
    $errors[] = "La description est requise";
}

if (empty($adresse_depart)) {
    $errors[] = "L'adresse de départ est requise";
}

if (empty($adresse_arrivee)) {
    $errors[] = "L'adresse d'arrivée est requise";
}

if (empty($date_depart)) {
    $errors[] = "La date de départ est requise";
}

if (empty($date_arrivee)) {
    $errors[] = "La date d'arrivée est requise";
}

if (strtotime($date_depart) < strtotime('today')) {
    $errors[] = "La date de départ ne peut pas être dans le passé";
}

if (strtotime($date_arrivee) < strtotime($date_depart)) {
    $errors[] = "La date d'arrivée doit être postérieure à la date de départ";
}

// Traitement des photos
$photos = [];
if (!empty($_FILES['photos']['name'][0])) {
    $allowed_types = ['image/jpeg', 'image/png'];
    $max_size = 5 * 1024 * 1024; // 5MB

    foreach ($_FILES['photos']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['photos']['error'][$key] === UPLOAD_ERR_OK) {
            $file_type = $_FILES['photos']['type'][$key];
            $file_size = $_FILES['photos']['size'][$key];

            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Type de fichier non autorisé pour la photo " . ($key + 1);
                continue;
            }

            if ($file_size > $max_size) {
                $errors[] = "La photo " . ($key + 1) . " dépasse la taille maximale autorisée";
                continue;
            }

            $photos[] = [
                'name' => $_FILES['photos']['name'][$key],
                'tmp_name' => $tmp_name,
                'type' => $file_type
            ];
        }
    }
}

// Si pas d'erreurs, on procède à l'enregistrement
if (empty($errors)) {
    try {
        // Simulation d'enregistrement en base de données
        $annonce_id = uniqid('ANN_');
        
        // Simulation d'upload des photos
        $uploaded_photos = [];
        foreach ($photos as $photo) {
            $extension = pathinfo($photo['name'], PATHINFO_EXTENSION);
            $new_filename = $annonce_id . '_' . uniqid() . '.' . $extension;
            $uploaded_photos[] = $new_filename;
        }

        // Simulation d'envoi d'email de confirmation
        $to = "user@example.com"; // À remplacer par l'email de l'utilisateur
        $subject = "Confirmation de votre annonce de livraison";
        $message = "Votre annonce a été publiée avec succès.\n";
        $message .= "Titre : " . $titre . "\n";
        $message .= "Référence : " . $annonce_id . "\n";
        $message .= "Vous pouvez suivre votre annonce sur votre espace personnel.";
        
        // mail($to, $subject, $message); // Décommenter pour activer l'envoi d'email

        // Redirection vers la page de succès
        header('Location: annonce.php?id=' . $annonce_id);
        exit;
    } catch (Exception $e) {
        $errors[] = "Une erreur est survenue lors de l'enregistrement de l'annonce";
    }
}
?>

<div class="process-page">
    <div class="container">
        <?php if (!empty($errors)): ?>
            <div class="error-container">
                <div class="error-header">
                    <i class="fas fa-exclamation-circle"></i>
                    <h2>Des erreurs sont survenues</h2>
                </div>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="error-actions">
                    <a href="deposer.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i>
                        Retour au formulaire
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="success-container">
                <div class="success-header">
                    <i class="fas fa-check-circle"></i>
                    <h2>Annonce publiée avec succès !</h2>
                </div>
                <p class="success-message">
                    Votre annonce a été publiée et est maintenant visible par les livreurs.
                    Vous recevrez un email de confirmation avec les détails de votre annonce.
                </p>
                <div class="success-actions">
                    <a href="annonce.php?id=<?php echo $annonce_id; ?>" class="btn btn-primary">
                        <i class="fas fa-eye"></i>
                        Voir mon annonce
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-home"></i>
                        Retour à l'accueil
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.process-page {
    padding: var(--spacing-xl) 0;
}

.error-container,
.success-container {
    max-width: 600px;
    margin: 0 auto;
    padding: var(--spacing-xl);
    background: var(--white);
    border-radius: var(--border-radius-lg);
    box-shadow: var(--shadow);
    text-align: center;
}

.error-header,
.success-header {
    margin-bottom: var(--spacing-lg);
}

.error-header i {
    font-size: 3rem;
    color: var(--error-color);
    margin-bottom: var(--spacing-md);
}

.success-header i {
    font-size: 3rem;
    color: var(--success-color);
    margin-bottom: var(--spacing-md);
}

.error-header h2,
.success-header h2 {
    color: var(--text-color);
    font-size: 1.8rem;
    margin-bottom: var(--spacing-sm);
}

.error-list {
    list-style: none;
    padding: 0;
    margin: 0 0 var(--spacing-lg);
    text-align: left;
}

.error-list li {
    padding: var(--spacing-sm);
    margin-bottom: var(--spacing-xs);
    background: var(--error-light);
    color: var(--error-color);
    border-radius: var(--border-radius-sm);
}

.success-message {
    color: var(--text-light);
    font-size: 1.1rem;
    margin-bottom: var(--spacing-lg);
    line-height: 1.6;
}

.error-actions,
.success-actions {
    display: flex;
    gap: var(--spacing-md);
    justify-content: center;
}

@media screen and (max-width: 768px) {
    .error-actions,
    .success-actions {
        flex-direction: column;
    }

    .error-actions .btn,
    .success-actions .btn {
        width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 