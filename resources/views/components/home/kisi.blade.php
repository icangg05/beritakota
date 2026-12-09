{{-- Blok kisi tiga kolom: kartu bergambar dengan judul di bawah, naik sedikit saat disorot.
     Judul blok dari kategori, atau dari title/url bila blok bukan satu kategori (mis. halaman 404).
     icon: ikon bilah judul (bawaan garis bertingkat; koran untuk "Berita Terbaru", api untuk "Terpopuler"). --}}
@props(['posts', 'category' => null, 'title' => null, 'url' => null, 'icon' => 'fa-solid fa-bars-staggered'])

@php
  $title ??= $category?->name;
  $url ??= $category?->url();
  $headingId = 'blok-' . ($category?->slug ?? str($title)->slug());
@endphp

<section class="mb-[30px]" aria-labelledby="{{ $headingId }}">
  <x-berita.judul-blok :title="$title" :url="$url" :id="$headingId" :icon="$icon" />

  <div class="grid grid-cols-2 gap-[15px] md:grid-cols-3">
    @foreach ($posts as $item)
      <article
        class="flex flex-col rounded-[5px] bg-white shadow-kartu transition-transform duration-500 hover:-translate-y-2 motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:bg-dark-secondary dark:shadow-none dark:ring-1 dark:ring-dark-garis">
        <a href="{{ $item->url() }}" tabindex="-1" aria-hidden="true" class="block">
          <img src="{{ $item->thumbUrl(480) }}" alt="{{ $item->title }}" loading="lazy"
            class="tepi-sampul aspect-[12/7] w-full rounded-t-[5px] bg-garis object-cover object-top dark:bg-dark-garis">
        </a>
        <h3 class="px-1.5 pt-2.5 pb-1.5 text-[15px] leading-[1.25] font-bold">
          <a href="{{ $item->url() }}"
            class="line-clamp-4 text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang">{{ $item->title }}</a>
        </h3>
        {{-- mt-auto: tanggal menempel di dasar kartu, sehingga sejajar di satu baris kisi walau panjang judul berbeda. --}}
        <p class="mt-auto px-1.5 pb-2.5 text-[10px] leading-tight text-teks-2 dark:text-gray-400">
          <x-berita.tanggal :news="$item" />
        </p>
      </article>
    @endforeach
  </div>
</section>
