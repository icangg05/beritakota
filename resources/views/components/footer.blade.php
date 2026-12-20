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

      {{-- Penghitung kunjungan Histats: ID situs sama dengan situs WordPress lama, jadi angkanya melanjutkan statistik
           lama (config services.histats; kosongkan HISTATS_ID untuk mematikan). Pelacak, angka, dan keadaannya diurus
           resources/js/kunjungan.js: kerangka berkilau selama memuat (.kerangka-kunjungan di app.css), angka menghitung
           naik saat siap, blok disembunyikan bila Histats gagal dimuat. Tanpa JavaScript blok tidak tampil. Seperti
           kotak Histats aslinya, blok menautkan ke halaman statistik Histats (tab baru). Ubin kaca sama dengan logo di
           daftar Ikuti Kami; batangnya bergoyang (.grafik-batang di app.css). --}}
      @php($histats = (int) config('services.histats.id'))
      @if ($histats > 0)
        <a x-data="kunjungan({{ $histats }})" hidden x-bind:hidden="status === 'gagal'"
          x-bind:aria-busy="status === 'memuat'" href="https://www.histats.com/viewstats/?sid={{ $histats }}&amp;ccid=1039"
          target="_blank" rel="noopener" class="group mt-6 inline-flex items-center gap-3 rounded-[6px]">
          <span class="keping-kaca flex size-10 shrink-0 items-end justify-center gap-[3px] rounded-[6px] pb-[9px]"
            aria-hidden="true">
            <span class="grafik-batang" style="--rendah: .45; --tinggi: .9; --lama: 1.1s"></span>
            <span class="grafik-batang" style="--rendah: .7; --tinggi: .35; --lama: 1.35s; --tunda: -.4s"></span>
            <span class="grafik-batang" style="--rendah: .3; --tinggi: 1; --lama: .95s; --tunda: -.2s"></span>
            <span class="grafik-batang" style="--rendah: .85; --tinggi: .5; --lama: 1.25s; --tunda: -.7s"></span>
          </span>
          <span class="leading-tight">
            {{-- Kerangka dan angka berbagi satu baris setinggi teks 1.25rem, jadi pergantiannya tidak menggeser apa pun. --}}
            <span class="notranslate block text-xl font-bold tracking-[-0.01em] text-white tabular-nums" translate="no"
              aria-hidden="true">
              <span x-show="status !== 'siap'" class="kerangka-kunjungan inline-block h-[0.8em] w-[6.5ch] rounded-[3px] align-[-0.05em]"></span>
              <span x-show="status === 'siap'" x-transition.opacity.duration.200ms x-text="tampil"></span>
            </span>
            <span class="mt-1 flex items-center gap-1.5 text-[13px] text-white/80">
              <span class="underline-offset-2 group-hover:underline">Total kunjungan</span>
              <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-white/70 transition-[translate,color] duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-white motion-reduce:transition-none rtl:group-hover:-translate-x-0.5"
                aria-hidden="true"></i>
              <span class="sr-only notranslate" translate="no" x-text="total === null ? ', sedang dimuat' : ': ' + akhir"></span>
              <span class="sr-only">&nbsp;(buka statistik Histats di tab baru)</span>
            </span>
          </span>
        </a>
        <noscript><img src="https://sstatic1.histats.com/0.gif?{{ $histats }}&amp;101" alt="" width="1" height="1"></noscript>
      @endif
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

  <p class="p-5 text-center text-[13px] text-white/90">
    &#169; 2021-{{ now()->year }}
    <a href="https://diskominfo.kendarikota.go.id" target="_blank" rel="noopener" class="hover:underline">Dinas Komunikasi dan Informatika Kota Kendari</a>
    &bull; Hak cipta dilindungi
  </p>
</footer>
