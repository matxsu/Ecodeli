<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    if (strtolower($identifiant) === 'ets') {
        $_SESSION['user_id'] = 'ETS';
        header('Location: index.php');
        exit;
    } else {
        $error = "Identifiant incorrect. Essayez 'ETS'.";
    }
}
?>
<?php require_once 'includes/header.php'; ?>
<div class="container" style="max-width:400px;margin:3rem auto;">
    <form method="post" class="card" style="padding:2rem;">
        <h2 style="text-align:center;color:var(--primary-color);margin-bottom:2rem;">Inscription</h2>
        <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom:1rem;"> <?php echo $error; ?> </div>
        <?php endif; ?>
        <div class="form-group">
            <label for="identifiant" class="form-label">Identifiant</label>
            <input type="text" id="identifiant" name="identifiant" class="form-control" placeholder="Entrez 'ETS'" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?> 