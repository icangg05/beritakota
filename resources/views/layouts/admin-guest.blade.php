{{-- Kerangka halaman login panel admin (tanpa kolom menu). Isi: App\Livewire\Admin\Auth\Login. --}}
<!DOCTYPE html>
<html lang="id" data-tema="terang" data-gambar-bawaan="{{ gambar_bawaan() }}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">

  <title>{{ isset($title) ? $title . ' - ' : '' }}Panel Admin {{ config('app.name') }}</title>
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image/favicon-32.png') }}">
  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  <script>
    try {
      document.documentElement.dataset.tema = localStorage.getItem('beritakota:admin-tema') === 'gelap' ? 'gelap' : 'terang';
    } catch (e) {}
  </script>

  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
  @livewireStyles
  @livewireScriptConfig
</head>

<body class="adm">
  {{ $slot }}
</body>

</html>
