{{--
  Layout situs publik. Meta SEO diatur lewat atribut:
  - title: judul halaman; kosong (beranda) memakai "Nama Situs - tagline" (config/seo.php).
  - description, canonical, type ("website" atau "article").
  - robots: kosong berarti boleh diindeks; isi "noindex, follow" untuk halaman yang tidak perlu diindeks.
  - image + imageAlt: gambar pratinjau tautan; kosong memakai lambang Pemkot Kendari (App\Support\Gambar::SITUS).
  - publishedTime, modifiedTime, section, author: khusus halaman berita.
  - prev, next: alamat halaman sebelum/sesudah pada daftar berhalaman.
  - feed: RSS tambahan halaman ini, ['title' => ..., 'url' => ...] (RSS seluruh portal selalu dicantumkan).
--}}
@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'imageAlt' => null,
    'canonical' => null,
    'type' => 'website',
    'robots' => null,
    'publishedTime' => null,
    'modifiedTime' => null,
    'section' => null,
    'author' => null,
    'prev' => null,
    'next' => null,
    'feed' => null,
])

@php
  $siteName = config('app.name');
  $tagline = trim((string) config('seo.tagline'));
  $fullTitle = match (true) {
      filled($title) => $title . ' - ' . $siteName,
      $tagline !== '' => $siteName . ' - ' . $tagline,
      default => $siteName,
  };
  $shareTitle = $title ?: $fullTitle;
  $robots = $robots ?: 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
  $metaDescription = str($description ?: config('app.description'))->squish()->limit(160, '...', preserveWords: true)->toString();
  $canonicalUrl = $canonical ?: url()->current();
  $imageUrl = $image ?: \App\Support\Gambar::situs();
  $imageAlt = $imageAlt ?: ($image ? $shareTitle : 'Lambang Pemerintah Kota Kendari');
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
  @if ($prev)
    <link rel="prev" href="{{ $prev }}">
  @endif
  @if ($next)
    <link rel="next" href="{{ $next }}">
  @endif
  @if ($author)
    <meta name="author" content="{{ $author }}">
  @endif

  {{-- Verifikasi kepemilikan situs di Google Search Console dan Bing Webmaster Tools (config/seo.php). --}}
  @if ($kode = config('seo.verifikasi.google'))
    <meta name="google-site-verification" content="{{ $kode }}">
  @endif
  @if ($kode = config('seo.verifikasi.bing'))
    <meta name="msvalidate.01" content="{{ $kode }}">
  @endif

  {{-- Open Graph & Twitter: preview saat link dibagikan ke WhatsApp/Facebook/X --}}
  <meta property="og:site_name" content="{{ $siteName }}">
  <meta property="og:locale" content="id_ID">
  <meta property="og:type" content="{{ $type }}">
  <meta property="og:title" content="{{ $shareTitle }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  <meta property="og:image" content="{{ $imageUrl }}">
  @unless ($image)
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="{{ \App\Support\Gambar::BAGIKAN_LEBAR }}">
    <meta property="og:image:height" content="{{ \App\Support\Gambar::BAGIKAN_TINGGI }}">
  @endunless
  <meta property="og:image:alt" content="{{ $imageAlt }}">
  @if ($publishedTime)
    <meta property="article:published_time" content="{{ $publishedTime }}">
  @endif
  @if ($modifiedTime)
    <meta property="article:modified_time" content="{{ $modifiedTime }}">
  @endif
  @if ($section)
    <meta property="article:section" content="{{ $section }}">
  @endif
  @if ($type === 'article' && ($facebook = config('seo.sosial.facebook')))
    <meta property="article:publisher" content="{{ $facebook }}">
  @endif
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $shareTitle }}">
  <meta name="twitter:description" content="{{ $metaDescription }}">
  <meta name="twitter:image" content="{{ $imageUrl }}">
  <meta name="twitter:image:alt" content="{{ $imageAlt }}">

  <x-ikon-situs />
  {{-- Skema warna sebelum CSS termuat: terang saja, apa pun tema perangkatnya (lihat color-scheme di app.css). --}}
  <meta name="color-scheme" content="only light">
  {{-- Warna bilah peramban di HP mengikuti bar tanggal (kota-tekan), sama di kedua tema. --}}
  <meta name="theme-color" content="#10263f">
  <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('sitemap') }}">
  <link rel="alternate" type="application/rss+xml" title="{{ $siteName }}" href="{{ route('feed') }}">
  @if ($feed)
    <link rel="alternate" type="application/rss+xml" title="{{ $feed['title'] }}" href="{{ $feed['url'] }}">
  @endif

  {{-- Tema dipasang sebelum halaman tampil (hindari kedipan). Bawaan selalu terang, tidak mengikuti
       pengaturan perangkat; mode gelap hanya aktif bila pengunjung memilihnya lewat tombol tema. Pilihannya
       (localStorage "currentTheme") sama dengan Panel Redaksi, jadi gelap di sini berarti gelap juga di panel.
       Peramban yang sedang masuk Panel Redaksi (tanda "beritakota:admin-masuk" dari kerangka panel) mendapat kelas
       panel-masuk, yang memunculkan tautan panel di bar tanggal (components/top-nav). --}}
  <script>
    (function() {
      var theme = 'light';
      try {
        theme = localStorage.getItem('currentTheme') === 'dark' ? 'dark' : 'light';
        document.documentElement.classList.toggle('panel-masuk', localStorage.getItem('beritakota:admin-masuk') === '1');
      } catch (e) {}
      document.documentElement.classList.remove('light', 'dark');
      document.documentElement.classList.add(theme);
    })();
  </script>

  {{-- Bahasa Inggris/Arab aktif (kuki "googtrans" = /id/en atau /id/ar, lihat Alpine.store('terjemah') di
       resources/js/app.js): skrip Google Translate dimuat di sini, sejajar dengan unduhan halaman. Selama Google belum
       menerjemahkan, isi halaman disembunyikan supaya teks Indonesia tidak sempat tampil; paling lambat 5 detik halaman
       tetap muncul. Selama menunggu tampil bilah progres di atas dan, di tengah layar, lambang kota dalam cincin yang
       berputar. Karena <body> tersembunyi, keduanya digambar di pseudo-elemen <html>: ::before selebar layar memuat
       bilah (lapis latar pertama, yang bergerak) dan lambang (lapis kedua, diam); ::after di bawahnya adalah keping
       dan cincin yang berputar. Bahasa Arab langsung membalik arah halaman (dir="rtl"). --}}
  <style>
    html.gt-tunggu body { opacity: 0; }
    html.gt-buka body { transition: opacity .15s ease-out; }
    html.gt-tunggu::before {
      content: ""; position: fixed; inset: 0; z-index: 2147483647; pointer-events: none;
      background:
        linear-gradient(90deg, transparent, #1a5590, transparent) no-repeat 0 0 / 40% 3px,
        url("{{ asset('image/favicon-96.png') }}") no-repeat center / 40px 40px;
      animation: gt-bilah 1.1s ease-in-out infinite;
    }
    html.gt-tunggu::after {
      content: ""; position: fixed; top: 50%; left: 50%; z-index: 2147483646;
      width: 76px; height: 76px; margin: -38px 0 0 -38px; border-radius: 50%;
      background:
        radial-gradient(closest-side, #fff calc(100% - 4.5px), transparent calc(100% - 3.5px)),
        conic-gradient(#1a5590 0 28%, rgb(26 85 144 / .2) 0);
      animation: gt-putar .9s linear infinite;
    }
    html.dark.gt-tunggu::after {
      background:
        radial-gradient(closest-side, #f4f5f7 calc(100% - 4.5px), transparent calc(100% - 3.5px)),
        conic-gradient(#9cc2f2 0 28%, rgb(156 194 242 / .22) 0);
    }
    @keyframes gt-bilah { from { background-position: -60% 0, center; } to { background-position: 160% 0, center; } }
    @keyframes gt-putar { to { transform: rotate(360deg); } }
    @keyframes gt-denyut { from { opacity: .45; } to { opacity: 1; } }
    @media (prefers-reduced-motion: reduce) {
      html.gt-tunggu::before {
        animation: none;
        background:
          linear-gradient(rgb(26 85 144 / .6), rgb(26 85 144 / .6)) no-repeat 0 0 / 100% 3px,
          url("{{ asset('image/favicon-96.png') }}") no-repeat center / 40px 40px;
      }
      html.gt-tunggu::after { animation: gt-denyut 1.2s ease-in-out infinite alternate; }
    }
  </style>
  <script>
    {{-- Skrip Google menulis kuki "googtrans" sebagai kuki sesi (tanpa expires/max-age), jadi pilihan bahasa hilang
         begitu peramban ditutup. Setiap penulisan kuki itu tanpa umur untuk host ini diberi umur setahun (sama dengan
         UMUR_KUKI_TERJEMAH di resources/js/app.js), siapa pun penulisnya dan kapan pun (Google menulisnya beberapa
         kali, waktunya tidak tetap). Kuki yang Google tulis di domain induk (mis. .ilmifaizan.cloud) tetap kuki sesi,
         supaya pilihan bahasa tidak menetap di situs lain pada domain itu. Harus terpasang sebelum skrip Google
         dimuat, baik di bawah ini maupun dari app.js. Kuki lain tidak disentuh. --}}
    (function() {
      var asli = Object.getOwnPropertyDescriptor(Document.prototype, 'cookie') ||
        Object.getOwnPropertyDescriptor(HTMLDocument.prototype, 'cookie');
      if (!asli || !asli.set) return;
      Object.defineProperty(document, 'cookie', {
        configurable: true,
        get: function() { return asli.get.call(document); },
        set: function(nilai) {
          if (/^\s*googtrans=[^;]+/i.test(nilai) && !/;\s*(expires|max-age)\s*=/i.test(nilai)) {
            var domain = (nilai.match(/;\s*domain=\.?([^;]*)/i) || [])[1];
            if (!domain || domain.trim().toLowerCase() === location.hostname) nilai += '; max-age=31536000';
          }
          asli.set.call(document, nilai);
        }
      });
    })();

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
      pasangTema(theme) {
          this.themeMode = theme;
          document.documentElement.classList.remove('light', 'dark');
          document.documentElement.classList.add(theme);
      },
      setTheme(theme) {
          localStorage.setItem('currentTheme', theme);
          this.pasangTema(theme);
      },
      toggleTheme() { this.setTheme(this.themeMode === 'dark' ? 'light' : 'dark') },
  }" x-on:keydown.escape.window="isSearch = false; isNavMobile = false"
  {{-- Kunci currentTheme dipakai bersama Panel Redaksi (resources/js/admin.js): tema yang diganti di tab lain,
       publik maupun panel, langsung diikuti di sini. --}}
  x-on:storage.window="$event.key === 'currentTheme' && pasangTema($event.newValue === 'dark' ? 'dark' : 'light')">
  <a href="#isi"
    class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:rounded-[3px] focus:bg-aksi focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white">
    Lewati ke isi
  </a>

  {{-- Kotak isi putih di atas latar abu, rapat ke atas dan ke bawah layar: bilah atas sampai kaki halaman ada di dalamnya. --}}
  <div class="mx-auto flex min-h-dvh max-w-[1240px] flex-col bg-white dark:bg-dark-primary">
    {{-- Tanggal & jam WITA --}}
    <x-top-nav />

    {{-- Logo | menu kategori | tema | cari; halaman berita (type article) ditambah bilah kemajuan membaca. --}}
    <x-site-header :navLinks="$navLinks" :bacaan="$type === 'article'" />

    <main id="isi" class="flex-1">
      {{ $slot }}
    </main>

    <x-footer :navLinks="$navLinks" />
  </div>

  {{-- Menu geser (mobile) dengan pencarian instan --}}
  <x-nav-mobile :navLinks="$navLinks" />

  {{-- Bilah menu bawah (mobile) --}}
  <x-mobile-bar :navLinks="$navLinks" :judulHalaman="filled($title) ? $fullTitle : $siteName" />

  {{-- Wadah widget Google Translate (tersembunyi); pemilihnya ada di bilah atas (components/pilih-bahasa). --}}
  <div id="google_translate_element" hidden></div>

</body>

</html>
