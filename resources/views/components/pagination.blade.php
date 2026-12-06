{{--
  Paginasi ringkas daftar berita (kategori, pencarian). Struktur mengikuti sppd-update:

      Menampilkan 11–20 dari 445 berita          [←] [2] [→]   Halaman [ 2 ] dari 45

  Sengaja tanpa deretan nomor halaman (hanya panah + halaman aktif). Kolom "Halaman" bisa diketik lalu
  Enter (atau keluar dari kolom) untuk lompat; angka di luar rentang dijepit ke 1..terakhir.
  Pakai: {{ $data->links('components.pagination') }}
--}}
@if ($paginator->hasPages())
  @php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();

    // URL halaman ke-n dibentuk dari templat (query string seperti ?q= ikut terbawa).
    $pagePlaceholder = 987654321;
    $urlTemplate = str_replace((string) $pagePlaceholder, '__PAGE__', $paginator->url($pagePlaceholder));

    // Panah berbingkai agar jelas terbaca sebagai tombol.
    $arrowBase = 'inline-flex size-9 shrink-0 items-center justify-center rounded-[3px] border transition duration-300';
    $arrow = $arrowBase . ' border-garis bg-white text-teks hover:border-aksi hover:text-aksi active:scale-95 dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-300 dark:hover:border-aksi-terang dark:hover:text-aksi-terang';
    $arrowDisabled = $arrowBase . ' cursor-not-allowed border-garis bg-bilah text-teks-2/35 dark:border-dark-garis dark:bg-dark-primary dark:text-gray-600';
  @endphp

  <nav aria-label="Navigasi halaman" class="mt-10 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
    {{-- Ringkasan (mulai sm) --}}
    <p class="hidden text-sm text-teks-2 sm:block dark:text-gray-400">
      Menampilkan
      <span class="font-semibold tabular-nums text-teks dark:text-gray-200">{{ number_format($paginator->firstItem() ?? 0, 0, ',', '.') }}–{{ number_format($paginator->lastItem() ?? 0, 0, ',', '.') }}</span>
      dari
      <span class="font-semibold tabular-nums text-teks dark:text-gray-200">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
      berita
    </p>

    <div class="flex w-full items-center justify-between gap-4 sm:ml-auto sm:w-auto sm:justify-end">
      <div class="flex items-center gap-1">
        {{-- Halaman sebelumnya --}}
        @if ($paginator->onFirstPage())
          <span aria-disabled="true" aria-label="Halaman sebelumnya" class="{{ $arrowDisabled }}">
            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
          </span>
        @else
          <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $arrow }}">
            <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
          </a>
        @endif

        {{-- Halaman aktif --}}
        <span aria-current="page"
          class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center rounded-[3px] bg-aksi px-2 text-sm font-bold tabular-nums text-white">{{ $currentPage }}</span>

        {{-- Halaman berikutnya --}}
        @if ($paginator->hasMorePages())
          <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $arrow }}">
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
          </a>
        @else
          <span aria-disabled="true" aria-label="Halaman berikutnya" class="{{ $arrowDisabled }}">
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
          </span>
        @endif
      </div>

      {{-- Lompat ke halaman --}}
      <div
        x-data="{
            current: {{ $currentPage }},
            last: {{ $lastPage }},
            resolve(el) {
                let page = parseInt(el.value, 10);
                if (isNaN(page)) { el.value = this.current; return null; }
                page = Math.min(Math.max(page, 1), this.last);
                el.value = page;
                return page === this.current ? null : page;
            },
        }"
        class="flex items-center gap-2 text-sm text-teks-2 dark:text-gray-400">
        {{-- Label membungkus isian (tanpa id) supaya aman bila paginasi tampil dua kali di satu halaman. --}}
        <label class="flex items-center gap-2">
          Halaman
          <input type="number" inputmode="numeric" min="1" max="{{ $lastPage }}" value="{{ $currentPage }}"
            x-on:focus="$el.select()" x-on:keydown.enter.prevent="$el.blur()"
            x-on:change="const target = resolve($el); if (target) { window.location.href = {{ \Illuminate\Support\Js::from($urlTemplate) }}.replace('__PAGE__', target); }"
            class="h-9 w-14 rounded-[3px] border border-garis bg-white px-1.5 text-center text-sm font-semibold tabular-nums text-teks transition [appearance:textfield] focus:border-aksi focus:ring-2 focus:ring-aksi/25 focus-visible:outline-none dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-200 dark:focus:border-aksi-terang [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
        </label>
        <span>dari <span class="font-semibold tabular-nums text-teks dark:text-gray-200">{{ number_format($lastPage, 0, ',', '.') }}</span></span>
      </div>
    </div>
  </nav>
@endif
