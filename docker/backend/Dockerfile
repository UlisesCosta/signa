# Backend: PHP-FPM + Nginx (Laravel)
#
# Una sola imagen que corre PHP-FPM y Nginx con Supervisor. El esquema de la
# base de datos NO se crea aquí: lo carga el contenedor `db` desde schema.sql.

FROM php:8.4-fpm-alpine

# Nginx, Supervisor y libzip (para la extensión zip)
RUN apk add --no-cache \
        nginx \
        supervisor \
        libzip-dev \
    && docker-php-ext-install pdo_mysql zip opcache

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Código de la app (vendor/ y storage/ quedan fuera vía .dockerignore)
COPY backend/ /var/www/

# Dependencias PHP sin scripts (el package:discover se corre en el entrypoint,
# cuando ya existe .env). storage/ y bootstrap/cache/ se crean y se dan permisos.
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader --no-scripts \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Nginx + Supervisor + entrypoint
COPY docker/backend/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/backend/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/backend/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
