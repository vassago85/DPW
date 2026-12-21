# syntax=docker/dockerfile:1.7
#
# DPW app image.
#
# Build context is /web at the repo root. This single image is used for:
#   - app       (nginx + php-fpm, serves Laravel + Filament + Livewire viewer)
#   - queue     (Laravel Horizon, Valkey queue driver)
#   - scheduler (php artisan schedule:work)
#
# The service dispatch happens in docker/entrypoint.sh based on the compose
# `command:`. `queue` and `scheduler` reuse `image: dpw-app:latest` — never
# give them their own build block. See server-standard.mdc section 2.
#
# Phase W1 scaffolded Laravel 13.17, Filament 5.12, Livewire 4.4, Horizon
# 5.52, Pennant 1.28, Sanctum 4.5, Pest 4.7, Larastan 3.16 and Pint 1.27 on
# PHP 8.5 (latest stable at install time, Oct 2026 build). If PHP 8.6 is
# stable and every dependency supports it, bump FROM php:8.5-... to the
# matching 8.6 tag and record it in docs/DECISIONS-LOG.md.

# ─── Stage 1: PHP vendor install ──────────────────────────────────────────
# The composer image is Alpine-based and does not ship ext-pcntl/ext-posix.
# Horizon requires both, and the lock file was resolved with those extensions
# marked as present (they ARE present in the runtime base below). Tell
# composer to trust that resolution with --ignore-platform-reqs.
FROM composer:2 AS composer-build
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
      --no-dev \
      --no-interaction \
      --no-progress \
      --no-scripts \
      --prefer-dist \
      --optimize-autoloader \
      --ignore-platform-reqs

# ─── Stage 2: Vite asset build ────────────────────────────────────────────
FROM node:24-bookworm-slim AS node-build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY vite.config.js ./
# Laravel 13 ships Tailwind v4 via the @tailwindcss/vite plugin, so there
# is no tailwind.config.js or postcss.config.js to copy.
RUN npm run build

# ─── Stage 3: runtime base ────────────────────────────────────────────────
FROM php:8.5-fpm-bookworm AS base

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    PHP_OPCACHE_ENABLE=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 \
    PHP_MEMORY_LIMIT=512M

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
      nginx supervisor curl ca-certificates gosu \
      libpq-dev libzip-dev libicu-dev libonig-dev \
      libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
      libxml2-dev libgmp-dev libmagickwand-dev \
      unzip git tini; \
    docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype; \
    docker-php-ext-install -j"$(nproc)" \
      pdo pdo_pgsql pgsql bcmath intl zip gd exif pcntl gmp sockets; \
    pecl install redis imagick; \
    docker-php-ext-enable redis imagick; \
    # Keep the runtime .so files the extensions link against. Purging the
    # -dev packages with --auto-remove also removed libpq5, libpng16-16,
    # libzip4 and libMagickWand, so the first production boot died with
    # "could not find driver".
    apt-mark auto '.*' > /dev/null; \
    apt-mark manual nginx supervisor curl ca-certificates gosu unzip git tini; \
    find "$(php -r 'echo ini_get("extension_dir");')" -name '*.so' -print0 \
      | xargs -0 -r ldd \
      | awk '/=>/ { print $(NF-1) }' \
      | grep -E '^/(lib|usr/lib)' \
      | sort -u \
      | xargs -r dpkg-query -S 2>/dev/null \
      | cut -d: -f1 \
      | sort -u \
      | xargs -r apt-get install -y --no-install-recommends; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false \
      libpq-dev libzip-dev libicu-dev libonig-dev \
      libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
      libxml2-dev libgmp-dev libmagickwand-dev; \
    php -r 'foreach (["pdo_pgsql","pgsql","gd","zip","intl","bcmath","exif","pcntl","gmp","sockets","redis","imagick"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "missing PHP extension: {$ext}\n"); exit(1); } }'; \
    rm -rf /var/lib/apt/lists/* /tmp/* /var/cache/apt/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# PHP, nginx and supervisor configuration
COPY docker/php/php.ini             /usr/local/etc/php/conf.d/zz-dpw.ini
COPY docker/php/php-fpm.conf        /usr/local/etc/php-fpm.d/zz-dpw.conf
COPY docker/nginx/nginx.conf        /etc/nginx/nginx.conf
COPY docker/nginx/dpw.conf          /etc/nginx/conf.d/default.conf
COPY docker/supervisor/app.conf        /etc/supervisor/conf.d/app.conf
COPY docker/supervisor/queue.conf      /etc/supervisor/conf.d/queue.conf
COPY docker/supervisor/scheduler.conf  /etc/supervisor/conf.d/scheduler.conf

WORKDIR /var/www/html

# Create www-data user with a fixed uid matching /mnt/data/dpw/storage owner
RUN usermod -u 33 www-data || true \
 && groupmod -g 33 www-data || true

EXPOSE 80

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["/usr/bin/tini", "--", "/usr/local/bin/entrypoint"]

# ─── Stage 4: dev target (used by docker-compose.yml) ─────────────────────
FROM base AS dev
RUN pecl install xdebug \
 && docker-php-ext-enable xdebug \
 && echo 'xdebug.mode=develop,debug' >> /usr/local/etc/php/conf.d/zz-xdebug.ini \
 && echo 'xdebug.client_host=host.docker.internal' >> /usr/local/etc/php/conf.d/zz-xdebug.ini
# dev leaves /var/www/html empty; compose bind-mounts the project root here.
CMD ["app"]

# ─── Stage 5: production (default) ────────────────────────────────────────
FROM base AS prod

# Copy the Laravel source first, then overlay vendor and compiled assets so
# a code change does not invalidate the vendor layer.
COPY --chown=www-data:www-data . /var/www/html
COPY --from=composer-build --chown=www-data:www-data /app/vendor /var/www/html/vendor
COPY --from=node-build --chown=www-data:www-data /app/public/build /var/www/html/public/build

RUN mkdir -p \
      /var/www/html/storage/app \
      /var/www/html/storage/framework/{cache,sessions,testing,views} \
      /var/www/html/storage/logs \
      /var/www/html/bootstrap/cache \
 && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
 && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

CMD ["app"]
