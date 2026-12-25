# =============================================================================
# SummitGear API: Laravel 12 served by FrankenPHP (PHP 8.3)
# =============================================================================
# Exact version (FrankenPHP 1.14.3, PHP 8.3.38) on the small Alpine variant:
# fewer OS packages means fewer things that can carry a vulnerability.
FROM dunglas/frankenphp:1.14.3-php8.3.38-alpine

# Non-secret defaults only. Secrets (APP_KEY, DB_PASSWORD, ...) are injected
# at runtime through docker-compose / GitHub Secrets, never baked in here.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stdout \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

# PHP extensions required by Laravel + MySQL.
# apcu keeps the Prometheus counters between requests (shared memory).
RUN install-php-extensions \
    apcu \
    pdo_mysql \
    bcmath \
    intl \
    opcache \
    pcntl \
    zip

# Composer binary from the official image (pinned version).
COPY --from=composer:2.10.3 /usr/bin/composer /usr/bin/composer

# Unprivileged user that runs the app (no shell, no home directory).
RUN addgroup -S appuser && adduser -S -G appuser -H -s /sbin/nologin appuser

WORKDIR /app

# 1) Dependencies first: this layer is reused as long as
#    composer.json / composer.lock do not change.
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-progress

# 2) Application source code, owned by root so the app cannot rewrite itself.
COPY . .

# Only the folders Laravel writes to belong to appuser.
COPY --chown=appuser:appuser storage ./storage
COPY --chown=appuser:appuser bootstrap/cache ./bootstrap/cache

# 3) Optimized autoloader, runtime folders, and no Composer left in the image.
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
       storage/framework/views storage/logs /data/caddy /config/caddy \
    && chown -R appuser:appuser storage bootstrap/cache /data/caddy /config/caddy \
    && chmod +x docker/entrypoint.sh \
    && rm /usr/bin/composer

# Install security fixes released after the base image was built.
RUN apk upgrade --no-cache

USER appuser

# 8000: API (reached through the frontend proxy). 9000: /metrics for Prometheus.
# Neither is published by Compose.
EXPOSE 8000 9000

ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/app/docker/Caddyfile"]
