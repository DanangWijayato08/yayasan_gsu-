# syntax=docker/dockerfile:1

FROM serversideup/php:8.3-fpm-nginx AS base

USER root

# Install ekstensi PHP wajib: PostgreSQL, Redis/Valkey, GD (WebP/JPEG/PNG), OPcache, Intl, BCMath
RUN install-php-extensions pdo_pgsql pgsql redis gd opcache intl bcmath

# Konfigurasi PHP produksi yang aman dan hemat I/O
RUN { \
      echo "expose_php = Off"; \
      echo "upload_max_filesize = 8M"; \
      echo "post_max_size = 10M"; \
      echo "memory_limit = 256M"; \
      echo "max_execution_time = 30"; \
      echo "opcache.enable = 1"; \
      echo "opcache.enable_cli = 0"; \
      echo "opcache.validate_timestamps = 0"; \
      echo "opcache.memory_consumption = 128"; \
      echo "opcache.interned_strings_buffer = 16"; \
      echo "opcache.max_accelerated_files = 10000"; \
    } > /usr/local/etc/php/conf.d/99-gsu-production.ini

WORKDIR /var/www/html

# Copy manifest composer terlebih dahulu untuk layer caching optimal
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy seluruh kode aplikasi backend
COPY . .

# Siapkan direktori writable, resources/views, & symlink storage
COPY docker-entrypoint.sh /etc/entrypoint.d/99-gsu-init.sh
RUN chmod +x /etc/entrypoint.d/99-gsu-init.sh \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache resources/views \
    && composer dump-autoload --optimize --no-dev \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data storage bootstrap/cache public resources/views \
    && chmod -R 775 storage bootstrap/cache

ENV PHP_OPCACHE_ENABLE=1 \
    NGINX_WEBROOT=/var/www/html/public \
    AUTORUN_ENABLED=false

USER www-data
