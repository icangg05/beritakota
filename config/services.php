<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'recaptcha' => [
        'enabled' => env('RECAPTCHA_ENABLED', true),
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    /*
    | Situs berita lama (WordPress) untuk fitur "Ambil dari sistem lama". Alamatnya hanya bawaan: admin bisa
    | mengubahnya di /admin/pengaturan (App\Support\SumberWordpress).
    */
    'wordpress' => [
        'domain' => 'https://berita.kendarikota.go.id',

        // Alamat situs berita itu sebelum pindah ke alamat di atas. Berita lama masih menulis alamat
        // gambarnya dengan alamat ini (2019: kendarikota.go.id; 2020 sampai 2022: www.kendarikota.go.id/berita),
        // padahal berkasnya kini hanya ada di alamat di atas (App\Support\MediaWordpress).
        'alias' => ['https://www.kendarikota.go.id/berita', 'https://kendarikota.go.id'],
    ],

    /*
    | Penghitung kunjungan Histats (histats.com) di kaki halaman situs publik (components/footer). Statistiknya
    | tersimpan di Histats per ID situs, bukan di database: ID ini sama dengan yang dipakai situs WordPress lama,
    | jadi hitungannya berlanjut. Tampil di lokal maupun produksi (kunjungan di lokal ikut terhitung); isi
    | HISTATS_ID= (kosong) di .env untuk mematikannya.
    */
    'histats' => [
        'id' => env('HISTATS_ID', '4541039'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
