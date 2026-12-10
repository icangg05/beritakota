{{-- Blok satu besar + empat kecil: berita utama dengan ringkasan, lalu daftar di kanan.
     Selama daftar berada di kanan, ringkasan berita utama berakhir paling bawah sejajar tepi bawah sampul terakhir
     daftar itu: initRingkasan (resources/js/app.js) menghitung jumlah barisnya (data-ringkas-acuan = id daftar).
     Di HP (daftar di bawah) ringkasan tampil utuh; tanpa JavaScript berlaku batas 4 baris dari CSS. --}}
@props(['category', 'posts'])

@php
  $lead = $posts->first();
  $rest = $posts->slice(1);
  $headingId = 'blok-' . $category->slug;
@endphp

<section class="mb-[30px]" aria-labelledby="{{ $headingId }}">
  <x-berita.judul-blok :title="$category->name" :url="$category->url()" :id="$headingId" />

  <div class="grid gap-[30px] md:grid-cols-2 md:gap-4">
    <article @if ($rest->isNotEmpty()) data-ringkas data-ringkas-acuan="{{ $headingId }}-daftar" @endif>
      <a href="{{ $lead->url() }}" tabindex="-1" aria-hidden="true" class="block">
        <img src="{{ $lead->thumbUrl(960) }}" alt="{{ $lead->title }}" loading="lazy"
          class="tepi-sampul aspect-[12/7] w-full rounded-[5px] bg-garis object-cover object-top dark:bg-dark-garis">
      </a>
      <h3 class="mt-3 mb-1.5 text-lg leading-[1.25] font-bold">
        <a href="{{ $lead->url() }}"
          class="line-clamp-4 text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang">{{ $lead->title }}</a>
      </h3>
      <p class="mb-[5px] flex flex-wrap items-center gap-x-1.5 text-xs text-teks-2 dark:text-gray-400">
        <span class="inline-flex items-center gap-1.5">
          {{ $lead->authorName() }}
          <i class="fa-solid fa-circle-check text-verif" aria-hidden="true"></i>
        </span>
        <span class="opacity-60" aria-hidden="true">&bull;</span>
        <x-berita.tanggal :news="$lead" :icon="false" />
      </p>
      <p data-ringkas-isi class="text-[13px] leading-[1.5] wrap-anywhere text-teks-2 md:line-clamp-4 dark:text-gray-300">{{ $lead->excerpt(40) }}</p>
    </article>

    @if ($rest->isNotEmpty())
      <div id="{{ $headingId }}-daftar" class="grid content-start gap-3">
        @foreach ($rest as $item)
          <x-berita.baris :news="$item" radius="rounded-[5px]" />
        @endforeach
      </div>
    @endif
  </div>
</section>
