#!/bin/sh
set -e

cd /var/www

# Crea .env a partir del ejemplo si no existe.
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Genera APP_KEY si está vacía.
if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --force
fi

# Descubre paquetes (composer install usó --no-scripts). El cache del host puede
# referenciar paquetes dev que la imagen no instala (por ejemplo, Laravel Boost).
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
php artisan package:discover --ansi || true

# Asegura permisos de escritura para Laravel.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Ejecuta el comando recibido (por defecto, supervisord).
exec "$@"
