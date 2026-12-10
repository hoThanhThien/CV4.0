FROM php:8.2-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    nginx \
    libpq-dev \
    dos2unix \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions (MySQL + PostgreSQL + image/text helpers)
RUN docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd

# Copy Composer binary from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy hardened PHP and non-root Nginx configurations
COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini
COPY docker/nginx/nginx-nonroot.conf /etc/nginx/nginx-nonroot.conf
COPY docker/nginx/nginx.conf /etc/nginx/conf.d/default.conf
RUN rm -f /etc/nginx/sites-enabled/default

# Copy dependency manifests first for clean build caching
COPY --chown=www-data:www-data composer.json composer.lock /var/www/
RUN composer install --no-interaction --no-dev --no-scripts --prefer-dist

# Copy application source (sensitive files excluded via .dockerignore)
COPY --chown=www-data:www-data . /var/www

# Finalize optimized autoloader without dev dependencies or baked secrets
RUN composer dump-autoload --optimize --no-dev --no-interaction

# Prepare writable Laravel & non-root Nginx runtime directories
RUN mkdir -p \
        /tmp/nginx/client_temp \
        /tmp/nginx/proxy_temp \
        /tmp/nginx/fastcgi_temp \
        /tmp/nginx/uwsgi_temp \
        /tmp/nginx/scgi_temp \
        /var/www/storage/app/public \
        /var/www/storage/app/private \
        /var/www/storage/framework/cache/data \
        /var/www/storage/framework/sessions \
        /var/www/storage/framework/views \
        /var/www/storage/logs \
        /var/www/bootstrap/cache \
    && chown -R www-data:www-data /var/www /tmp/nginx \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache \
    && chmod 750 /var/www/storage/app/private

# Setup entrypoint script with Unix line endings
COPY docker/start.sh /usr/local/bin/start.sh
RUN dos2unix /usr/local/bin/start.sh && chmod 755 /usr/local/bin/start.sh

# Drop privileges to non-root user
USER www-data

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/start.sh"]
