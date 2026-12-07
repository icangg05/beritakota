{{-- Kerangka panel admin: bilah atas biru tema (merek, menu tab, tema, lihat situs, menu akun) di atas isi.
     Di bawah 64rem menu tab pindah ke laci yang turun dari bilah. Gaya di resources/css/admin.css; arah desain di
     .impeccable/surfaces/. --}}
@php
  $pengguna = auth()->user();
  $menu = [
      ['label' => 'Dasbor', 'ikon' => 'layout-dashboard', 'rute' => 'admin.dashboard', 'aktif' => 'admin.dashboard', 'boleh' => true],
      ['label' => 'Berita', 'ikon' => 'newspaper', 'rute' => 'admin.posts.index', 'aktif' => 'admin.posts.*', 'boleh' => true],
      ['label' => 'Kategori', 'ikon' => 'tag', 'rute' => 'admin.categories.index', 'aktif' => 'admin.categories.*', 'boleh' => $pengguna->can('viewAny', App\Models\Category::class)],
      ['label' => 'Pengguna', 'ikon' => 'users', 'rute' => 'admin.users.index', 'aktif' => 'admin.users.*', 'boleh' => $pengguna->can('viewAny', App\Models\User::class)],
      ['label' => 'Pengaturan', 'ikon' => 'settings', 'rute' => 'admin.settings', 'aktif' => 'admin.settings', 'boleh' => $pengguna->can('manageSettings')],
  ];
  $menu = array_filter($menu, fn ($i) => $i['boleh']);
  $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
  $judul = $title ?? 'Dasbor';
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="terang" data-gambar-bawaan="{{ gambar_bawaan() }}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">

  <title>{{ $judul }} - Panel Redaksi {{ config('app.name') }}</title>
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image/favicon-32.png') }}">
  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  <script>
    // Tema dipasang sebelum halaman dilukis supaya tidak berkedip. Bawaan terang.
    try {
      document.documentElement.dataset.tema = localStorage.getItem('beritakota:admin-tema') === 'gelap' ? 'gelap' : 'terang';
    } catch (e) {}
  </script>

  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
  @livewireStyles
  @livewireScriptConfig
</head>

