@props(['navLinks'])

@php
  $socials = [
      ['label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f', 'url' => 'https://www.facebook.com/kendarikota.goideme/', 'bg' => 'bg-[#1877f2]'],
      ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram', 'url' => 'https://www.instagram.com/kendarikota/', 'bg' => 'bg-[#f00074]'],
      ['label' => 'YouTube', 'icon' => 'fa-brands fa-youtube', 'url' => 'https://www.youtube.com/channel/UCFytYxv0Xw4WnDTQUKfRQCg', 'bg' => 'bg-[#e60022]'],
  ];
  $heading = 'mb-5 text-lg font-bold text-white';
  $link = 'mb-2.5 inline-flex text-sm font-medium text-white hover:underline';
@endphp

<footer class="relative mt-[5px] bg-kaki pb-[60px] lg:mt-[60px] lg:pb-0">
  {{-- Gelombang pemisah --}}
  <div class="pointer-events-none absolute inset-x-0 top-0 -scale-y-100 overflow-hidden" aria-hidden="true">
    <svg viewBox="0 0 1200 96.2" preserveAspectRatio="none" class="block h-[25px] w-full fill-white dark:fill-dark-primary">
      <path
        d="M0 96.2h1200V72.9l-50-8.9c-50-8.6-150-26.9-250-22.2C800 46.2 700 72.9 600 64 500 55.4 400 10.4 300 1.8 200-7.1 100 19.5 50 32.9L0 46.2v50z" />
    </svg>
  </div>

  <div
    class="mx-auto flex max-w-[1200px] flex-col gap-10 border-b border-garis/50 px-5 pt-20 pb-10 md:flex-row md:flex-wrap lg:flex-nowrap">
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
      @foreach ($navLinks as $item)
        <a href="{{ $item->url() }}" class="{{ $link }}">{{ $item->name }}</a>
      @endforeach
    </div>

    <div class="flex flex-col md:w-[47%] lg:w-[20%]">
      <h2 class="{{ $heading }}">Tautan</h2>
      <a href="{{ route('home') }}" class="{{ $link }}">Beranda</a>
      <a href="{{ route('search') }}" class="{{ $link }}">Cari Berita</a>
      <a href="{{ route('sitemap') }}" class="{{ $link }}">Peta Situs</a>
    </div>

    <div class="md:w-[47%] lg:w-[30%]">
      <h2 class="{{ $heading }}">Ikuti Kami</h2>
      <div class="rounded-[5px] border border-[#575757] px-2 py-3">
        <div class="mb-5 flex items-center justify-center gap-2.5">
          <i class="fa-solid fa-share-nodes text-[44px] text-white" aria-hidden="true"></i>
          <div>
            <p class="mb-1 text-base font-semibold text-white">Ikuti Media Sosial Kami</p>
            <p class="text-[13px] font-medium text-white/90">Kabar terbaru dari Pemkot Kendari</p>
          </div>
        </div>
        <div class="flex flex-wrap justify-center gap-2.5">
          @foreach ($socials as $social)
            <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"
              class="{{ $social['bg'] }} flex size-[37px] items-center justify-center rounded-[4px] text-[20px] text-white transition-opacity duration-300 hover:opacity-85">
              <i class="{{ $social['icon'] }}" aria-hidden="true"></i>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <p class="p-5 text-center text-[13px] text-white/90">
    &#169; 2021-{{ now()->year }}
    <a href="{{ route('home') }}" class="hover:underline">Dinas Komunikasi dan Informatika Kota Kendari</a>
    &bull; Hak cipta dilindungi
  </p>
</footer>
