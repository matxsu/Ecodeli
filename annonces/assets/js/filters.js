// Gestion des filtres dynamiques
class FilterManager {
    constructor() {
        this.filters = new Map();
        this.init();
    }

    init() {
        // Initialisation des filtres existants
        this.loadFiltersFromUrl();
        
        // Écouteurs d'événements pour les filtres
        this.setupFilterListeners();
        
        // Gestion du tri
        this.setupSortListener();
    }

    loadFiltersFromUrl() {
        const urlParams = new URLSearchParams(window.location.search);
        
        // Filtres de prix
        const minPrice = urlParams.get('min_price');
        const maxPrice = urlParams.get('max_price');
        if (minPrice) this.filters.set('min_price', minPrice);
        if (maxPrice) this.filters.set('max_price', maxPrice);
        
        // Filtre de catégorie
        const category = urlParams.get('category');
        if (category) this.filters.set('category', category);
        
        // Filtre de localisation
        const location = urlParams.get('location');
        if (location) this.filters.set('location', location);
        
        // Tri
        const sort = urlParams.get('sort');
        if (sort) this.filters.set('sort', sort);
    }

    setupFilterListeners() {
        // Filtres de prix
        const minPriceInput = document.querySelector('input[name="min_price"]');
        const maxPriceInput = document.querySelector('input[name="max_price"]');
        
        if (minPriceInput && maxPriceInput) {
            this.setupPriceFilter(minPriceInput, maxPriceInput);
        }

        // Filtre de localisation
        const locationInput = document.querySelector('input[name="location"]');
        if (locationInput) {
            this.setupLocationFilter(locationInput);
        }

        // Filtres de catégorie
        const categoryLinks = document.querySelectorAll('.filter-group ul li a');
        categoryLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const category = link.getAttribute('href').split('=')[1];
                this.applyFilter('category', category);
            });
        });
    }

    setupPriceFilter(minInput, maxInput) {
        const applyPriceFilter = this.debounce(() => {
            const minPrice = minInput.value;
            const maxPrice = maxInput.value;
            
            if (minPrice) this.filters.set('min_price', minPrice);
            else this.filters.delete('min_price');
            
            if (maxPrice) this.filters.set('max_price', maxPrice);
            else this.filters.delete('max_price');
            
            this.applyFilters();
        }, 500);

        minInput.addEventListener('input', applyPriceFilter);
        maxInput.addEventListener('input', applyPriceFilter);
    }

    setupLocationFilter(input) {
        const applyLocationFilter = this.debounce(() => {
            const location = input.value;
            if (location) {
                this.filters.set('location', location);
            } else {
                this.filters.delete('location');
            }
            this.applyFilters();
        }, 500);

        input.addEventListener('input', applyLocationFilter);
    }

    setupSortListener() {
        const sortSelect = document.getElementById('sort');
        if (sortSelect) {
            sortSelect.addEventListener('change', () => {
                this.filters.set('sort', sortSelect.value);
                this.applyFilters();
            });
        }
    }

    applyFilter(key, value) {
        if (value) {
            this.filters.set(key, value);
        } else {
            this.filters.delete(key);
        }
        this.applyFilters();
    }

    applyFilters() {
        const url = new URL(window.location.href);
        
        // Réinitialisation des paramètres
        url.search = '';
        
        // Ajout des filtres actifs
        this.filters.forEach((value, key) => {
            url.searchParams.set(key, value);
        });
        
        // Mise à jour de l'URL et rechargement
        window.location.href = url.toString();
    }

    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// Initialisation des filtres
document.addEventListener('DOMContentLoaded', function() {
    new FilterManager();
}); 