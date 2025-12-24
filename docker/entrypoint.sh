#!/bin/sh

# Fix permissions untuk storage dan bootstrap/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Jalankan PHP-FPM
exec php-fpm
