# Backend: PHP-FPM + Nginx (Laravel)
FROM php:8.4-fpm-alpine

# Mirror configurable (si uno falla, cambias el ARG sin tocar el resto)
ARG APK_MIRROR=mirrors.ocf.berkeley.edu/alpine
RUN sed -i "s#dl-cdn.alpinelinux.org/alpine#${APK_MIRROR}#g" /etc/apk/repositories

# Capa 1: paquetes de runtime
RUN apk add --no-cache nginx supervisor libzip-dev

# Capa 2a: herramientas de compilación (solo descarga, queda en caché)
RUN apk add --no-cache $PHPIZE_DEPS

# Capa 2b: compilar extensiones PHP (pdo_mysql y zip son necesarias)
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql zip

# Limpiar herramientas de compilación (no se necesitan en runtime; se conserva libzip)
RUN apk del $PHPIZE_DEPS

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Copia primero solo composer.* para cachear las dependencias
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader --no-scripts

# Ahora sí el resto del código
COPY backend/ /var/www/
RUN composer dump-autoload --optimize --no-dev --no-scripts \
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