<?php
session_start();
require_once 'includes/header.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<div class="container" style="max-width:500px;margin:3rem auto;">
    <div class="card" style="padding:2rem;">
        <h2 style="color:var(--primary-color);margin-bottom:1.5rem;">Mon profil</h2>
        <p><strong>Identifiant :</strong> <span style="color:var(--secondary-color);font-weight:600;">
            <?php echo htmlspecialchars($_SESSION['user_id']); ?>
        </span></p>
        <a href="logout.php" class="btn btn-primary mt-3">Se déconnecter</a>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?> 