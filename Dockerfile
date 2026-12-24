# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# base: PHP 8.3 + Apache with the extensions this app needs
# ---------------------------------------------------------------------------
FROM php:8.3-apache AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions gd intl zip opcache pdo_sqlite pdo_pgsql

# Serve public/ and enable Laravel's pretty URLs (.htaccess)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && a2enmod rewrite headers \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# dev: source is bind-mounted. Everything (Apache and `docker compose exec`)
# runs as your host UID so files in storage/ and database/ stay owned by you.
# Non-root can't bind :80, so Apache listens on :8080.
# ---------------------------------------------------------------------------
FROM base AS dev

ARG UID=1000
ARG GID=1000
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2 /var/log/apache2

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

USER www-data
EXPOSE 8080

# ---------------------------------------------------------------------------
# vendor: production dependencies only
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader --ignore-platform-reqs

# ---------------------------------------------------------------------------
# prod: self-contained image
# ---------------------------------------------------------------------------
FROM base AS prod

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite

COPY docker/opcache-prod.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && rm /usr/local/bin/composer \
    && mkdir -p /data storage/framework/{cache/data,sessions,views} storage/logs storage/fonts bootstrap/cache \
    && chown -R www-data:www-data /data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint

VOLUME ["/data"]
EXPOSE 80
ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
