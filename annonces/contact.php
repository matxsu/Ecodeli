<?php
require_once 'includes/header.php'; ?>
<div class="container" style="max-width:500px;margin:3rem auto;">
    <form class="card" style="padding:2rem;">
        <h2 style="color:var(--primary-color);margin-bottom:1.5rem;">Contact</h2>
        <div class="form-group">
            <label for="nom" class="form-label">Nom</label>
            <input type="text" id="nom" name="nom" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="message" class="form-label">Message</label>
            <textarea id="message" name="message" class="form-control" rows="4" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100">Envoyer</button>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?> 