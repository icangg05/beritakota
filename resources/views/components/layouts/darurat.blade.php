{{--
  Kerangka mandiri untuk galat server (500, 503, 5xx). Tidak memanggil database, komposer view, atau
  JavaScript aplikasi, supaya tetap tampil saat database mati atau situs dalam mode pemeliharaan.
  Tampilannya sama dengan situs: latar abu, kotak putih rapat atas-bawah, kepala dan kaki biru tema.
--}}
@props(['title'])

<!DOCTYPE html>
<html lang="id" class="light">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">

  <title>{{ $title }} - {{ config('app.name') }}</title>
  <x-ikon-situs />
  <meta name="color-scheme" content="only light">
  <meta name="theme-color" content="#173454">

  <script>
    try {
      if (localStorage.getItem('currentTheme') === 'dark') {
        document.documentElement.classList.replace('light', 'dark');
      }
    } catch (e) {}
  </script>

  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  {{-- ikon.js: ikon Font Awesome saja (resources/js/ikon.js); halaman galat tidak memuat app.js. --}}
  @vite(['resources/css/app.css', 'resources/js/ikon.js'])
</head>

<body class="latar-kota bg-latar font-sans text-[14px] leading-normal text-teks antialiased lg:text-[17px] dark:bg-dark-latar dark:text-gray-200">
  <div class="mx-auto flex min-h-dvh max-w-[1240px] flex-col bg-white dark:bg-dark-primary">
    <header class="permukaan-gelap bg-kota">
      <div class="mx-auto flex h-[55px] max-w-[1200px] items-center px-5">
        <a href="{{ url('/') }}" aria-label="{{ config('app.name') }} - Beranda">
          <img src="{{ asset('image/logo.svg') }}" alt="{{ config('app.name') }}" width="476" height="86"
            class="h-9 w-auto lg:h-10">
        </a>
      </div>
    </header>

    <main id="isi" class="flex-1">
      {{ $slot }}
    </main>

    <footer class="permukaan-gelap bg-kota">
      <p class="mx-auto max-w-[1200px] p-5 text-center text-[13px] text-white/90">
        &#169; 2021-{{ now()->year }}
        <a href="https://diskominfo.kendarikota.go.id" target="_blank" rel="noopener" class="hover:underline">Dinas Komunikasi dan Informatika Kota Kendari</a>
        &bull; Hak cipta dilindungi
      </p>
    </footer>
  </div>

</body>

</html>
