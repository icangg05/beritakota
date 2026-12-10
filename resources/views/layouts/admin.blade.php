{{-- Kerangka panel admin: sidebar navy di kiri (merek, Tulis berita, menu, lalu lihat situs, tema, akun) dan isi di
     kanannya. Di halaman tulis/sunting berita sidebar menciut menjadi rel ikon (mode mini) supaya ruang tulis lega,
     dan melebar lagi di atas isi saat disorot pointer atau difokus papan ketik. Di bawah 64rem sidebar menjadi laci
     yang dibuka dari bilah atas ringkas. Gaya di resources/css/admin.css; arah desain di .impeccable/surfaces/. --}}
@php
  $pengguna = auth()->user();
  $menu = [
      ['label' => 'Dasbor', 'ikon' => 'layout-dashboard', 'rute' => 'admin.dashboard', 'aktif' => 'admin.dashboard', 'boleh' => true],
      ['label' => 'Berita', 'ikon' => 'newspaper', 'rute' => 'admin.posts.index', 'aktif' => 'admin.posts.*', 'boleh' => true],
      ['label' => 'Kategori', 'ikon' => 'tag', 'rute' => 'admin.categories.index', 'aktif' => 'admin.categories.*', 'boleh' => $pengguna->can('viewAny', App\Models\Category::class)],
      ['label' => 'Banner', 'ikon' => 'megaphone', 'rute' => 'admin.banners.index', 'aktif' => 'admin.banners.*', 'boleh' => $pengguna->can('manageBanners')],
      ['label' => 'Pengguna', 'ikon' => 'users', 'rute' => 'admin.users.index', 'aktif' => 'admin.users.*', 'boleh' => $pengguna->can('viewAny', App\Models\User::class)],
      ['label' => 'Pengaturan', 'ikon' => 'settings', 'rute' => 'admin.settings', 'aktif' => 'admin.settings', 'boleh' => $pengguna->can('manageSettings')],
  ];
  $menu = array_filter($menu, fn ($i) => $i['boleh']);
  $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
  $judul = $title ?? 'Dasbor';
  // Mode mini: halaman menulis butuh lebar penuh untuk editor.
  $mini = request()->routeIs('admin.posts.create', 'admin.posts.edit');
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="terang" data-gambar-bawaan="{{ gambar_bawaan() }}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">

  <title>{{ $judul }} - Panel Redaksi {{ config('app.name') }}</title>
  <x-ikon-situs />
  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  <script>
    // Tema dipasang sebelum halaman dilukis supaya tidak berkedip. Bawaan terang. Kuncinya sama dengan situs publik
    // ("currentTheme", 'dark'/'light'), jadi tema panel selalu mengikuti tema situs di peramban ini.
    // Tanda "sedang masuk panel" untuk situs publik: bar tanggalnya menampilkan tautan ke panel di peramban ini
    // (components/top-nav). Halaman login menghapus tanda itu lagi (layouts/admin-guest).
    try {
      document.documentElement.dataset.tema = localStorage.getItem('currentTheme') === 'dark' ? 'gelap' : 'terang';
      localStorage.setItem('beritakota:admin-masuk', '1');
    } catch (e) {}
  </script>

  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
  @livewireStyles
  @livewireScriptConfig
</head>

