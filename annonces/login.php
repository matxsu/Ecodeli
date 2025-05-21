<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    if (strtolower($identifiant) === 'test') {
        $_SESSION['user_id'] = 'test';
        header('Location: index.php');
        exit;
    } else {
        $error = "Identifiant incorrect. Essayez 'test'.";
    }
}
?>
<?php require_once 'includes/header.php'; ?>
<div class="container" style="max-width:400px;margin:3rem auto;">
    <form method="post" class="card" style="padding:2rem;">
        <h2 style="text-align:center;color:#ff6f00;margin-bottom:2rem;">Connexion</h2>
        <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom:1rem;"> <?php echo $error; ?> </div>
        <?php endif; ?>
        <div class="form-group">
            <label for="identifiant" class="form-label">Identifiant</label>
            <input type="text" id="identifiant" name="identifiant" class="form-control" placeholder="Entrez 'test'" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100">Se connecter</button>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?>    