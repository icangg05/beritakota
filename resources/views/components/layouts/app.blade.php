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
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">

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
  <meta name="theme-color" content="#ffffff" id="theme-color">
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
      document.getElementById('theme-color').content = theme === 'dark' ? '#14161a' : '#ffffff';
    })();
  </script>

  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  @vite(['resources/css/app.css', 'resources/js/app.js'])

  {{ $head ?? '' }}
</head>

<body
  class="font-sans text-[14px] leading-normal antialiased bg-white text-teks lg:text-[17px] dark:bg-dark-primary dark:text-gray-200"
  x-data="{
      isNavMobile: false,
      isSearch: false,
      themeMode: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
      setTheme(theme) {
          this.themeMode = theme;
          localStorage.setItem('currentTheme', theme);
          document.documentElement.classList.remove('light', 'dark');
          document.documentElement.classList.add(theme);
          document.getElementById('theme-color').content = theme === 'dark' ? '#14161a' : '#ffffff';
      },
      toggleTheme() { this.setTheme(this.themeMode === 'dark' ? 'light' : 'dark') },
  }" x-on:keydown.escape.window="isSearch = false; isNavMobile = false">
  <a href="#isi"
    class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:rounded-[3px] focus:bg-aksi focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white">
    Lewati ke isi
  </a>

  {{-- Tanggal & jam WITA --}}
  <x-top-nav />

  {{-- Logo | menu kategori | tema | cari --}}
  <x-site-header :navLinks="$navLinks" />

  {{-- Menu geser (mobile) dengan pencarian instan --}}
  <x-nav-mobile :navLinks="$navLinks" />

  <main id="isi">
    {{ $slot }}
  </main>

  <x-footer :navLinks="$navLinks" />

  {{-- Bilah menu bawah (mobile) --}}
  <x-mobile-bar :navLinks="$navLinks" />

  {{-- Font awesome --}}
  <script src="{{ asset('js/all.min.js') }}" defer></script>
</body>

</html>
