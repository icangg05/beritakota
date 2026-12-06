<x-layouts.app title="Halaman tidak ditemukan" robots="noindex, follow">
  <div class="mx-auto max-w-[640px] px-5 py-20 text-center lg:py-28">
    <p class="text-6xl font-extrabold text-aksi lg:text-7xl dark:text-aksi-terang">404</p>
    <h1 class="mt-4 text-2xl font-bold text-teks dark:text-gray-100">Halaman tidak ditemukan</h1>
    <p class="mt-3 text-sm text-teks-2 dark:text-gray-400">
      Berita atau halaman yang Anda cari mungkin sudah dipindahkan atau dihapus.
    </p>
    <form action="{{ route('search') }}" method="GET" role="search" class="mt-8 flex gap-2">
      <label for="notfound-search" class="sr-only">Cari berita</label>
      <input id="notfound-search" type="search" name="q" required placeholder="Cari berita..."
        class="block w-full min-w-0 rounded-[5px] border border-garis bg-white px-3 py-2.5 text-sm text-teks outline-none focus:border-aksi dark:border-dark-garis dark:bg-dark-secondary dark:text-gray-200">
      <button type="submit"
        class="shrink-0 rounded-[5px] bg-aksi px-5 text-sm font-bold text-white transition-colors duration-300 hover:bg-aksi-hover">Cari</button>
    </form>
    <a href="{{ route('home') }}"
      class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-aksi hover:underline dark:text-aksi-terang">
      <i class="fa-solid fa-angle-left" aria-hidden="true"></i>
      Kembali ke beranda
    </a>
  </div>
</x-layouts.app>
