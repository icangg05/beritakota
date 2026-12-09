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

    @if ($newsByCategory->isEmpty())
      {{-- Kategori yang belum berisi berita: pemberitahuan dan kategori lain, lalu berita terbaru supaya kolom isi
           tetap berisi berita (lihat x-berita.kosong). --}}
      <x-berita.kosong ikon="fa-solid fa-folder-open" :judul="'Belum ada berita di kategori ' . $category->name"
        :kategori="$kategoriLain" label-kategori="Kategori lain" class="mb-[30px]">
        <p>
          Berita kategori ini akan tampil di sini setelah diterbitkan.
          @if ($beritaTerbaru->isNotEmpty())
            Sementara itu, buka kategori lain atau baca berita terbaru di bawah.
          @endif
        </p>
      </x-berita.kosong>

      @if ($beritaTerbaru->isNotEmpty())
        <x-home.kisi title="Berita Terbaru" icon="fa-solid fa-newspaper" :url="route('home')" :posts="$beritaTerbaru" />
      @endif
    @else
      <div class="grid gap-[30px] md:gap-5">
        @foreach ($newsByCategory as $item)
          <x-berita.daftar :news="$item" :except="$category" position="object-top" />
        @endforeach
      </div>

      {{ $newsByCategory->onEachSide(1)->links('components.pagination') }}
    @endif

    <x-slot:sidebar>
      <x-banner jenis="samping" class="mx-5 -mt-5 mb-10 lg:mx-0" />
      <x-berita.sidebar title="Terpopuler" icon="fa-solid fa-fire" :posts="$popularNews" position="object-top" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
