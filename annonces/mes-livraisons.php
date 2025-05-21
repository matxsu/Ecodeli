<?php
session_start();
require_once 'includes/header.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<div class="container" style="max-width:600px;margin:3rem auto;">
    <div class="card" style="padding:2rem;text-align:center;">
        <h2 style="color:var(--primary-color);margin-bottom:1.5rem;">Mes livraisons</h2>
        <p style="color:var(--secondary-color);font-size:1.1rem;">Aucune livraison pour le moment.</p>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?> 