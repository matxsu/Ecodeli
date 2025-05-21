<?php
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Vérification de l'authentification
if (!isAuthenticated()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Récupération des catégories et types de livraison
$categories = getCategories();
$shipping_types = getShippingTypes();
?>

<div class="depot-page">
    <div class="container">
        <div class="page-header">
            <h1>Publier une livraison</h1>
            <p class="subtitle">Décrivez votre colis et définissez votre trajet</p>
        </div>

        <form action="process-depot.php" method="POST" class="depot-form" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="main-content">
                    <div class="form-section">
                        <h2>Informations principales</h2>
                        <div class="form-group">
                            <label for="titre">Titre de l'annonce</label>
                            <input type="text" id="titre" name="titre" required 
                                   placeholder="Ex: Livraison de documents Paris - Lyon">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="type">Type de livraison</label>
                                <select id="type" name="type" required>
                                    <option value="">Sélectionnez un type</option>
                                    <?php foreach ($shipping_types as $type_id => $type_info): ?>
                                    <option value="<?php echo $type_id; ?>">
                                        <?php echo $type_info['name']; ?> 
                                        (Max: <?php echo $type_info['max_weight']; ?> kg)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="categorie">Catégorie de colis</label>
                                <select id="categorie" name="categorie" required>
                                    <option value="">Sélectionnez une catégorie</option>
                                    <?php foreach ($categories as $cat_id => $cat_info): ?>
                                    <option value="<?php echo $cat_id; ?>">
                                        <?php echo $cat_info['name']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="poids">Poids (kg)</label>
                                <input type="number" id="poids" name="poids" step="0.1" min="0.1" required>
                            </div>
                            <div class="form-group">
                                <label for="volume">Volume (m³)</label>
                                <input type="number" id="volume" name="volume" step="0.01" min="0.01" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Description</h2>
                        <div class="form-group">
                            <label for="description">Description détaillée</label>
                            <textarea id="description" name="description" rows="4" required
                                      placeholder="Décrivez votre colis, ses dimensions, son contenu..."></textarea>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Trajet</h2>
                        <div class="form-group">
                            <label for="adresse_depart">Adresse de départ</label>
                            <input type="text" id="adresse_depart" name="adresse_depart" required
                                   placeholder="Ex: 15 rue de la Paix, 75001 Paris">
                        </div>
                        <div class="form-group">
                            <label for="adresse_arrivee">Adresse d'arrivée</label>
                            <input type="text" id="adresse_arrivee" name="adresse_arrivee" required
                                   placeholder="Ex: 25 avenue Jean Jaurès, 69007 Lyon">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="date_depart">Date de départ souhaitée</label>
                                <input type="date" id="date_depart" name="date_depart" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="date_arrivee">Date d'arrivée souhaitée</label>
                                <input type="date" id="date_arrivee" name="date_arrivee" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Photos</h2>
                        <div class="form-group">
                            <div class="dropzone" id="photo-dropzone">
                                <div class="dropzone-content">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Glissez-déposez vos photos ici ou cliquez pour sélectionner</p>
                                    <span class="dropzone-info">Format JPG, PNG (max 5 photos)</span>
                                </div>
                                <input type="file" id="photos" name="photos[]" multiple accept="image/*" 
                                       class="dropzone-input">
                            </div>
                            <div class="preview-grid" id="preview-grid"></div>
                        </div>
                    </div>
                </div>

                <div class="sidebar">
                    <div class="sidebar-card">
                        <h3>Récapitulatif</h3>
                        <div class="summary-content">
                            <div class="summary-item">
                                <span class="label">Type de livraison</span>
                                <span class="value" id="summary-type">-</span>
                            </div>
                            <div class="summary-item">
                                <span class="label">Catégorie</span>
                                <span class="value" id="summary-category">-</span>
                            </div>
                            <div class="summary-item">
                                <span class="label">Poids</span>
                                <span class="value" id="summary-weight">-</span>
                            </div>
                            <div class="summary-item">
                                <span class="label">Volume</span>
                                <span class="value" id="summary-volume">-</span>
                            </div>
                            <div class="summary-item">
                                <span class="label">Distance estimée</span>
                                <span class="value" id="summary-distance">-</span>
                            </div>
                            <div class="summary-item">
                                <span class="label">Prix estimé</span>
                                <span class="value" id="summary-price">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="sidebar-card">
                        <h3>Conseils</h3>
                        <ul class="tips-list">
                            <li>
                                <i class="fas fa-check-circle"></i>
                                Prenez des photos claires de votre colis
                            </li>
                            <li>
                                <i class="fas fa-check-circle"></i>
                                Décrivez précisément le contenu
                            </li>
                            <li>
                                <i class="fas fa-check-circle"></i>
                                Indiquez les dimensions exactes
                            </li>
                            <li>
                                <i class="fas fa-check-circle"></i>
                                Précisez si le colis est fragile
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    Publier l'annonce
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Annuler
                </a>
            </div>
        </form>
    </div>
</div>

<style>
.depot-page {
    padding: var(--spacing-xl) 0;
}

.page-header {
    text-align: center;
    margin-bottom: var(--spacing-xl);
}

.page-header h1 {
    color: var(--text-color);
    font-size: 2.5rem;
    margin-bottom: var(--spacing-sm);
}

.subtitle {
    color: var(--text-light);
    font-size: 1.1rem;
}

.form-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--spacing-lg);
}

