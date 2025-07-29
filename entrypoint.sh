#!/bin/bash
set -e

cd /var/www

# Skip APP_KEY generation if already set
if [ -z "$APP_KEY" ]; then
    echo "Generating Laravel APP_KEY..."
    php artisan key:generate
fi

# Generate Passport keys if not present
if [ ! -f storage/oauth-private.key ]; then
    echo "Generating Passport keys..."
    php artisan passport:keys
fi

# Ensure public symlink exists (optional, your case-specific logic)
[ -L /var/www/public/public ] || ln -s /var/www/public /var/www/public/public

# Set proper ownership and permissions
echo "Fixing permissions..."
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# php artisan config:cache
# php artisan view:cache

# Run migrations (no seeds)
echo "Running database migrations..."
php artisan migrate --force


# Start PHP-FPM and Nginx
php-fpm -D
exec nginx -g "daemon off;"