<body class="adm">
  <a class="adm-lompat" href="#konten">Langsung ke konten</a>

  <div class="adm-kerangka">
    <header class="adm-atas" x-data="{ menu: false }" x-on:keydown.escape.window="menu = false"
      x-on:livewire:navigated.window="menu = false">
      <div class="adm-atas__dalam">
        <x-admin.merek />

        <nav class="adm-nav" aria-label="Menu utama">
          <ul>
            @foreach ($menu as $i)
              @php($aktif = request()->routeIs($i['aktif']))
              <li>
                <a href="{{ route($i['rute']) }}" wire:navigate @class(['adm-nav__tautan', 'aktif' => $aktif])
                  @if ($aktif) aria-current="page" @endif>{{ $i['label'] }}</a>
              </li>
            @endforeach
          </ul>
        </nav>

        <div class="adm-atas__aksi">
          {{-- Tugas utama panel, terjangkau dari halaman mana pun. --}}
          <a href="{{ route('admin.posts.create') }}" wire:navigate class="adm-tombol adm-tombol--bilah"
            @if (request()->routeIs('admin.posts.create')) aria-current="page" @endif>
            <x-ikon name="plus" /> <span>Tulis berita</span>
          </a>
          <button type="button" class="adm-tombol-ikon" x-data="temaAdmin" x-on:click="ganti()"
            x-bind:aria-label="gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'"
            x-bind:title="gelap ? 'Tema terang' : 'Tema gelap'" aria-label="Ganti tema">
            <span x-show="!gelap"><x-ikon name="moon" /></span>
            <span x-show="gelap" x-cloak><x-ikon name="sun" /></span>
          </button>
          <a href="{{ route('home') }}" target="_blank" rel="noopener" class="adm-tombol-ikon"
            aria-label="Lihat situs (tab baru)" title="Lihat situs">
            <x-ikon name="external-link" />
          </a>

          <div class="adm-akun" x-data="{ buka: false }" x-on:click.outside="buka = false"
            x-on:keydown.escape="buka = false; $refs.tombolAkun.focus()">
            <button type="button" class="adm-akun__tombol" x-ref="tombolAkun" x-on:click="buka = !buka"
              x-bind:aria-expanded="buka" aria-expanded="false" aria-controls="menu-akun" aria-haspopup="true">
              <span class="adm-pengguna__inisial" aria-hidden="true">{{ $inisial }}</span>
              <span class="adm-akun__nama">{{ $pengguna->name }}</span>
              <x-ikon name="chevron-down" />
            </button>
            <div id="menu-akun" class="adm-akun__menu" x-show="buka" x-cloak>
              <div class="adm-akun__siapa">
                <strong>{{ $pengguna->name }}</strong>
                <small>{{ $pengguna->roleLabel() }} &middot; {{ $pengguna->username }}</small>
              </div>
              <ul>
                <li>
                  <a href="{{ route('admin.profile') }}" wire:navigate class="adm-akun__item"
                    @if (request()->routeIs('admin.profile')) aria-current="page" @endif>
                    <x-ikon name="user-round" /> Profil saya
                  </a>
                </li>
                <li>
                  <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="adm-akun__item adm-akun__item--bahaya">
                      <x-ikon name="log-out" /> Keluar
                    </button>
                  </form>
                </li>
              </ul>
            </div>
          </div>

          <button type="button" class="adm-tombol-ikon adm-atas__menu" x-on:click="menu = !menu" aria-controls="laci-admin"
            x-bind:aria-expanded="menu" aria-expanded="false" x-bind:aria-label="menu ? 'Tutup menu' : 'Buka menu'"
            aria-label="Buka menu">
            <span x-show="!menu"><x-ikon name="menu" /></span>
            <span x-show="menu" x-cloak><x-ikon name="x" /></span>
          </button>
        </div>
      </div>

      {{-- Laci ponsel dan tablet: menu yang sama ditambah akun. --}}
      <div id="laci-admin" class="adm-laci" x-show="menu" x-cloak>
        <nav aria-label="Menu utama">
          <ul>
            @foreach ($menu as $i)
              @php($aktif = request()->routeIs($i['aktif']))
              <li>
                <a href="{{ route($i['rute']) }}" wire:navigate @class(['adm-nav__tautan', 'aktif' => $aktif])
                  @if ($aktif) aria-current="page" @endif>
                  <x-ikon :name="$i['ikon']" /> <span>{{ $i['label'] }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </nav>
        <div class="adm-laci__akun">
          <span class="adm-pengguna__inisial" aria-hidden="true">{{ $inisial }}</span>
          <span>
            <strong>{{ $pengguna->name }}</strong>
            <small>{{ $pengguna->roleLabel() }} &middot; {{ $pengguna->username }}</small>
          </span>
        </div>
        <ul>
          <li>
            <a href="{{ route('admin.profile') }}" wire:navigate @class(['adm-nav__tautan', 'aktif' => request()->routeIs('admin.profile')])>
              <x-ikon name="user-round" /> <span>Profil saya</span>
            </a>
          </li>
          <li>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="adm-nav__tautan">
              <x-ikon name="external-link" /> <span>Lihat situs</span>
            </a>
          </li>
          <li>
            <form method="POST" action="{{ route('admin.logout') }}">
              @csrf
              <button type="submit" class="adm-nav__tautan"><x-ikon name="log-out" /> <span>Keluar</span></button>
            </form>
          </li>
        </ul>
      </div>
    </header>

    <main id="konten" class="adm-isi">
      {{ $slot }}
    </main>
  </div>

  {{-- Dialog konfirmasi bersama: dibuka lewat $dispatch('konfirmasi', { judul, pesan, tombol, aksi }) --}}
  <div x-data="konfirmasiAdmin" x-on:konfirmasi.window="tampilkan($event.detail)" x-on:keydown.escape.window="tutup()">
    <template x-if="buka">
      <div class="adm-modal" x-on:click.self="tutup()">
        <div class="adm-modal__kotak" role="alertdialog" aria-modal="true" aria-labelledby="konfirmasi-judul"
          aria-describedby="konfirmasi-pesan">
          <div class="adm-konfirmasi">
            <span class="adm-konfirmasi__ikon"><x-ikon name="trash-2" /></span>
            <h2 id="konfirmasi-judul" x-text="judul"></h2>
            <p id="konfirmasi-pesan" x-text="pesan"></p>
          </div>
          <div class="adm-modal__kaki">
            <button type="button" class="adm-tombol adm-tombol--sekunder" x-ref="batal" x-on:click="tutup()">Batal</button>
            <button type="button" class="adm-tombol adm-tombol--bahaya" x-on:click="setuju()">
              <x-ikon name="trash-2" /> <span x-text="tombol"></span>
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</body>

</html>
