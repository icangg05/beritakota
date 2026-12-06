@props(['navLinks'])

@php
  $iconButton =
      'flex h-full items-center justify-center px-3 text-lg text-white/85 transition-colors duration-300 hover:bg-white/10 hover:text-white';
@endphp

{{-- Bilah kepala navy web kota (kota, #173454 seperti kdi-kendarikota); menu aktif berlatar navy lebih gelap bergaris
     bawah putih. Sama di kedua tema. --}}
<header class="permukaan-gelap sticky top-0 z-50 bg-kota shadow-kepala dark:shadow-black/60">
  <div class="relative mx-auto flex h-[55px] max-w-[1200px] items-center pl-5 pr-2 lg:pr-3">
    {{-- Logo --}}
    <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} - Beranda" class="mr-auto shrink-0">
      <img src="{{ asset('image/logo.svg') }}" alt="{{ config('app.name') }}" width="476" height="86"
        class="h-9 w-auto lg:h-10">
    </a>

    {{-- Menu kategori --}}
    <nav aria-label="Kategori" class="hidden h-full lg:block">
      <ul class="flex h-full">
        @foreach ($navLinks as $item)
          @php $current = request()->is('category/' . $item->slug); @endphp
          <li class="h-full">
            <a href="{{ $item->url() }}" @if ($current) aria-current="page" @endif
              @class([
                  'flex h-full items-center px-3 text-[15px] font-bold whitespace-nowrap transition-colors duration-300 xl:px-5 xl:text-base',
                  'bg-kota-tekan text-white shadow-[inset_0_-3px_0_#fff]' => $current,
                  'text-white/90 hover:bg-white/10 hover:text-white' => !$current,
              ])>
              {{ $item->name }}
            </a>
          </li>
        @endforeach
      </ul>
    </nav>

    {{-- Tema & cari --}}
    <div class="flex h-full items-center lg:ml-2">
      <button type="button" x-on:click="toggleTheme()" class="{{ $iconButton }}"
        :aria-label="themeMode === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'" aria-label="Ganti tema">
        <i class="fa-solid fa-moon" x-show="themeMode === 'light'" aria-hidden="true"></i>
        <i class="fa-solid fa-sun" x-show="themeMode === 'dark'" x-cloak aria-hidden="true"></i>
      </button>
      <button type="button" x-on:click="isSearch = true; $nextTick(() => $refs.headerSearch.focus())"
        class="{{ $iconButton }}" aria-label="Cari berita" aria-controls="pencarian-kepala"
        :aria-expanded="isSearch.toString()">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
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
</header>
