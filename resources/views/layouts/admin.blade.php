{{-- Kerangka panel admin: kolom navy (merek, menu, pengguna), topbar krem (remah, tema, lihat situs), isi.
     Gaya di resources/css/admin.css; arah desain di .impeccable/surfaces/. --}}
@php
  $pengguna = auth()->user();
  $menu = [
      '' => [
          ['label' => 'Dasbor', 'ikon' => 'layout-dashboard', 'rute' => 'admin.dashboard', 'aktif' => 'admin.dashboard', 'boleh' => true],
      ],
      'Konten' => [
          ['label' => 'Berita', 'ikon' => 'newspaper', 'rute' => 'admin.posts.index', 'aktif' => 'admin.posts.*', 'boleh' => true],
          ['label' => 'Kategori', 'ikon' => 'tag', 'rute' => 'admin.categories.index', 'aktif' => 'admin.categories.*', 'boleh' => $pengguna->can('viewAny', App\Models\Category::class)],
      ],
      'Akun' => [
          ['label' => 'Pengguna', 'ikon' => 'users', 'rute' => 'admin.users.index', 'aktif' => 'admin.users.*', 'boleh' => $pengguna->can('viewAny', App\Models\User::class)],
          ['label' => 'Profil saya', 'ikon' => 'user-round', 'rute' => 'admin.profile', 'aktif' => 'admin.profile', 'boleh' => true],
      ],
  ];
  $inisial = collect(preg_split('/\s+/', trim($pengguna->name)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('');
  $judul = $title ?? 'Dasbor';
@endphp
<!DOCTYPE html>
<html lang="id" data-tema="terang">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">

  <title>{{ $judul }} - Panel Admin {{ config('app.name') }}</title>
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image/favicon-32.png') }}">
  <link rel="preload" href="/fonts/exo-2/exo-2-latin.woff2" as="font" type="font/woff2" crossorigin>
  <script>
    // Tema dipasang sebelum halaman dilukis supaya tidak berkedip. Bawaan terang.
    try {
      document.documentElement.dataset.tema = localStorage.getItem('wirenews:admin-tema') === 'gelap' ? 'gelap' : 'terang';
    } catch (e) {}
  </script>

  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
  @livewireStyles
  @livewireScriptConfig
</head>

<body class="adm">
  <a class="adm-lompat" href="#konten">Langsung ke konten</a>

  <div class="adm-kerangka" x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
    <aside id="menu-admin" class="adm-sisi" x-bind:class="{ 'terbuka': menu }" aria-label="Menu panel admin">
      <div class="adm-sisi__merek">
        <x-admin.merek />
        <button type="button" class="adm-tombol-ikon adm-sisi__tutup" x-on:click="menu = false" aria-label="Tutup menu">
          <x-ikon name="x" />
        </button>
      </div>

      <nav class="adm-nav" aria-label="Menu utama">
        @foreach ($menu as $grup => $item)
          @php($item = array_filter($item, fn ($i) => $i['boleh']))
          @continue(empty($item))
          <div class="adm-nav__grup">
            @if ($grup !== '')
              <p class="adm-nav__judul">{{ $grup }}</p>
            @endif
            <ul>
              @foreach ($item as $i)
                @php($aktif = request()->routeIs($i['aktif']))
                <li>
                  <a href="{{ route($i['rute']) }}" wire:navigate @class(['adm-nav__tautan', 'aktif' => $aktif])
                    @if ($aktif) aria-current="page" @endif>
                    <x-ikon :name="$i['ikon']" />
                    <span>{{ $i['label'] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        @endforeach
      </nav>

      <div class="adm-sisi__kaki">
        <a href="{{ route('admin.profile') }}" wire:navigate class="adm-pengguna" aria-label="Profil saya: {{ $pengguna->name }}">
          <span class="adm-pengguna__inisial" aria-hidden="true">{{ $inisial }}</span>
          <span class="adm-pengguna__teks">
            <strong>{{ $pengguna->name }}</strong>
            <small>{{ $pengguna->roleLabel() }}</small>
          </span>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit" class="adm-nav__tautan">
            <x-ikon name="log-out" />
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="adm-tirai" x-show="menu" x-on:click="menu = false" x-cloak></div>

    <div class="adm-utama">
      <header class="adm-atas">
        <button type="button" class="adm-tombol-ikon adm-atas__menu" x-on:click="menu = true" aria-controls="menu-admin"
          x-bind:aria-expanded="menu" aria-label="Buka menu">
          <x-ikon name="menu" />
        </button>
        <span class="adm-atas__merek"><x-admin.merek /></span>

        <nav class="adm-remah" aria-label="Remah">
          <a href="{{ route('admin.dashboard') }}" wire:navigate>Panel admin</a>
          @if ($judul !== 'Dasbor')
            <x-ikon name="chevron-right" />
            <strong>{{ $judul }}</strong>
          @endif
        </nav>

        <div class="adm-atas__aksi">
          <button type="button" class="adm-tombol-ikon" x-data="temaAdmin" x-on:click="ganti()"
            x-bind:aria-label="gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'"
            x-bind:title="gelap ? 'Tema terang' : 'Tema gelap'" aria-label="Ganti tema">
            <span x-show="!gelap"><x-ikon name="moon" /></span>
            <span x-show="gelap" x-cloak><x-ikon name="sun" /></span>
          </button>
          <a href="{{ route('home') }}" target="_blank" rel="noopener"
            class="adm-tombol adm-tombol--sekunder adm-tombol--kecil adm-atas__situs" aria-label="Lihat situs (tab baru)">
            <x-ikon name="external-link" />
            <span>Lihat situs</span>
          </a>
        </div>
      </header>

      <main id="konten" class="adm-isi">
        {{ $slot }}
      </main>
    </div>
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
