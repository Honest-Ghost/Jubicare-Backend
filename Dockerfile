# Jubicare API — production image (Render free tier test environment, works on any Docker host).
# PHP 8.3 + Apache (mod_php), OPcache, GD (JPEG/PNG/WebP re-encoding), pdo_mysql with TLS.
# Listens on $PORT (Render sets it; defaults to 8080). Migrations run on every start.

# ── 1. Composer dependencies (no dev packages, optimised autoloader) ──
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader \
    --ignore-platform-req=ext-gd --ignore-platform-req=ext-pdo_mysql
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# ── 2. Runtime ──
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev ca-certificates \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql opcache \
 && apt-get purge -y --auto-remove libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
 && apt-get install -y --no-install-recommends libjpeg62-turbo libpng16-16t64 libwebp7 libfreetype6 \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-jubicare.ini"
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/mpm.conf /etc/apache2/conf-enabled/zz-mpm.conf

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
RUN rm -rf tests .env .phpunit.result.cache storage/logs/*.log \
 && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
 && php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/jubicare-entrypoint
RUN chmod +x /usr/local/bin/jubicare-entrypoint

ENV PORT=8080
EXPOSE 8080
ENTRYPOINT ["jubicare-entrypoint"]
CMD ["apache2-foreground"]
