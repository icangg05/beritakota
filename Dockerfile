# syntax=docker/dockerfile:1

# ---------- Base: PHP 8.5.12 + Apache dengan ekstensi yang dibutuhkan ----------
# OPcache sudah tertanam di inti PHP 8.5, jadi tidak dipasang lagi lewat install-php-extensions.
FROM php:8.5.12-apache AS base

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl zip gd bcmath exif \
    && apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite headers

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# ---------- Vendor: dependency composer ----------
FROM base AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

# ---------- Assets: build Vite/Tailwind ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js .gitignore ./
COPY resources ./resources
# admin.js mengimpor Livewire (ESM) dari vendor/. admin.css kini CSS polos, jadi
# salinan view pagination Livewire di bawah tidak lagi dipindai (aman dihapus).
COPY --from=vendor /var/www/html/vendor/livewire/livewire/dist ./vendor/livewire/livewire/dist
COPY --from=vendor /var/www/html/vendor/livewire/livewire/src/Features/SupportPagination/views \
     ./vendor/livewire/livewire/src/Features/SupportPagination/views
# Font Exo 2 sudah di-host sendiri di public/fonts (tidak diunduh saat build).
RUN npm run build

# ---------- App ----------
FROM base AS app
COPY --from=vendor /var/www/html/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
