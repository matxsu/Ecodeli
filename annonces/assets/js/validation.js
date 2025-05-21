// Validation des formulaires
class FormValidator {
    constructor(form) {
        this.form = form;
        this.errors = [];
        this.init();
    }

    init() {
        this.form.addEventListener('submit', (e) => {
            if (!this.validate()) {
                e.preventDefault();
                this.showErrors();
            }
        });

        // Validation en temps réel
        this.form.querySelectorAll('input, textarea, select').forEach(field => {
            field.addEventListener('blur', () => {
                this.validateField(field);
            });
        });
    }

    validate() {
        this.errors = [];
        const fields = this.form.querySelectorAll('input, textarea, select');
        
        fields.forEach(field => {
            this.validateField(field);
        });

        return this.errors.length === 0;
    }

    validateField(field) {
        const value = field.value.trim();
        const type = field.type;
        const name = field.name;

        // Suppression des messages d'erreur existants
        this.removeError(field);

        // Validation selon le type de champ
        switch(type) {
            case 'text':
            case 'textarea':
                if (field.required && !value) {
                    this.addError(field, 'Ce champ est obligatoire');
                } else if (value && field.minLength && value.length < field.minLength) {
                    this.addError(field, `Minimum ${field.minLength} caractères requis`);
                } else if (value && field.maxLength && value.length > field.maxLength) {
                    this.addError(field, `Maximum ${field.maxLength} caractères autorisés`);
                }
                break;

            case 'email':
                if (field.required && !value) {
                    this.addError(field, 'Ce champ est obligatoire');
                } else if (value && !this.isValidEmail(value)) {
                    this.addError(field, 'Adresse email invalide');
                }
                break;

            case 'number':
                if (field.required && !value) {
                    this.addError(field, 'Ce champ est obligatoire');
                } else if (value) {
                    const num = parseFloat(value);
                    if (field.min && num < parseFloat(field.min)) {
                        this.addError(field, `La valeur minimale est ${field.min}`);
                    }
                    if (field.max && num > parseFloat(field.max)) {
                        this.addError(field, `La valeur maximale est ${field.max}`);
                    }
                }
                break;

            case 'file':
                if (field.required && !field.files.length) {
                    this.addError(field, 'Veuillez sélectionner un fichier');
                } else if (field.files.length) {
                    const file = field.files[0];
                    if (field.accept && !this.isValidFileType(file, field.accept)) {
                        this.addError(field, 'Type de fichier non autorisé');
                    }
                    if (field.maxSize && file.size > field.maxSize) {
                        this.addError(field, `Le fichier ne doit pas dépasser ${this.formatFileSize(field.maxSize)}`);
                    }
                }
                break;
        }
    }

    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    isValidFileType(file, accept) {
        const types = accept.split(',').map(type => type.trim());
        return types.some(type => {
            if (type.startsWith('.')) {
                return file.name.toLowerCase().endsWith(type.toLowerCase());
            }
            return file.type.startsWith(type);
        });
    }

    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    addError(field, message) {
        this.errors.push({ field, message });
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.textContent = message;
        field.classList.add('error');
        field.parentNode.appendChild(errorDiv);
    }

    removeError(field) {
        const errorDiv = field.parentNode.querySelector('.error-message');
        if (errorDiv) {
            errorDiv.remove();
        }
        field.classList.remove('error');
    }

    showErrors() {
        // Suppression des messages d'erreur existants
        this.form.querySelectorAll('.error-message').forEach(error => error.remove());
        this.form.querySelectorAll('.error').forEach(field => field.classList.remove('error'));

        // Affichage des nouveaux messages d'erreur
        this.errors.forEach(({ field, message }) => {
            this.addError(field, message);
        });

        // Scroll vers la première erreur
        if (this.errors.length > 0) {
            this.errors[0].field.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
}

// Initialisation des validateurs pour tous les formulaires
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('form').forEach(form => {
        new FormValidator(form);
    });
}); 