.form-section {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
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

.dropzone {
    border: 2px dashed var(--border-color);
    border-radius: var(--border-radius-md);
    padding: var(--spacing-lg);
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.dropzone:hover {
    border-color: var(--accent-color);
}

.dropzone-content {
    color: var(--text-light);
}

.dropzone-content i {
    font-size: 2rem;
    margin-bottom: var(--spacing-sm);
    color: var(--accent-color);
}

.dropzone-info {
    display: block;
    font-size: 0.9rem;
    margin-top: var(--spacing-sm);
}

.dropzone-input {
    display: none;
}

.preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: var(--spacing-sm);
    margin-top: var(--spacing-md);
}

.preview-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: var(--border-radius-sm);
    overflow: hidden;
}

.preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-item .remove-btn {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(0,0,0,0.5);
    color: var(--white);
    border: none;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-card {
    background: var(--white);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius-md);
    box-shadow: var(--shadow);
    margin-bottom: var(--spacing-lg);
}

.sidebar-card h3 {
    color: var(--primary-color);
    margin-bottom: var(--spacing-md);
    font-size: 1.2rem;
}

.summary-content {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.summary-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--spacing-sm) 0;
    border-bottom: 1px solid var(--border-color);
}

.summary-item:last-child {
    border-bottom: none;
}

.summary-item .label {
    color: var(--text-light);
}

.summary-item .value {
    font-weight: 500;
    color: var(--text-color);
}

.tips-list {
    list-style: none;
    padding: 0;
}

.tips-list li {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    margin-bottom: var(--spacing-sm);
    color: var(--text-light);
}

.tips-list i {
    color: var(--success-color);
}

.form-actions {
    display: flex;
    gap: var(--spacing-md);
    margin-top: var(--spacing-lg);
}

@media screen and (max-width: 768px) {
    .form-grid {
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion du dropzone
    const dropzone = document.getElementById('photo-dropzone');
    const input = document.querySelector('.dropzone-input');
    const previewGrid = document.getElementById('preview-grid');

    dropzone.addEventListener('click', () => input.click());

    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        input.files = e.dataTransfer.files;
        handleFiles(e.dataTransfer.files);
    });

    input.addEventListener('change', () => {
        handleFiles(input.files);
    });

    function handleFiles(files) {
        previewGrid.innerHTML = '';
        Array.from(files).slice(0, 5).forEach(file => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const preview = document.createElement('div');
                    preview.className = 'preview-item';
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="remove-btn">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    previewGrid.appendChild(preview);
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Mise à jour du récapitulatif
    const form = document.querySelector('.depot-form');
    const summaryType = document.getElementById('summary-type');
    const summaryCategory = document.getElementById('summary-category');
    const summaryWeight = document.getElementById('summary-weight');
    const summaryVolume = document.getElementById('summary-volume');
    const summaryDistance = document.getElementById('summary-distance');
    const summaryPrice = document.getElementById('summary-price');

    form.addEventListener('input', updateSummary);

    function updateSummary() {
        const type = document.getElementById('type');
        const category = document.getElementById('categorie');
        const weight = document.getElementById('poids');
        const volume = document.getElementById('volume');

        summaryType.textContent = type.value ? type.options[type.selectedIndex].text : '-';
        summaryCategory.textContent = category.value ? category.options[category.selectedIndex].text : '-';
        summaryWeight.textContent = weight.value ? weight.value + ' kg' : '-';
        summaryVolume.textContent = volume.value ? volume.value + ' m³' : '-';

        // Simulation de calcul de distance et prix
        if (weight.value && volume.value) {
            const distance = Math.floor(Math.random() * 500) + 50; // Simulation
            const price = (distance * 0.5 + parseFloat(weight.value) * 2).toFixed(2);
            summaryDistance.textContent = distance + ' km';
            summaryPrice.textContent = price + ' €';
        } else {
            summaryDistance.textContent = '-';
            summaryPrice.textContent = '-';
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 