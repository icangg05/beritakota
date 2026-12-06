#!/bin/sh
set -e
cd /var/www/html

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs bootstrap/cache

php artisan migrate --force

# Seed hanya saat database masih kosong (belum ada user)
if ! php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    exit(App\Models\User::exists() ? 0 : 1);'; then
    echo "Database kosong: menjalankan seeder..."
    php artisan db:seed --force
fi

[ -L public/storage ] || php artisan storage:link

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
