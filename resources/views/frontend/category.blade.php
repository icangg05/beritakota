@php
  $page = $newsByCategory->currentPage();
  $canonical = $page > 1 ? $category->url() . '?page=' . $page : $category->url();
  $title = 'Berita ' . $category->name . ($page > 1 ? ' - Halaman ' . $page : '');
  $description = 'Kumpulan berita ' . $category->name . ' terbaru dari Kota Kendari.';
@endphp

<x-layouts.app :title="$title" :description="$description" :canonical="$canonical">
  <x-kolom>
    <h1 class="mb-5 text-2xl leading-tight font-bold text-teks dark:text-gray-100">
      {{ $category->name }}
      @if ($page > 1)
        <span class="text-base font-semibold text-teks-2 dark:text-gray-400">&middot; Halaman {{ $page }}</span>
      @endif
    </h1>

    <div class="grid gap-[30px] md:gap-5">
      @forelse ($newsByCategory as $item)
        <x-berita.daftar :news="$item" :except="$category" />
      @empty
        <p class="text-sm text-teks-2 dark:text-gray-400">Belum ada berita di kategori ini.</p>
      @endforelse
    </div>

    {{ $newsByCategory->onEachSide(1)->links('components.pagination') }}

    <x-slot:sidebar>
      <x-berita.sidebar title="Terpopuler" icon="fa-solid fa-fire" :posts="$popularNews" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
