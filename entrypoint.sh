#!/bin/bash
set -e

# Only generate passport keys if they don't exist
if [ ! -f storage/oauth-private.key ]; then
    php artisan passport:keys
fi


# Run migrations

php artisan migrate --force

# Start server
php artisan serve --host=0.0.0.0 --port=8000
