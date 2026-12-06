{{-- Satu baris arsip (kategori, pencarian): gambar kiri, judul, penulis, tanggal, kategori, ringkasan. --}}
@props(['news', 'except' => null])

@php
  $categories = $except ? $news->categories->where('id', '!=', $except->id) : $news->categories;
@endphp

<article class="flex flex-col gap-2.5 md:flex-row md:gap-5">
  <a href="{{ $news->url() }}" tabindex="-1" aria-hidden="true" class="shrink-0 self-start md:w-[40%] max-md:w-full">
    <img src="{{ $news->thumbUrl(640) }}" alt="{{ $news->title }}" loading="lazy"
      class="aspect-[12/7] w-full rounded-[7px] bg-garis object-cover dark:bg-dark-garis">
  </a>
  <div class="min-w-0 flex-1">
    <h2 class="mb-[5px] text-xl leading-[1.25] font-bold">
      <a href="{{ $news->url() }}"
        class="text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang">{{ $news->title }}</a>
    </h2>
    <p class="mb-[5px] flex flex-wrap items-center gap-x-1.5 text-xs text-teks-2 dark:text-gray-400">
      <span class="inline-flex items-center gap-1.5">
        Oleh {{ $news->authorName() }}
        <i class="fa-solid fa-circle-check text-verif" aria-hidden="true"></i>
      </span>
      <span aria-hidden="true">&mdash;</span>
      <x-berita.tanggal :news="$news" :icon="false" />
      @foreach ($categories as $category)
        <x-berita.lencana :category="$category" class="ml-1" />
      @endforeach
    </p>
    <p class="text-[13px] text-teks-2 dark:text-gray-300">{{ $news->excerpt(30) }}</p>
  </div>
</article>
