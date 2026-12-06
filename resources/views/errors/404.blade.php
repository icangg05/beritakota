@php
  // Berita terbaru sebagai jalan keluar: pengunjung yang tersesat tetap disodori isi portal.
  $terbaru = \App\Models\Post::query()->latestFirst()->take(3)->get(['id', 'title', 'slug', 'image', 'created_at']);
@endphp

<x-layouts.app title="Halaman tidak ditemukan" robots="noindex, follow">
  <x-galat kode="404" judul="Halaman tidak ditemukan"
    pesan="Berita atau halaman yang Anda cari mungkin sudah dipindahkan atau dihapus. Coba cari dengan kata kunci lain.">
    <form action="{{ route('search') }}" method="GET" role="search" class="mx-auto mt-8 flex max-w-[480px] gap-2">
      <label for="notfound-search" class="sr-only">Cari berita</label>
      <input id="notfound-search" type="search" name="q" required placeholder="Cari berita..."
        class="block min-h-11 w-full min-w-0 rounded-[3px] border border-garis bg-white px-3 text-sm text-teks outline-none focus:border-aksi dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-200">
      <button type="submit"
        class="inline-flex shrink-0 items-center gap-2 rounded-[3px] bg-aksi px-5 text-sm font-bold text-white transition-colors duration-300 hover:bg-aksi-hover">
        <i class="fa-solid fa-magnifying-glass text-[0.9em]" aria-hidden="true"></i>
        Cari
      </button>
    </form>

    <x-slot:aksi>
      <x-galat.tombol :href="route('home')" ikon="fa-solid fa-house">Kembali ke beranda</x-galat.tombol>
    </x-slot:aksi>
  </x-galat>

  @if ($terbaru->isNotEmpty())
    <div class="mx-auto max-w-[1200px] px-5">
      <x-home.kisi title="Berita Terbaru" :url="route('home')" :posts="$terbaru" />
    </div>
  @endif
</x-layouts.app>
