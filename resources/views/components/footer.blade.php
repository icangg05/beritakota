@props(['navLinks'])

@php
  $heading = 'mb-5 text-lg font-bold text-white';
  $link = 'mb-2.5 inline-flex text-sm font-medium text-white hover:underline';

  // Kolom Kategori hanya memuat menu utama (pilihan admin) supaya kaki tetap pendek walau kategorinya banyak.
  $kategori = $navLinks->where('in_menu', true);
  $kategori = $kategori->isEmpty() ? $navLinks->take(\App\Models\Category::BATAS_MENU) : $kategori;
@endphp

<footer class="permukaan-gelap relative mt-[5px] bg-kota pb-[60px] lg:mt-[60px] lg:pb-0">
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
      <h2 class="{{ $heading }}">Ikuti Kami</h2>
      <div class="rounded-[5px] border border-white/25 px-2 py-3">
        <div class="mb-5 flex items-center justify-center gap-2.5">
          <i class="fa-solid fa-share-nodes text-[44px] text-white" aria-hidden="true"></i>
          <div>
            <p class="mb-1 text-base font-semibold text-white">Ikuti Media Sosial Kami</p>
            <p class="text-[13px] font-medium text-white/90">Kabar terbaru dari Pemkot Kendari</p>
          </div>
        </div>
        <x-sosial ukuran="besar" />
      </div>
    </div>
  </div>

  <p class="p-5 text-center text-[13px] text-white/90">
    &#169; 2021-{{ now()->year }}
    <a href="https://diskominfo.kendarikota.go.id" target="_blank" rel="noopener" class="hover:underline">Dinas Komunikasi dan Informatika Kota Kendari</a>
    &bull; Hak cipta dilindungi
  </p>
</footer>
