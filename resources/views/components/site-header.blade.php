@props(['navLinks', 'bacaan' => false])

@php
  $iconButton =
      'flex h-full items-center justify-center px-3 text-lg text-white/85 transition-colors duration-300 hover:bg-white/10 hover:text-white';

  // Menu utama: kategori pilihan admin (paling banyak Category::BATAS_MENU) berderet di bilah, urut seperti di panel
  // admin. Kategori lain, dan menu utama yang tidak muat di lebar layar, ada di bawah tombol "Lainnya".
  [$utama, $lainnya] = $navLinks->partition('in_menu');
  $utama = $utama->values();
  $slugAktif = $navLinks->first(fn ($item) => request()->is('category/' . $item->slug))?->slug;
  $aktifUtama = $utama->search(fn ($item) => $item->slug === $slugAktif);
  $aktifLain = $slugAktif !== null && $aktifUtama === false;

  // Dengan tombol "Lainnya" deretnya berisi satu butir lebih banyak, jadi jarak antarbutir di layar lebar dirapatkan.
  $menuItem =
      'flex h-full items-center px-3 text-sm font-bold whitespace-nowrap -outline-offset-2 transition-colors duration-300 xl:text-[15px] ' .
      ($lainnya->isEmpty() ? 'xl:px-5' : 'xl:px-4');
  // Teks menu dan ikon ikut mengecil bersama kepala, sampai 90% saat --ciut = 1 (lihat komentar di atas <header>).
  // Pakai skala, bukan font-size, supaya lebar butir tidak berubah dan hitungan menuKategori (butir yang muat) tetap
  // sama. Transisi 150ms hanya menghaluskan loncatan roda tetikus.
  $ciut =
      'scale-[calc(1-0.1*var(--ciut,0))] transition-[scale] duration-150 ease-out motion-reduce:transition-none';
  $menuAktif = 'bg-kota-tekan text-white shadow-[inset_0_-3px_0_#fff]';
  $menuDiam = 'text-white/90 hover:bg-white/10 hover:text-white';

  // Panel "Lainnya" melebar jadi dua atau tiga kolom saat kategorinya banyak.
  $panel = match (true) {
      $lainnya->count() > 20 => ['lebar' => 'w-[600px]', 'kolom' => 'columns-3'],
      $lainnya->count() > 8 => ['lebar' => 'w-[420px]', 'kolom' => 'columns-2'],
      default => ['lebar' => 'w-max min-w-[220px]', 'kolom' => ''],
  };
  $panelItem =
      'block px-4 py-2 text-sm font-bold -outline-offset-2 outline-aksi transition-colors duration-200 hover:bg-bilah hover:text-aksi dark:outline-aksi-terang dark:hover:bg-white/5 dark:hover:text-aksi-terang';
@endphp

