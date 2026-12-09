#!/bin/sh
set -e
cd /var/www/html

# Dev (docker-compose.yml) me-mount storage/ dari laptop: www-data diberi uid/gid pengguna laptop supaya berkas
# buatan aplikasi tetap bisa diubah dari luar kontainer. /etc/passwd dan /etc/group disunting langsung karena
# usermod ikut mengubah pemilik seluruh isi /var/www (rumah www-data). Produksi tidak mengisi WWW_UID.
if [ -n "${WWW_UID:-}" ]; then
    sed -ri "s/^www-data:x:[0-9]+:[0-9]+:/www-data:x:${WWW_UID}:${WWW_GID:-$WWW_UID}:/" /etc/passwd
    sed -ri "s/^www-data:x:[0-9]+:/www-data:x:${WWW_GID:-$WWW_UID}:/" /etc/group
fi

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

# Di Docker folder publik selalu public/ di dalam proyek, apa pun APP_ENV-nya. `artisan storage:link` tidak
# dipakai di sini karena di luar APP_ENV=local tautannya ditaruh di ../storage (tata letak shared hosting,
# lihat config/filesystems.php), sehingga /storage/... menjawab 404.
[ -L public/storage ] || ln -s /var/www/html/storage/app/public public/storage

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
