# Multi-stage Dockerfile: Frontend Asset Build + FrankenPHP Production
FROM node:20-alpine AS node-builder
WORKDIR /app
COPY package*.json ./
RUN npm ci || npm install
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

# Final Stage: FrankenPHP PHP 8.3 (High-performance all-in-one PHP server)
FROM dunglas/frankenphp:1-php8.3-bookworm

# Install required PHP extensions
RUN install-php-extensions \
    pdo_mysql \
    gd \
    intl \
    zip \
    opcache \
    pcntl \
    bcmath

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy application files
COPY . /app

# Copy built frontend assets from node-builder
COPY --from=node-builder /app/public/build /app/public/build

# Install dependencies via composer
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Set initial permissions
RUN chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Copy entrypoint script
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