{{-- Bilah kepala navy web kota (kota, #173454 seperti kdi-kendarikota); menu aktif berlatar navy lebih gelap bergaris
     bawah putih. Sama di kedua tema.
     Kepala mengecil saat halaman digulir: initKepala (resources/js/app.js) mengganti --ciut di <header> dari 0 ke 1
     begitu halaman digulir melewati ambang di bawah bar tanggal (balik ke 0 saat digulir ke atas lagi), dan kelas
     calc() di bawah memakainya dengan transisi 150ms: bilah turun dari 55px ke 44px, logo ke 80%, teks menu dan
     ikon ke 90%. Tanpa JavaScript --ciut kosong dan kepala tetap
     ukuran penuh. Kotak <header> sendiri tetap 55px supaya isi halaman tidak ikut bergeser; sisa di bawah bilah
     tembus pandang dan tidak menangkap klik (pointer-events-none). Logo diperkecil dengan skala, bukan tinggi,
     supaya lebar deret menu tidak berubah dan butir menu tidak pindah keluar-masuk panel "Lainnya". --}}
<header data-kepala class="permukaan-gelap pointer-events-none sticky top-0 z-50 h-[55px]">
  <div class="pointer-events-auto relative bg-kota shadow-kepala dark:shadow-black/60">
    {{-- Halaman berita: bilah kemajuan membaca di tepi bawah bilah navy, ikut naik saat kepala mengecil. Panjangnya
         diisi initKemajuanBaca (resources/js/app.js) lewat properti scale; tanpa JavaScript tetap kosong. Biru muda
         supaya tidak tertukar dengan garis bawah putih menu aktif. --}}
    @if ($bacaan)
      <div data-kemajuan-baca aria-hidden="true"
        class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-[3px] origin-left scale-x-0 bg-aksi-terang rtl:origin-right">
      </div>
    @endif
    <div
      class="relative mx-auto flex h-[calc(55px-11px*var(--ciut,0))] max-w-[1200px] items-center pl-5 pr-2 transition-[height] duration-150 ease-out motion-reduce:transition-none lg:pr-3">
      {{-- Logo --}}
      <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} - Beranda" class="mr-auto shrink-0">
        <img src="{{ asset('image/logo.svg') }}" alt="{{ config('app.name') }}" width="476" height="86"
          class="h-9 w-auto origin-left scale-[calc(1-0.2*var(--ciut,0))] transition-[scale] duration-150 ease-out motion-reduce:transition-none lg:h-10 rtl:origin-right">
      </a>

      {{-- Menu kategori. Deretnya satu baris: yang tidak muat turun ke baris kedua dan terpotong, lalu menuKategori
           (resources/js/app.js) menghitungnya dan memunculkannya di panel "Lainnya". --}}
      @if ($navLinks->isNotEmpty())
        <nav aria-label="Kategori" class="hidden h-full min-w-0 flex-1 justify-end lg:flex"
          x-data="menuKategori(@js(['jumlah' => $utama->count(), 'aktif' => $aktifUtama === false ? -1 : $aktifUtama, 'aktifLain' => $aktifLain, 'adaLain' => $lainnya->isNotEmpty()]))"
          x-on:click.outside="buka = false" x-on:focusout="$el.contains($event.relatedTarget) || (buka = false)"
          x-on:keydown.escape="tutup()">
          <ul x-ref="deret" class="flex h-full min-w-0 flex-1 flex-wrap justify-end overflow-hidden">
            @foreach ($utama as $item)
              @php $current = $item->slug === $slugAktif; @endphp
              <li class="h-full" x-bind:class="{{ $loop->index }} >= muat && 'invisible'">
                <a href="{{ $item->url() }}" @if ($current) aria-current="page" @endif
                  @class([$menuItem, $menuAktif => $current, $menuDiam => !$current])>
                  <span class="inline-block {{ $ciut }}">{{ $item->name }}</span>
                </a>
              </li>
            @endforeach
          </ul>

          {{-- Tetikus: panel terbuka saat tombol disorot dan tertutup sesaat setelah penunjuk keluar dari tombol dan
               panel (sorot/lepas di menuKategori). Sentuhan dan papan ketik lewat klik. --}}
          <div class="relative h-full shrink-0" x-show="adaLain || muat < jumlah" @if ($lainnya->isEmpty()) x-cloak @endif
            x-on:pointerenter="sorot($event)" x-on:pointerleave="lepas($event)">
            <button type="button" x-ref="tombol" x-on:click="klik()" aria-haspopup="true"
              aria-controls="menu-lainnya" aria-expanded="false" x-bind:aria-expanded="buka.toString()"
              x-bind:data-aktif="lainAktif" @if ($aktifLain) data-aktif="true" @endif
              class="group {{ $menuItem }} {{ $menuDiam }} aria-expanded:bg-kota-tekan aria-expanded:text-white data-aktif:bg-kota-tekan data-aktif:text-white data-aktif:shadow-[inset_0_-3px_0_#fff]">
              <span class="inline-flex items-center gap-1.5 {{ $ciut }}">
                {{ $utama->isEmpty() ? 'Kategori' : 'Lainnya' }}
                <span class="text-[10px] transition-transform duration-200 group-aria-expanded:rotate-180">
                  <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </span>
              </span>
            </button>

            <div id="menu-lainnya" x-show="buka" x-cloak x-transition.opacity.duration.150ms tabindex="-1"
              class="absolute end-0 top-full max-h-[calc(100dvh-90px)] max-w-[calc(100vw-2rem)] overflow-y-auto rounded-b-[5px] border border-t-0 border-garis bg-white py-1.5 text-teks shadow-menu outline-none dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-200 {{ $panel['lebar'] }}">
              <ul class="gap-0 {{ $panel['kolom'] }}">
                @foreach ($utama as $item)
                  <li class="break-inside-avoid" x-show="{{ $loop->index }} >= muat" x-cloak>
                    <a href="{{ $item->url() }}" @if ($item->slug === $slugAktif) aria-current="page" @endif
                      @class([$panelItem, 'text-aksi dark:text-aksi-terang' => $item->slug === $slugAktif])>{{ $item->name }}</a>
                  </li>
                @endforeach
                @foreach ($lainnya as $item)
                  <li class="break-inside-avoid">
                    <a href="{{ $item->url() }}" @if ($item->slug === $slugAktif) aria-current="page" @endif
                      @class([$panelItem, 'text-aksi dark:text-aksi-terang' => $item->slug === $slugAktif])>{{ $item->name }}</a>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>
        </nav>
      @endif

      {{-- Tema & cari --}}
      <div class="flex h-full items-center lg:ml-2">
        <button type="button" x-on:click="toggleTheme()" class="{{ $iconButton }}"
          :aria-label="themeMode === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'" aria-label="Ganti tema">
          <span class="inline-flex {{ $ciut }}">
            <i class="fa-solid fa-moon" x-show="themeMode === 'light'" aria-hidden="true"></i>
            <i class="fa-solid fa-sun" x-show="themeMode === 'dark'" x-cloak aria-hidden="true"></i>
          </span>
        </button>
        <button type="button" x-on:click="isSearch = true; $nextTick(() => $refs.headerSearch.focus())"
          class="{{ $iconButton }}" aria-label="Cari berita" aria-controls="pencarian-kepala"
          :aria-expanded="isSearch.toString()">
          <span class="inline-flex {{ $ciut }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
        </button>
      </div>

      {{-- Kotak cari menutupi bilah menu --}}
      <form id="pencarian-kepala" action="{{ route('search') }}" method="GET" role="search" x-show="isSearch" x-cloak
        x-transition.opacity.duration.200ms class="absolute inset-0 flex items-center gap-2 bg-kota pl-5 pr-2 lg:pr-3">
        <label for="header-search" class="sr-only">Cari berita</label>
        <i class="fa-solid fa-magnifying-glass text-white/70" aria-hidden="true"></i>
        <input x-ref="headerSearch" type="search" id="header-search" name="q" value="{{ request('q') }}" required
          placeholder="Ketik kata kunci lalu tekan Enter..."
          class="h-full min-w-0 flex-1 bg-transparent px-2 text-base text-white caret-white outline-none placeholder:text-white/60 focus-visible:outline-none">
        <button type="button" x-on:click="isSearch = false" class="{{ $iconButton }}" aria-label="Tutup pencarian">
          <i class="fa-solid fa-xmark text-xl" aria-hidden="true"></i>
        </button>
      </form>
    </div>
  </div>
</header>
