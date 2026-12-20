@props(['navLinks'])

@php
  $heading = 'mb-5 text-lg font-bold text-white';
  $link = 'mb-2.5 inline-flex text-sm font-medium text-white hover:underline';

  // Kolom Kategori hanya memuat menu utama (pilihan admin) supaya kaki tetap pendek walau kategorinya banyak.
  $kategori = $navLinks->where('in_menu', true);
  $kategori = $kategori->isEmpty() ? $navLinks->take(\App\Models\Category::BATAS_MENU) : $kategori;
@endphp

{{-- pb-[88px] di HP: ruang untuk menu bawah yang melayang (components/mobile-bar). --}}
<footer class="permukaan-gelap relative mt-[5px] bg-kota pb-[88px] lg:mt-[60px] lg:pb-0">
  {{-- Gelombang pemisah --}}
  <div class="pointer-events-none absolute inset-x-0 top-0 -scale-y-100 overflow-hidden" aria-hidden="true">
    <svg viewBox="0 0 1200 96.2" preserveAspectRatio="none" class="block h-[25px] w-full fill-white dark:fill-dark-primary">
      <path
        d="M0 96.2h1200V72.9l-50-8.9c-50-8.6-150-26.9-250-22.2C800 46.2 700 72.9 600 64 500 55.4 400 10.4 300 1.8 200-7.1 100 19.5 50 32.9L0 46.2v50z" />
    </svg>
  </div>

  <div
    class="mx-auto flex max-w-[1200px] flex-col gap-10 border-b border-white/20 px-5 pt-20 pb-10 md:flex-row md:flex-wrap lg:flex-nowrap">
    <div class="md:w-[47%] lg:w-[30%]">
      <img src="{{ asset('image/logo.svg') }}" alt="{{ config('app.name') }}" loading="lazy" width="476" height="86"
        class="mb-2.5 h-auto w-[180px]">
      <p class="text-sm text-white/90">
        Portal berita resmi Pemerintah Kota Kendari. Informasi langsung dari Pemkot: pengumuman, program, kebijakan,
        dan kegiatan pimpinan daerah.
      </p>
    </div>

    <div class="flex flex-col md:w-[47%] lg:w-[20%]">
      <h2 class="{{ $heading }}">Kategori</h2>
      @foreach ($kategori as $item)
        <a href="{{ $item->url() }}" class="{{ $link }}">{{ $item->name }}</a>
      @endforeach
    </div>

    <div class="flex flex-col md:w-[47%] lg:w-[20%]">
      <h2 class="{{ $heading }}">Tautan</h2>
      <a href="{{ route('home') }}" class="{{ $link }}">Beranda</a>
      <a href="{{ route('search') }}" class="{{ $link }}">Cari Berita</a>
      <a href="https://kendarikota.go.id" target="_blank" rel="noopener" class="{{ $link }} items-center gap-1.5">
        Portal Kota Kendari
        <i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i>
        <span class="sr-only">(buka di tab baru)</span>
      </a>
    </div>

    <div class="md:w-[47%] lg:w-[30%]">
      {{-- Akun resmi sebagai daftar: logo, nama aplikasi, nama akun; seluruh baris bisa ditekan. --}}
      <h2 class="mb-1.5 text-lg font-bold text-white">Ikuti Kami</h2>
      <p class="mb-4 text-sm text-white/90">Kabar terbaru dari Pemkot Kendari</p>
      <x-sosial ukuran="daftar" />
    </div>
  </div>

  {{-- Penghitung kunjungan Histats, disalin dari widget teks di kolom samping situs WordPress lama (ID dan gaya
       penghitung sama, jadi angkanya melanjutkan statistik lama). ID dari config services.histats; tampil di semua
       lingkungan (lokal juga), kosongkan HISTATS_ID untuk mematikan. ID dijadikan angka supaya aman disisipkan ke skrip. min-h-8 menahan tempat setinggi penghitungnya (kanvas 32px)
       selama skrip histats.com dimuat, supaya kaki halaman tidak bergeser; jaraknya pakai margin karena padding ikut
       terhitung dalam min-h. notranslate mencegah Google Translate mengubah isinya. --}}
  @php($histats = (int) config('services.histats.id'))
  @if ($histats > 0)
    <div id="histats_counter" class="notranslate mx-5 mt-5 flex min-h-8 justify-center" translate="no"></div>
    <script>
      var _Hasync = _Hasync || [];
      _Hasync.push(['Histats.start', '1,{{ $histats }},4,1039,200,30,00001000']);
      _Hasync.push(['Histats.fasi', '1']);
      _Hasync.push(['Histats.track_hits', '']);
      (function() {
        var hs = document.createElement('script');
        hs.async = true;
        hs.src = 'https://s10.histats.com/js15_as.js';
        (document.head || document.body).appendChild(hs);
      })();
    </script>
    <noscript><img src="https://sstatic1.histats.com/0.gif?{{ $histats }}&amp;101" alt="" width="1" height="1"></noscript>
  @endif

  <p class="p-5 text-center text-[13px] text-white/90">
    &#169; 2021-{{ now()->year }}
    <a href="https://diskominfo.kendarikota.go.id" target="_blank" rel="noopener" class="hover:underline">Dinas Komunikasi dan Informatika Kota Kendari</a>
    &bull; Hak cipta dilindungi
  </p>
</footer>
