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

    @if ($results && $results->total() > 0)
      <p class="mb-5 text-xs text-teks-2 dark:text-gray-400">{{ $results->total() }} berita ditemukan.</p>
      <div class="grid gap-[30px] md:gap-5">
        @forelse ($results as $item)
          <x-berita.daftar :news="$item" position="object-top" />
        @empty
          {{-- Nomor halaman di luar jangkauan (?page= diketik sendiri). --}}
          <p class="text-sm text-teks-2 dark:text-gray-400">Halaman ini tidak berisi hasil. Kembali ke halaman pertama
            lewat tombol di bawah.</p>
        @endforelse
      </div>
      {{ $results->onEachSide(1)->links('components.pagination') }}
    @else
      {{-- Tanpa hasil, atau belum ada kata kunci: pemberitahuan dan kategori, lalu berita terpopuler supaya kolom isi
           tetap berisi berita (lihat x-berita.kosong). Tanpa kata kunci hanya deret kategorinya yang tampil. --}}
      <x-berita.kosong ikon="fa-solid fa-magnifying-glass"
        :judul="$results ? 'Tidak ada berita yang cocok dengan “' . $q . '”' : null" :kategori="$kategori"
        label-kategori="Telusuri per kategori" class="mb-[30px]">
        <p>Pencarian mencocokkan kata kunci persis seperti yang diketik, di judul dan isi berita.</p>
        <ul class="mt-1.5 list-disc space-y-0.5 ps-[1.15em] marker:text-aksi dark:marker:text-aksi-terang">
          <li>Pakai satu atau dua kata saja, misalnya nama kegiatan atau tempat.</li>
          <li>Periksa kembali ejaan kata kunci.</li>
        </ul>
      </x-berita.kosong>

      @if ($populer->isNotEmpty())
        <x-home.kisi title="Terpopuler" icon="fa-solid fa-fire" :posts="$populer" />
      @endif
    @endif

    <x-slot:sidebar>
      <x-berita.sidebar title="Terbaru" :posts="$latestNews" position="object-top" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
