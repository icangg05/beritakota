<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    | Kata sandi akun admin awal (kominfo_1) yang dibuat DatabaseSeeder pada database kosong.
    */

    'admin_password' => env('ADMIN_PASSWORD'),

    /*
    | Unggahan gambar panel (sampul dan gambar di editor) dikompres ke WebP oleh App\Support\KompresGambar,
    | seperti kdi-kendarikota. Kualitas yang sama dipakai untuk versi kecil tampilan (App\Support\Gambar::kecil).
    */

    /*
    | Batas unggahan sementara Livewire (KB) dan plafon pengaturan unggahan di panel. Selaras dengan
    | upload_max_filesize = 20M di docker/php.ini.
    */

    'max_file_size' => (int) env('MAX_FILE_SIZE_KB', 102400),

    'upload' => [
        'kompres_gambar' => [
            'aktif' => (bool) env('KOMPRES_GAMBAR', true),
            'lebar_maks' => 1920,
            'kualitas' => 85, // kualitas WebP 0-100
        ],

        // Bersihkan gambar dan lampiran yang tidak dipakai berita mana pun sekali sehari, tanpa cron
        // (App\Support\MediaTakTerpakai). false = hanya lewat tombol di Pengaturan atau app:clean-media.
        'sapu_otomatis' => (bool) env('MEDIA_SAPU_OTOMATIS', true),
    ],

    /*
    | Blok "Terpopuler" (beranda, sidebar kategori, halaman cari yang kosong): berita paling banyak dibaca di antara
    | yang terbit `hari` hari terakhir. Bila kurang, sisanya dari yang terbit sampai `cadangan_hari` hari lalu;
    | berita yang lebih lama dari itu tidak pernah ikut (Post::scopePopuler).
    */

    'populer' => [
        'hari' => 30,
        'cadangan_hari' => 60,
    ],

    // Deskripsi default untuk meta description & Open Graph halaman depan.
    'description' => env('APP_DESCRIPTION', 'Berita terbaru seputar Kota Kendari: pemerintahan, smart city, event, penghargaan, foto, dan video.'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
