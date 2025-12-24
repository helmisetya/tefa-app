# Gunakan PHP 8.3 FPM Alpine
FROM php:8.3-fpm-alpine

# Set working directory
WORKDIR /var/www/html

# Install dependensi OS & PHP extensions
RUN apk add --no-cache bash git libpng-dev libzip-dev unzip nodejs npm oniguruma-dev \
    && docker-php-ext-install pdo pdo_mysql zip gd bcmath

# Install composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy project Laravel
COPY . .

# Install dependencies PHP & Node
RUN composer install --no-dev --optimize-autoloader \
    && npm ci \
    && npm run build

# Set permission untuk storage & bootstrap/cache
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Copy entrypoint script
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Expose port untuk PHP-FPM
EXPOSE 9000

# Gunakan entrypoint untuk fix permissions saat container start
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
