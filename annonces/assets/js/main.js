document.addEventListener('DOMContentLoaded', function() {
    // Gestion du menu mobile
    const menuToggle = document.querySelector('.menu-toggle');
    const filtersSidebar = document.querySelector('.filters-sidebar');
    
    if (menuToggle && filtersSidebar) {
        menuToggle.addEventListener('click', function() {
            filtersSidebar.classList.toggle('active');
        });
    }

    // Gestion du tri des annonces
    const sortSelect = document.getElementById('sort');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('sort', this.value);
            window.location.href = currentUrl.toString();
        });
    }

    // Gestion des filtres de prix
    const minPrice = document.querySelector('input[name="min_price"]');
    const maxPrice = document.querySelector('input[name="max_price"]');
    
    if (minPrice && maxPrice) {
        const applyPriceFilter = debounce(function() {
            const currentUrl = new URL(window.location.href);
            if (minPrice.value) {
                currentUrl.searchParams.set('min_price', minPrice.value);
            } else {
                currentUrl.searchParams.delete('min_price');
            }
            if (maxPrice.value) {
                currentUrl.searchParams.set('max_price', maxPrice.value);
            } else {
                currentUrl.searchParams.delete('max_price');
            }
            window.location.href = currentUrl.toString();
        }, 500);

        minPrice.addEventListener('input', applyPriceFilter);
        maxPrice.addEventListener('input', applyPriceFilter);
    }

    // Gestion de la localisation
    const locationInput = document.querySelector('input[name="location"]');
    if (locationInput) {
        locationInput.addEventListener('input', debounce(function() {
            const currentUrl = new URL(window.location.href);
            if (this.value) {
                currentUrl.searchParams.set('location', this.value);
            } else {
                currentUrl.searchParams.delete('location');
            }
            window.location.href = currentUrl.toString();
        }, 500));
    }

    // Fonction utilitaire pour debounce
    function debounce(func, wait) {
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

    // Gestion des messages flash
    const flashMessages = document.querySelectorAll('.flash-message');
    flashMessages.forEach(message => {
        setTimeout(() => {
            message.style.opacity = '0';
            setTimeout(() => message.remove(), 300);
        }, 3000);
    });

    // Gestion des images d'annonces
    const announcementImages = document.querySelectorAll('.announcement-image img');
    announcementImages.forEach(img => {
        img.addEventListener('error', function() {
            this.src = '/annonces/assets/img/placeholder.jpg';
        });
    });
}); 