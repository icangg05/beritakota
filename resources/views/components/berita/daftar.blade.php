{{-- Satu baris arsip (kategori, pencarian): gambar kiri, judul, penulis, tanggal, kategori, ringkasan.
     position: titik potong sampul (object-center bawaan; object-top di halaman kategori dan pencarian).
     Mulai md (sampul di kiri) ringkasan berakhir tepat di tepi bawah sampul: kolom teks setinggi sampul, judul dan
     meta menempel di atas, ringkasan menempel di bawah, dan initRingkasan (resources/js/app.js) menghitung jumlah
     barisnya dari sisa tinggi (data-ringkas*). Ringkasan sengaja dikirim panjang supaya cukup untuk mengisi sisa itu;
     di HP (sampul di atas) dan tanpa JavaScript berlaku batas 3 baris dari CSS.
     wrap-anywhere: ringkasan bisa memuat tautan panjang tanpa spasi (mis. Google Drive di pengumuman); tanpa itu
     kolom grid di HP melebar mengikuti tautannya dan halaman bisa digeser ke samping. --}}
@props(['news', 'except' => null, 'position' => 'object-center'])

@php
  $categories = $except ? $news->categories->where('id', '!=', $except->id) : $news->categories;
@endphp

<article data-ringkas class="flex flex-col gap-2.5 md:flex-row md:gap-5">
  <a href="{{ $news->url() }}" tabindex="-1" aria-hidden="true" class="shrink-0 self-start md:w-[40%] max-md:w-full">
    <img src="{{ $news->thumbUrl(640) }}" alt="{{ $news->title }}" loading="lazy" data-ringkas-sampul
      class="tepi-sampul {{ $position }} aspect-[12/7] w-full rounded-[7px] bg-garis object-cover dark:bg-dark-garis">
  </a>
  <div class="flex min-w-0 flex-1 flex-col gap-[5px] md:justify-between">
    <div>
      <h2 class="mb-[5px] text-xl leading-[1.25] font-bold">
        <a href="{{ $news->url() }}"
          class="line-clamp-4 wrap-anywhere text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang">{{ $news->title }}</a>
      </h2>
      <p class="flex flex-wrap items-center gap-x-1.5 text-xs text-teks-2 dark:text-gray-400">
        <span class="inline-flex items-center gap-1.5">
          Oleh {{ $news->authorName() }}
          <i class="fa-solid fa-circle-check text-verif" aria-hidden="true"></i>
        </span>
        <span class="opacity-60" aria-hidden="true">&bull;</span>
        <x-berita.tanggal :news="$news" :icon="false" />
        @foreach ($categories as $category)
          <x-berita.lencana :category="$category" class="ml-1" />
        @endforeach
      </p>
    </div>
    <p data-ringkas-isi class="line-clamp-3 text-[13px] leading-[1.5] wrap-anywhere text-teks-2 dark:text-gray-300">{{ $news->excerpt(110) }}</p>
  </div>
</article>
