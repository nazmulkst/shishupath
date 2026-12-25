# syntax=docker/dockerfile:1

# Stage 1: build CSS and JS. This stage never ships to the server.
FROM node:26-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: the app. Nginx + PHP-FPM, runs as www-data (not root).
FROM serversideup/php:8.4-fpm-nginx-v5.2.9 AS app

USER root
# Filament needs intl; the base image has pdo_pgsql already.
# The app sets X-Frame-Options (DENY), X-Content-Type-Options and
# Referrer-Policy itself (App\Http\Middleware\SecurityHeaders). Nginx's own
# copies would send conflicting values, so drop them. HSTS and the dotfile
# blocks in the same file stay.
RUN install-php-extensions intl \
    && sed -i -E '/add_header (X-Frame-Options|X-Content-Type-Options|Referrer-Policy) /d' /etc/nginx/server-opts.d/security.conf \
    && ! grep -q -E 'X-Frame-Options|X-Content-Type-Options|Referrer-Policy' /etc/nginx/server-opts.d/security.conf \
    && grep -q 'Strict-Transport-Security' /etc/nginx/server-opts.d/security.conf
USER www-data

ENV COMPOSER_HOME=/tmp/composer

# Dependencies first, so code changes don't reinstall them.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist \
    && rm -rf /tmp/composer

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Runs package:discover and filament:upgrade (publishes Filament's own assets).
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && rm -rf /tmp/composer

# Start-up automations of the base image: migrate --force, storage:link, optimize.
# Laravel answers its own health check at /up.
# TRUSTED_PROXY=off keeps the proxy's address as REMOTE_ADDR; Laravel decides
# which proxies to trust from TRUSTED_PROXIES.
ENV AUTORUN_ENABLED=true \
    HEALTHCHECK_PATH=/up \
    PHP_OPCACHE_ENABLE=1 \
    TRUSTED_PROXY=off \
    SHOW_WELCOME_MESSAGE=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning
