{{-- Banner situs publik, diatur di /admin/banner (App\Models\Banner). Tidak merender apa pun bila banner jenis
     itu belum diisi atau tidak ditayangkan, jadi halaman tanpa banner tidak berubah.
     jenis: lebar (banner panjang di atas judul halaman berita) | samping (kotak di kolom samping beranda,
     kategori, dan berita); tempatnya didaftar di App\Support\TempatBanner.
     malas: false untuk banner di puncak halaman, supaya langsung dimuat.
     Kelas dan atribut di sini sengaja tanpa kata "iklan", "ads", atau "banner" (lihat Banner::FOLDER). --}}
@props(['jenis', 'malas' => true])

@php
  $banner = \App\Models\Banner::untuk($jenis);
@endphp

@if ($banner)
  <div {{ $attributes->class(['text-center']) }} data-spanduk="{{ $jenis }}">
    @if ($banner->labeled)
      <p class="mb-1.5 text-[10px] leading-none font-semibold tracking-[0.08em] text-teks-2 uppercase dark:text-gray-400">Iklan</p>
    @endif

    @if (filled($banner->url))
      {{-- Tautan berlabel iklan ke situs lain ditandai rel="sponsored" untuk mesin pencari. --}}
      <a href="{{ $banner->url }}" class="mx-auto block w-fit max-w-full rounded-[3px]"
        @if ($banner->tautanLuar()) target="_blank" rel="{{ $banner->labeled ? 'sponsored noopener' : 'noopener' }}" @endif>
        <x-banner.gambar :banner="$banner" :malas="$malas" />
      </a>
    @else
      <x-banner.gambar :banner="$banner" :malas="$malas" />
    @endif
  </div>
@endif
