<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">

  <title>Sedang dalam pemeliharaan - {{ config('app.name') }}</title>
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image/favicon-32.png') }}">

  @vite('resources/css/app.css')
</head>

<body class="min-h-screen bg-navy font-sans text-white antialiased">
  <main class="mx-auto flex min-h-screen max-w-xl flex-col items-start justify-center gap-6 px-6">
    <img src="{{ asset('image/logo.svg') }}" alt="{{ config('app.name') }}" width="476" height="86" class="h-10 w-auto">
    <h1 class="text-4xl font-semibold leading-tight tracking-tight lg:text-5xl">
      Sedang dalam pemeliharaan.
    </h1>
    <p class="text-base leading-relaxed text-white/80">
      Portal berita Kota Kendari sedang diperbarui dan akan segera kembali. Silakan buka lagi beberapa saat lagi.
    </p>
  </main>
</body>

</html>
