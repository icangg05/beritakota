@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'canonical' => null,
    'type' => 'website',
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'publishedTime' => null,
    'modifiedTime' => null,
])

@php
  $siteName = config('app.name');
  $fullTitle = $title ? $title . ' - ' . $siteName : $siteName;
  $metaDescription = str($description ?: config('app.description'))->squish()->limit(160)->toString();
  $canonicalUrl = $canonical ?: url()->current();
  $imageUrl = $image ?: asset('image/kota-kendari.png');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light" data-gambar-bawaan="{{ gambar_bawaan() }}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>{{ $fullTitle }}</title>
  <meta name="description" content="{{ $metaDescription }}">
  <meta name="robots" content="{{ $robots }}">
  <link rel="canonical" href="{{ $canonicalUrl }}">

  {{-- Open Graph & Twitter: preview saat link dibagikan ke WhatsApp/Facebook/X --}}
  <meta property="og:site_name" content="{{ $siteName }}">
  <meta property="og:locale" content="id_ID">
  <meta property="og:type" content="{{ $type }}">
  <meta property="og:title" content="{{ $title ?: $siteName }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  <meta property="og:image" content="{{ $imageUrl }}">
  @if ($publishedTime)
    <meta property="article:published_time" content="{{ $publishedTime }}">
  @endif
  @if ($modifiedTime)
    <meta property="article:modified_time" content="{{ $modifiedTime }}">
  @endif
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $title ?: $siteName }}">
  <meta name="twitter:description" content="{{ $metaDescription }}">
  <meta name="twitter:image" content="{{ $imageUrl }}">

  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image/favicon-32.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('image/apple-touch-icon.png') }}">
  <meta name="theme-color" content="#f4f5f7" id="theme-color">
  <link rel="alternate" type="application/xml" title="Sitemap" href="{{ route('sitemap') }}">

  {{-- Tema dipasang sebelum halaman tampil (hindari kedipan). Bawaan selalu terang, tidak mengikuti
       pengaturan perangkat; mode gelap hanya aktif bila pengunjung memilihnya lewat tombol tema. --}}
  <script>
    (function() {
      var theme = 'light';
      try {
        theme = localStorage.getItem('currentTheme') === 'dark' ? 'dark' : 'light';
      } catch (e) {}
      document.documentElement.classList.remove('light', 'dark');
      document.documentElement.classList.add(theme);
      document.getElementById('theme-color').content = theme === 'dark' ? '#1d2027' : '#f4f5f7';
    })();
  </script>

  {{-- Bahasa Inggris/Arab aktif (kuki "googtrans" = /id/en atau /id/ar, lihat Alpine.store('terjemah') di
       resources/js/app.js): skrip Google Translate dimuat di sini, sejajar dengan unduhan halaman. Selama Google belum
       menerjemahkan, isi halaman disembunyikan (hanya bilah progres di atas) supaya teks Indonesia tidak sempat tampil;
       paling lambat 5 detik halaman tetap muncul. Bahasa Arab langsung membalik arah halaman (dir="rtl"). --}}
  <style>
    html.gt-tunggu body { opacity: 0; }
    html.gt-buka body { transition: opacity .15s ease-out; }
    html.gt-tunggu::before {
      content: ""; position: fixed; inset: 0 0 auto; z-index: 2147483647; height: 3px;
      background: linear-gradient(90deg, transparent, #1a5590, transparent) no-repeat;
      background-size: 40% 100%; animation: gt-bilah 1.1s ease-in-out infinite;
    }
    @keyframes gt-bilah { from { background-position: -60% 0; } to { background-position: 160% 0; } }
    @media (prefers-reduced-motion: reduce) { html.gt-tunggu::before { animation: none; background: #1a5590; opacity: .6; } }
  </style>
  <script>
    (function() {
      var cocok = document.cookie.match(/(?:^|;\s*)googtrans=[^;]*\/(en|ar)(?:;|$)/);
      if (!cocok) return;
      var akar = document.documentElement;
      if (cocok[1] === 'ar') akar.dir = 'rtl';
      akar.classList.add('gt-tunggu');
      var periksa, cadangan;
      var tampil = function() {
        clearInterval(periksa);
        clearTimeout(cadangan);
        akar.classList.add('gt-buka');
        akar.classList.remove('gt-tunggu');
      };
      cadangan = setTimeout(tampil, 5000);
      periksa = setInterval(function() {
        if (!akar.classList.contains('translated-ltr') && !akar.classList.contains('translated-rtl')) return;
        var judul = document.querySelector('h1');
        if (judul ? judul.querySelector('font') : document.querySelector('body font')) requestAnimationFrame(tampil);
      }, 40);

      window.__terjemahAwal = new Promise(function(selesai, gagal) {
        window.googleTranslateElementInit = function() {
          var pasang = function() {
            new google.translate.TranslateElement({ pageLanguage: 'id', includedLanguages: 'id,en,ar', autoDisplay: false }, 'google_translate_element');
            selesai();
          };
          document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', pasang, { once: true }) : pasang();
        };
        var skrip = document.createElement('script');
        skrip.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        skrip.async = true;
        skrip.onerror = function() { tampil(); gagal(new Error('Google Translate tidak dapat dimuat')); };
        document.head.appendChild(skrip);
      });
      window.__terjemahAwal.catch(function() {});
    })();
  </script>

  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  @vite(['resources/css/app.css', 'resources/js/app.js'])

  {{ $head ?? '' }}
</head>

<body
  class="latar-kota font-sans text-[14px] leading-normal antialiased bg-latar text-teks lg:text-[17px] dark:bg-dark-latar dark:text-gray-200"
  x-data="{
      isNavMobile: false,
      isSearch: false,
      themeMode: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
      setTheme(theme) {
          this.themeMode = theme;
          localStorage.setItem('currentTheme', theme);
          document.documentElement.classList.remove('light', 'dark');
          document.documentElement.classList.add(theme);
          document.getElementById('theme-color').content = theme === 'dark' ? '#1d2027' : '#f4f5f7';
      },
      toggleTheme() { this.setTheme(this.themeMode === 'dark' ? 'light' : 'dark') },
  }" x-on:keydown.escape.window="isSearch = false; isNavMobile = false">
  <a href="#isi"
    class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:rounded-[3px] focus:bg-aksi focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white">
    Lewati ke isi
  </a>

  {{-- Kotak isi putih di atas latar abu, rapat ke atas dan ke bawah layar: bilah atas sampai kaki halaman ada di dalamnya. --}}
  <div class="mx-auto flex min-h-dvh max-w-[1240px] flex-col bg-white dark:bg-dark-primary">
    {{-- Tanggal & jam WITA --}}
    <x-top-nav />

    {{-- Logo | menu kategori | tema | cari --}}
    <x-site-header :navLinks="$navLinks" />

    <main id="isi" class="flex-1">
      {{ $slot }}
    </main>

    <x-footer :navLinks="$navLinks" />
  </div>

  {{-- Menu geser (mobile) dengan pencarian instan --}}
  <x-nav-mobile :navLinks="$navLinks" />

  {{-- Bilah menu bawah (mobile) --}}
  <x-mobile-bar :navLinks="$navLinks" />

  {{-- Wadah widget Google Translate (tersembunyi); pemilihnya ada di bilah atas (components/pilih-bahasa). --}}
  <div id="google_translate_element" hidden></div>

  {{-- Font awesome --}}
  <script src="{{ asset('js/all.min.js') }}" defer></script>
</body>

</html>
