<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SEO situs publik
    |--------------------------------------------------------------------------
    | Dipakai layout publik (resources/views/components/layouts/app.blade.php), data terstruktur
    | (App\Support\Seo), serta sitemap dan RSS (App\Http\Controllers\SeoController).
    */

    // Kalimat pendamping nama situs di <title> beranda: "{APP_NAME} - {tagline}". Kosongkan untuk nama situs saja.
    'tagline' => env('SEO_TAGLINE', 'Informasi Resmi Pemerintah Kota Kendari'),

    // Kode verifikasi kepemilikan situs: isi atribut "content" dari tag meta yang diberikan Google Search Console
    // dan Bing Webmaster Tools. Kosong: tag tidak dicetak.
    'verifikasi' => [
        'google' => env('GOOGLE_SITE_VERIFICATION'),
        'bing' => env('BING_SITE_VERIFICATION'),
    ],

    // Akun media sosial resmi: tautan di bilah atas dan kaki situs (components/sosial), "sameAs" penerbit di data
    // terstruktur, dan article:publisher (Facebook).
    'sosial' => [
        'facebook' => 'https://www.facebook.com/kendarikota.2025/',
        'instagram' => 'https://www.instagram.com/kendarikotagoid/',
        'youtube' => 'https://www.youtube.com/@kendarikotagoid9481/featured',
    ],

    // Jumlah berita per berkas sitemap (/sitemap-berita-{n}.xml; batas protokol 50.000) dan jumlah berita di RSS.
    'sitemap_per_berkas' => 1000,
    'feed_jumlah' => 30,

];
