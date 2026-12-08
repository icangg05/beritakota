@props(['navLinks'])

@php
  // Urutan dari panel admin: kategori menu utama dulu, lalu sisanya dalam dua kolom yang lebih rapat.
  [$utama, $lainnya] = $navLinks->partition('in_menu');
@endphp

<div class="lg:hidden" x-data="mobileSearch('{{ route('search.suggest') }}')">
  {{-- Lapisan gelap --}}
  <div x-show="isNavMobile" x-cloak x-on:click="isNavMobile = false" x-transition.opacity.duration.300ms
    class="fixed inset-0 z-[60] bg-black/40"></div>

  {{-- Menu geser --}}
  <nav aria-label="Menu kategori" x-show="isNavMobile" x-cloak
    x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full"
    x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-200 ease-in"
    x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
    class="fixed inset-y-0 left-0 z-[70] flex w-[85%] max-w-[300px] flex-col overflow-y-auto bg-white dark:bg-dark-primary">

    <div class="flex h-[55px] shrink-0 items-center justify-between border-b border-garis pl-5 pr-2 dark:border-dark-garis">
      <a href="{{ route('home') }}" aria-label="{{ config('app.name') }} - Beranda">
        <img src="{{ asset('image/logo-hitam.svg') }}" alt="{{ config('app.name') }}" width="476" height="86"
          class="h-8 w-auto dark:hidden">
        <img src="{{ asset('image/logo.svg') }}" alt="{{ config('app.name') }}" width="476" height="86"
          class="hidden h-8 w-auto dark:block">
      </a>
      <button type="button" x-on:click="isNavMobile = false" aria-label="Tutup menu"
        class="flex size-11 items-center justify-center text-xl text-teks dark:text-gray-300">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>

    {{-- Cari (saran instan) --}}
    <form action="{{ route('search') }}" method="GET" role="search" class="px-5 pt-5">
      <label for="mobile-search" class="sr-only">Cari berita</label>
      <div class="relative">
        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-teks-2 dark:text-gray-400"
          aria-hidden="true"></i>
        <input x-model="q" x-on:input.debounce.400ms="search()" type="search" id="mobile-search" name="q"
          autocomplete="off" required placeholder="Cari berita..."
          class="block w-full rounded-[5px] border border-garis bg-white py-2.5 pr-3 pl-9 text-sm text-teks outline-none focus:border-aksi dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-200">
      </div>
    </form>

    <template x-if="q.trim().length >= 2">
      <div class="flex flex-col gap-3 px-5 pt-4">
        <p x-show="loading" class="text-xs text-teks-2 dark:text-gray-400">Mencari...</p>
        <p x-show="!loading && results.length === 0" class="text-xs text-teks-2 dark:text-gray-400">
          Berita tidak ditemukan.
        </p>
        <template x-for="item in results" :key="item.url">
          <div class="border-b border-garis pb-2.5 dark:border-dark-garis">
            <a :href="item.url" x-text="item.title"
              class="mb-1 block text-sm font-bold leading-tight text-teks-2 hover:text-aksi dark:text-gray-200"></a>
            <p class="text-[10px] text-teks-2 dark:text-gray-400" x-text="item.date"></p>
          </div>
        </template>
        <a x-show="results.length > 0" :href="moreUrl"
          class="rounded-[5px] bg-aksi px-4 py-2 text-center text-[13px] font-bold text-white hover:bg-aksi-hover">
          Lihat semua hasil
        </a>
      </div>
    </template>

    <ul x-show="q.trim().length < 2" class="px-5 pt-3">
      <li>
        <a href="{{ route('home') }}"
          class="block border-b border-garis py-3 text-base font-bold text-teks hover:text-aksi dark:border-dark-garis dark:text-gray-200">Beranda</a>
      </li>
      @foreach ($utama as $item)
        <li>
          <a href="{{ $item->url() }}"
            class="block border-b border-garis py-3 text-base font-bold text-teks hover:text-aksi dark:border-dark-garis dark:text-gray-200">{{ $item->name }}</a>
        </li>
      @endforeach
    </ul>

    @if ($lainnya->isNotEmpty())
      <div x-show="q.trim().length < 2" class="px-5 pt-5">
        <h2 class="text-xs font-bold text-teks-2 dark:text-gray-400">
          {{ $utama->isEmpty() ? 'Kategori' : 'Kategori lainnya' }}
        </h2>
        <ul class="grid grid-cols-2 gap-x-4">
          @foreach ($lainnya as $item)
            <li>
              <a href="{{ $item->url() }}"
                class="block h-full border-b border-garis py-2.5 text-sm leading-snug font-semibold text-teks hover:text-aksi dark:border-dark-garis dark:text-gray-200">{{ $item->name }}</a>
            </li>
          @endforeach
        </ul>
      </div>
    @endif

    <p class="mt-auto px-5 pt-8 pb-6 text-[11px] text-teks-2 dark:text-gray-400">
      &#169; 2021-{{ now()->year }} <a href="https://diskominfo.kendarikota.go.id" target="_blank" rel="noopener" class="hover:underline">Dinas Komunikasi dan Informatika Kota Kendari</a>
    </p>
  </nav>
</div>
