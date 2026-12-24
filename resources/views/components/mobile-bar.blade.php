{{--
  Menu bawah HP: pil kaca melayang (navy tembus pandang + blur latar) berisi empat butir ikon dan label, dengan
  tombol cari bulat terpisah di kanan (mengikuti gambar referensi pengguna, 8 Des 2026). Butir halaman yang sedang
  dibuka bersorot pil lebih terang. Tombol cari membuka kotak cari di kepala lengket dan berganti jadi tombol tutup
  selama kotak itu terbuka.
--}}
@props(['navLinks', 'judulHalaman' => null])

@php
  $berita = $navLinks->firstWhere('slug', 'berita');

  // Bagikan: teksnya sama dengan tombol WhatsApp di bawah judul berita, "*Judul* | Baca selengkapnya: alamat"
  // (teks_bagikan). Di halaman berita kliknya ikut menambah angka "Dibagikan" lewat data-share-url
  // (resources/js/app.js initPostStats). Halaman lain memakai judul halamannya (dari layout) dan alamatnya.
  $pos = request()->routeIs('posts.show') ? request()->route('post') : null;
  $pos = $pos instanceof \App\Models\Post ? $pos : null;
  $shareText = rawurlencode(
      $pos
          ? teks_bagikan($pos->title, $pos->url(), true)
          : teks_bagikan($judulHalaman ?: config('app.name'), url()->current(), true),
  );
  $shareUrl = $pos ? route('posts.share', $pos) : null;

  // Yang bersorot: Beranda, Berita (kategori "berita"), atau Kategori untuk kategori lain.
  $diBeranda = request()->routeIs('home');
  $diBerita = $berita !== null && request()->is('category/' . $berita->slug);
  $diKategori = request()->is('category/*') && !$diBerita;

  // Navy 80% supaya label putih tetap terbaca (minimal 4,5:1) walau di belakangnya halaman putih; peramban tanpa
  // backdrop-filter mendapat navy hampir pekat.
  $kaca =
      'border border-white/15 bg-kota/95 shadow-bilah-bawah backdrop-blur-2xl backdrop-saturate-150 supports-[backdrop-filter:blur(0)]:bg-kota/80';
  $item =
      'flex h-12 min-w-0 flex-1 flex-col items-center justify-center gap-1 rounded-full px-1 text-[11px] leading-none font-semibold -outline-offset-2 transition-colors duration-300 active:bg-white/15';
  $diam = 'text-white/85 hover:text-white';
  $aktif = 'bg-white/[0.14] text-white shadow-[inset_0_0_0_1px_rgb(255_255_255/0.25)]';
@endphp

<nav aria-label="Menu bawah"
  class="permukaan-gelap pointer-events-none fixed inset-x-0 bottom-0 z-40 flex justify-center px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
  <div class="pointer-events-auto flex w-full max-w-[440px] items-center gap-2">
    <div class="{{ $kaca }} flex min-w-0 flex-1 rounded-full p-[5px]">
      <a href="{{ route('home') }}" @if ($diBeranda) aria-current="page" @endif
        @class([$item, $aktif => $diBeranda, $diam => !$diBeranda])>
        <i class="fa-solid fa-house text-lg" aria-hidden="true"></i>
        <span class="max-w-full truncate">Beranda</span>
      </a>
      <a href="{{ $berita ? $berita->url() : route('home') }}" @if ($diBerita) aria-current="page" @endif
        @class([$item, $aktif => $diBerita, $diam => !$diBerita])>
        <i class="fa-solid fa-newspaper text-lg" aria-hidden="true"></i>
        <span class="max-w-full truncate">Berita</span>
      </a>
      <button type="button" x-on:click="isNavMobile = true" :aria-expanded="isNavMobile.toString()"
        @class([$item, $aktif => $diKategori, $diam => !$diKategori])>
        <i class="fa-solid fa-layer-group text-lg" aria-hidden="true"></i>
        <span class="max-w-full truncate">Kategori</span>
      </button>
      <a href="https://wa.me/?text={{ $shareText }}" target="_blank" rel="noopener"
        @if ($shareUrl) data-share-url="{{ $shareUrl }}" @endif
        aria-label="Bagikan {{ $pos ? 'berita' : 'halaman' }} ini ke WhatsApp" class="{{ $item }} {{ $diam }}">
        <i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i>
        <span class="max-w-full truncate">Bagikan</span>
      </a>
    </div>

    {{-- Cari: membuka kotak cari di kepala; selama terbuka ikonnya berganti silang dan tombol ini menutupnya. --}}
    <button type="button"
      x-on:click="isSearch ? (isSearch = false) : (isSearch = true, $nextTick(() => $refs.headerSearch.focus()))"
      aria-label="Cari berita" :aria-label="isSearch ? 'Tutup pencarian' : 'Cari berita'"
      aria-controls="pencarian-kepala" :aria-expanded="isSearch.toString()"
      class="{{ $kaca }} flex size-[60px] shrink-0 items-center justify-center rounded-full text-xl text-white/90 -outline-offset-2 transition-colors duration-300 hover:text-white active:bg-kota-tekan/80">
      <i class="fa-solid fa-magnifying-glass" x-show="!isSearch" aria-hidden="true"></i>
      <i class="fa-solid fa-xmark text-[22px]" x-show="isSearch" x-cloak aria-hidden="true"></i>
    </button>
  </div>
</nav>
