@props(['navLinks'])

@php
  $item = 'flex w-1/4 flex-col items-center justify-center gap-1 p-2.5 text-[11px] font-semibold text-teks dark:text-gray-300';
  $shareText = rawurlencode(url()->current());
  $berita = $navLinks->firstWhere('slug', 'berita');
@endphp

<nav aria-label="Menu bawah"
  class="fixed inset-x-0 bottom-0 z-40 flex bg-white shadow-bilah-bawah lg:hidden dark:bg-dark-secondary">
  <a href="{{ route('home') }}" class="{{ $item }}" @if (request()->routeIs('home')) aria-current="page" @endif>
    <i class="fa-solid fa-house text-xl text-teks dark:text-gray-200" aria-hidden="true"></i>
    Beranda
  </a>
  <a href="{{ $berita ? $berita->url() : route('home') }}" class="{{ $item }}">
    <i class="fa-solid fa-newspaper text-xl text-aksi dark:text-aksi-terang" aria-hidden="true"></i>
    Berita
  </a>
  <button type="button" x-on:click="isNavMobile = true" class="{{ $item }}" :aria-expanded="isNavMobile.toString()">
    <i class="fa-solid fa-layer-group text-xl text-[#f28322]" aria-hidden="true"></i>
    Kategori
  </button>
  <a href="https://wa.me/?text={{ $shareText }}" target="_blank" rel="noopener" class="{{ $item }}"
    aria-label="Bagikan halaman ini ke WhatsApp">
    <i class="fa-brands fa-whatsapp text-xl text-[#09d665]" aria-hidden="true"></i>
    Bagikan
  </a>
</nav>
