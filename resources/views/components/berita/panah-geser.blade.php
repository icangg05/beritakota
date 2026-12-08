{{-- Sepasang tombol geser carousel (Terpopuler di beranda, Berita Terkait di halaman berita): kotak 36px putih
     bertepi dan berpanah `aksi` supaya tidak menyatu dengan latar putih halaman, terisi `aksi` saat disorot (senada
     dengan keping "Ikuti" di components/sosial). Swiper mematikan tombol di ujung carousel yang tidak berputar
     (disabled: abu `bilah` berpanah pudar) dan menyembunyikannya bila semua kartu sudah tampil (swiper-button-lock).
     Dipasang di dalam [data-carousel-wrap] (resources/js/app.js initCarousels). --}}
@php
  $tombol =
      'group inline-flex size-9 shrink-0 items-center justify-center rounded-[3px] border border-aksi bg-white text-xs text-aksi transition duration-300 hover:bg-aksi hover:text-white active:scale-95 disabled:cursor-not-allowed disabled:border-garis disabled:bg-bilah disabled:text-teks-2/35 disabled:active:scale-100 dark:border-aksi-terang dark:bg-dark-primary dark:text-aksi-terang dark:hover:bg-aksi-terang dark:hover:text-dark-latar dark:disabled:border-dark-garis dark:disabled:bg-dark-primary dark:disabled:text-gray-600 [&.swiper-button-lock]:hidden';
  $ikon = 'transition-transform duration-300 group-disabled:translate-x-0 motion-reduce:transition-none';
@endphp

<div {{ $attributes->class(['flex shrink-0 gap-1']) }}>
  <button type="button" data-carousel-prev aria-label="Geser ke kiri" class="{{ $tombol }}">
    <i class="fa-solid fa-arrow-left {{ $ikon }} group-hover:-translate-x-0.5" aria-hidden="true"></i>
  </button>
  <button type="button" data-carousel-next aria-label="Geser ke kanan" class="{{ $tombol }}">
    <i class="fa-solid fa-arrow-right {{ $ikon }} group-hover:translate-x-0.5" aria-hidden="true"></i>
  </button>
</div>
