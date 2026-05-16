# syntax=docker/dockerfile:1

# Single-stage image for the Laravel API service.
#
# Uses PHP 8.2 CLI on Alpine and serves the application via the artisan
# dev server. This is intentionally simple so the image runs anywhere
# (Render, Railway, Fly.io, plain `docker run`) without a reverse-proxy
# sidecar. For higher-traffic deployments swap the CMD for php-fpm +
# nginx; the same image layout works.
FROM php:8.2-cli-alpine

# System dependencies + PHP extensions used by Laravel + Sanctum.
# - mariadb-dev provides the MySQL client headers needed by pdo_mysql.
# - icu-dev backs the intl extension.
# - oniguruma-dev backs mbstring.
# - libzip-dev backs the zip extension (Composer needs it).
RUN apk add --no-cache \
        bash \
        git \
        unzip \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        mariadb-dev \
  && docker-php-ext-install pdo_mysql mbstring zip intl bcmath \
  && rm -rf /var/cache/apk/*

# Composer (multi-stage copy from the official image keeps the build
# reproducible and avoids a separate install step).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy composer manifests first so dependency installation is cached
# independently of source-code changes. composer.lock may not exist on a
# freshly-scaffolded project; the glob handles both cases.
COPY composer.json composer.lock* ./

# Install dependencies without dev packages and without running scripts
# (the autoloader is rebuilt after the source copy below).
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction

# Copy the application source.
COPY . .

# Create Laravel's writable directories before Composer runs package
# discovery, then fix runtime permissions.
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
  && composer dump-autoload --optimize --no-dev \
  && chmod -R 775 storage bootstrap/cache \
  && chown -R www-data:www-data storage bootstrap/cache

# Entrypoint runs migrations / cache warm-up before starting the server.
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# `PORT` is honored at runtime so the same image works on platforms that
# inject a dynamic port (Render, Fly.io, Railway).
ENV PORT=8000
EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
