# eM-Kost — Laravel 11 / PHP 8.2
# Build + jalankan. JANGAN hardcode secret; injeksi env; JANGAN overwrite .env; APP_DEBUG=false; produksi.
FROM php:8.2-fpm

# Ekstensi PHP + tools
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
        default-mysql-client nodejs npm \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring zip bcmath intl gd \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependensi PHP (production)
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Kode aplikasi
COPY . .

# Dependensi frontend + build Bootstrap/Vite
RUN npm ci && npm run build && rm -rf node_modules

# Storage + cache writable
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# (opsional) JANGAN menjalankan test migration terhadap DB produksi.
# CMD di bawah: tidak menjalankan migrate otomatis tanpa review; jalankan `php artisan migrate --force` manual/CD.
EXPOSE 9000
CMD ["php-fpm"]

# Catatan runtime (tidak dijalankan di build):
#  - `php artisan storage:link` (hanya storage/app/public publik; KTP/bukti privat TIDAK disalurkan)
#  - cron scheduler tiap menit: `* * * * * php artisan schedule:run`
#  - `php artisan migrate --force` (backup DB dulu; JANGAN menimpa data)
#  - env via `docker run -e` / `.env` (JANGAN overwrite .env; APP_DEBUG=false; APP_ENV=production)
