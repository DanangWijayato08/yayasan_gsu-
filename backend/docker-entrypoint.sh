#!/bin/sh
set -e

cd /var/www/html

# Pastikan direktori storage dan symlink public/storage tersedia
mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ ! -L public/storage ]; then
  php artisan storage:link --no-interaction || true
fi

# Cache konfigurasi, rute, dan view untuk performa produksi optimal
if [ "${APP_ENV}" = "production" ]; then
  php artisan config:cache --no-interaction
  php artisan route:cache --no-interaction
  php artisan view:cache --no-interaction
fi
