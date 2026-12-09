FROM dunglas/frankenphp:1.3.6-php8.3-alpine

# Apply Alpine security patches and install required PHP extensions
RUN apk update && apk upgrade --no-cache \
    && install-php-extensions \
    pdo_mysql \
    opcache

# Pin Composer to an explicit patch version
COPY --from=composer:2.8.4 /usr/bin/composer /usr/bin/composer

# Create dedicated non-root user and prepare writable runtime directories
RUN addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S appuser -G appgroup \
    && mkdir -p /app /data/caddy /config/caddy /tmp/composer \
    && chown -R appuser:appgroup /app /data /config /tmp/composer

WORKDIR /app

# Copy entrypoint with proper ownership and executable permissions
COPY --chown=appuser:appgroup docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod 755 /usr/local/bin/docker-entrypoint.sh

# Switch to non-root user before installing dependencies and copying code
USER appuser

ENV COMPOSER_HOME=/tmp/composer \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

# Layer caching: copy dependency manifests first
COPY --chown=appuser:appgroup composer.json composer.lock ./

# Install production dependencies without dev packages
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

# Copy application source with non-root ownership
COPY --chown=appuser:appgroup . .

# Ensure Laravel writable directories exist and generate optimized autoloader
RUN mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize

EXPOSE 8000

ENTRYPOINT ["docker-entrypoint.sh"]