<body class="adm">
  <a class="adm-lompat" href="#konten">Langsung ke konten</a>

  <div @class(['adm-kerangka', 'adm-kerangka--mini' => $mini]) x-data="{ menu: false }" x-bind:class="{ 'adm-kerangka--laci': menu }"
    x-effect="document.documentElement.classList.toggle('adm-laci-terbuka', menu); if (menu) $nextTick(() => $refs.sisi.querySelector('a')?.focus())"
    x-on:keydown.escape.window="if (menu) { menu = false; $refs.tombolMenu.focus() }" x-on:livewire:navigated.window="menu = false">
    {{-- Bilah atas hanya ada di bawah 64rem: merek, Lihat situs, Tulis berita, dan tombol pembuka laci. Lihat situs
         berupa ikon dan, seperti di sidebar, dibuka di tab yang sama. --}}
    <header class="adm-atas">
      <x-admin.merek />
      <div class="adm-atas__aksi">
        <a href="{{ route('home') }}" class="adm-tombol-ikon" aria-label="Lihat situs" title="Lihat situs">
          <x-ikon name="external-link" />
        </a>
        <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-atas__tulis"
          @if (request()->routeIs('admin.posts.create')) aria-current="page" @endif>
          <x-ikon name="plus" /> <span>Tulis berita</span>
        </a>
        <button type="button" class="adm-tombol-ikon" x-ref="tombolMenu" x-on:click="menu = !menu" aria-controls="sisi-admin"
          x-bind:aria-expanded="menu" aria-expanded="false" x-bind:aria-label="menu ? 'Tutup menu' : 'Buka menu'"
          aria-label="Buka menu">
          <span x-show="!menu"><x-ikon name="menu" /></span>
          <span x-show="menu" x-cloak><x-ikon name="x" /></span>
        </button>
      </div>
    </header>

    <div class="adm-tirai" x-show="menu" x-cloak x-transition.opacity.duration.200ms x-on:click="menu = false" aria-hidden="true"></div>

    <aside id="sisi-admin" class="adm-sisi" x-ref="sisi" aria-label="Navigasi panel">
      <x-admin.merek />

      {{-- Tugas utama panel, terjangkau dari halaman mana pun. --}}
      <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-sisi__tulis"
        @if (request()->routeIs('admin.posts.create')) aria-current="page" @endif>
        <x-ikon name="plus" /> <span class="adm-sisi__label">Tulis berita</span>
      </a>

      <nav class="adm-sisi__nav" aria-label="Menu utama">
        <ul>
          @foreach ($menu as $i)
            @php($aktif = request()->routeIs($i['aktif']))
            <li>
              <a href="{{ route($i['rute']) }}" wire:navigate @class(['adm-sisi__item', 'aktif' => $aktif])
                @if ($aktif) aria-current="page" @endif>
                <x-ikon :name="$i['ikon']" /> <span class="adm-sisi__label">{{ $i['label'] }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      </nav>

      <ul class="adm-sisi__kaki">
        <li>
          {{-- Tautan ke situs publik dari panel selalu dibuka di tab yang sama; bar tanggal situs punya jalan
               kembali ke panel selama peramban ini masih masuk. --}}
          <a href="{{ route('home') }}" class="adm-sisi__item">
            <x-ikon name="external-link" /> <span class="adm-sisi__label">Lihat situs</span>
          </a>
        </li>
        <li>
          <button type="button" class="adm-sisi__item" x-data="temaAdmin" x-on:click="ganti()">
            <span x-show="!gelap"><x-ikon name="moon" /></span>
            <span x-show="gelap" x-cloak><x-ikon name="sun" /></span>
            <span class="adm-sisi__label" x-text="gelap ? 'Tema terang' : 'Tema gelap'">Tema gelap</span>
          </button>
        </li>
        <li class="adm-sisi__akun">
          <a href="{{ route('admin.profile') }}" wire:navigate
            @class(['adm-sisi__item', 'adm-sisi__item--akun', 'aktif' => request()->routeIs('admin.profile')])
            @if (request()->routeIs('admin.profile')) aria-current="page" @endif
            aria-label="Profil saya: {{ $pengguna->name }}, {{ $pengguna->roleLabel() }}">
            <span class="adm-pengguna__inisial" aria-hidden="true">{{ $inisial }}</span>
            <span class="adm-sisi__label adm-sisi__siapa">
              <strong>{{ $pengguna->name }}</strong>
              <small>{{ $pengguna->roleLabel() }} &middot; {{ $pengguna->username }}</small>
            </span>
          </a>
        </li>
        <li>
          <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="adm-sisi__item">
              <x-ikon name="log-out" /> <span class="adm-sisi__label">Keluar</span>
            </button>
          </form>
        </li>
      </ul>
    </aside>

    <main id="konten" class="adm-isi">
      {{ $slot }}
    </main>
  </div>

  {{-- Dialog konfirmasi bersama: dibuka lewat $dispatch('konfirmasi', { judul, pesan, tombol, aksi, jenis }).
       jenis 'hapus' (bawaan) bertombol merah; 'tarik' untuk menarik berita menjadi draf, bertombol biru. --}}
  <div x-data="konfirmasiAdmin" x-on:konfirmasi.window="tampilkan($event.detail)" x-on:keydown.escape.window="tutup()">
    <template x-if="buka">
      <div class="adm-modal" x-on:click.self="tutup()">
        <div class="adm-modal__kotak" role="alertdialog" aria-modal="true" aria-labelledby="konfirmasi-judul"
          aria-describedby="konfirmasi-pesan">
          <div class="adm-konfirmasi" x-bind:class="{ 'adm-konfirmasi--tarik': jenis === 'tarik' }">
            <span class="adm-konfirmasi__ikon">
              <span x-show="jenis !== 'tarik'"><x-ikon name="trash-2" /></span>
              <span x-show="jenis === 'tarik'"><x-ikon name="eye-off" /></span>
            </span>
            <h2 id="konfirmasi-judul" x-text="judul"></h2>
            <p id="konfirmasi-pesan" x-text="pesan"></p>
          </div>
          <div class="adm-modal__kaki">
            <button type="button" class="adm-tombol adm-tombol--sekunder" x-ref="batal" x-on:click="tutup()">Batal</button>
            <button type="button" class="adm-tombol" x-bind:class="{ 'adm-tombol--bahaya': jenis !== 'tarik' }" x-on:click="setuju()">
              <span x-show="jenis !== 'tarik'"><x-ikon name="trash-2" /></span>
              <span x-show="jenis === 'tarik'"><x-ikon name="eye-off" /></span>
              <span x-text="tombol"></span>
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</body>

</html>
