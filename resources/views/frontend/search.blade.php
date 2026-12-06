{{-- Halaman hasil pencarian tidak perlu diindeks Google (noindex), tapi link di dalamnya tetap diikuti. --}}
<x-layouts.app :title="$q !== '' ? 'Hasil pencarian: ' . $q : 'Cari berita'" robots="noindex, follow"
  :canonical="route('search')">
  <x-kolom>
    <h1 class="mb-5 text-2xl leading-tight font-bold text-teks dark:text-gray-100">
      @if ($q !== '')
        Hasil pencarian: “{{ $q }}”
      @else
        Cari berita
      @endif
    </h1>

    <form action="{{ route('search') }}" method="GET" role="search" class="mb-5 flex gap-2">
      <label for="search-page-input" class="sr-only">Kata kunci</label>
      <input id="search-page-input" type="search" name="q" value="{{ $q }}" required placeholder="Ketik kata kunci..."
        class="block w-full min-w-0 rounded-[5px] border border-garis bg-white px-3 py-2.5 text-sm text-teks outline-none focus:border-aksi dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-200">
      <button type="submit"
        class="inline-flex shrink-0 items-center gap-2 rounded-[5px] bg-aksi px-5 text-sm font-bold text-white transition-colors duration-300 hover:bg-aksi-hover">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        Cari
      </button>
    </form>

    @if ($results)
      <p class="mb-5 text-xs text-teks-2 dark:text-gray-400">{{ $results->total() }} berita ditemukan.</p>
      <div class="grid gap-[30px] md:gap-5">
        @forelse ($results as $item)
          <x-berita.daftar :news="$item" />
        @empty
          <p class="text-sm text-teks-2 dark:text-gray-400">Tidak ada berita yang cocok dengan kata kunci tersebut. Coba kata
            kunci lain yang lebih umum.</p>
        @endforelse
      </div>
      {{ $results->onEachSide(1)->links('components.pagination') }}
    @endif

    <x-slot:sidebar>
      <x-berita.sidebar title="Terbaru" :posts="$latestNews" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
