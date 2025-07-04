# ./Dockerfile (dans Projet-Annuel-ESGI2)
FROM php:8.2-fpm

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip curl libzip-dev zip libonig-dev libicu-dev libxml2-dev \
    && docker-php-ext-install pdo pdo_mysql zip intl opcache mbstring xml \
    && pecl install xdebug && docker-php-ext-enable xdebug \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY ./OMNIOWL /var/www/html

# Install Symfony dependencies
RUN composer install --no-interaction --optimize-autoloader

# Set permissions for Symfony directories
RUN chown -R 33:33 /var/www/html \
    && chmod -R 777 /var/www/html \
    && mkdir -p /var/www/html/var/cache/dev /var/www/html/var/cache/dev \
    && chown -R 33:33 /var/www/html /var/www/html \
    && chmod -R 777 /var/www/html /var/www/html

# Expose port for PHP-FPM
EXPOSE 9000

CMD ["php-fpm"]