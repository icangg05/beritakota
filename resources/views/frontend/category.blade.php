@php
  $page = $newsByCategory->currentPage();
  $canonical = $page > 1 ? $category->url() . '?page=' . $page : $category->url();
  $title = $category->judul() . ($page > 1 ? ' - Halaman ' . $page : '');
  $description = $category->deskripsi() . ($page > 1 ? ' Halaman ' . $page . '.' : '');
  // Kategori yang belum berisi berita tidak perlu diindeks.
  $robots = $newsByCategory->isEmpty() ? 'noindex, follow' : null;
  // Halaman 2 kembali ke alamat kategori tanpa ?page=1, sama dengan canonical halaman pertama.
  $prev = $page === 2 ? $category->url() : $newsByCategory->previousPageUrl();
@endphp

<x-layouts.app :title="$title" :description="$description" :canonical="$canonical" :robots="$robots" :prev="$prev"
  :next="$newsByCategory->nextPageUrl()"
  :feed="['title' => $category->judul(), 'url' => route('categories.feed', $category)]">
  <x-slot:head>
    @if ($newsByCategory->isNotEmpty())
      <x-json-ld :data="\App\Support\Seo::koleksi($category, $newsByCategory->items(), $canonical, $description)" />
    @endif
    <x-json-ld :data="\App\Support\Seo::remahRoti([['title' => $category->name]], $category->url())" />
  </x-slot:head>

  <x-kolom>
    <h1 class="mb-5 text-2xl leading-tight font-bold text-teks dark:text-gray-100">
      {{ $category->name }}
      @if ($page > 1)
        <span class="text-base font-semibold text-teks-2 dark:text-gray-400">&middot; Halaman {{ $page }}</span>
      @endif
    </h1>

    <div class="grid gap-[30px] md:gap-5">
      @forelse ($newsByCategory as $item)
        <x-berita.daftar :news="$item" :except="$category" position="object-top" />
      @empty
        <p class="text-sm text-teks-2 dark:text-gray-400">Belum ada berita di kategori ini.</p>
      @endforelse
    </div>

    {{ $newsByCategory->onEachSide(1)->links('components.pagination') }}

    <x-slot:sidebar>
      <x-berita.sidebar title="Terpopuler" icon="fa-solid fa-fire" :posts="$popularNews" position="object-top" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
