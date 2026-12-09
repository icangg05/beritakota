{{-- Kotak sidebar berbingkai: judul pil di atas garis, satu kartu bergambar, lalu daftar ringkas.
     icon: ikon pil judul (jam penuh bawaan untuk "Terbaru", urut waktu terbit; api untuk "Terpopuler").
     clamp: batas baris judul berita (line-clamp-2 di semua halaman).
     position: titik potong sampul (object-center bawaan; object-top di beranda, halaman kategori, pencarian, dan berita). --}}
@props(['title', 'posts', 'icon' => 'fa-solid fa-clock', 'clamp' => 'line-clamp-2', 'position' => 'object-center'])

@php
  $first = $posts->first();
  $rest = $posts->slice(1);
@endphp

@if ($first)
  <section class="mx-5 rounded-[5px] border border-garis lg:sticky lg:top-[95px] lg:mx-0 dark:border-dark-garis"
    aria-labelledby="sidebar-{{ str($title)->slug() }}">
    <div class="mx-5 -mt-5 mb-5">
      <h2 id="sidebar-{{ str($title)->slug() }}"
        class="inline-flex items-center gap-2 rounded-full bg-kota px-5 py-[7px] text-lg leading-tight font-bold uppercase text-white">
        <i class="{{ $icon }} text-[0.9em]" aria-hidden="true"></i>
        {{ $title }}
      </h2>
    </div>

    <div class="mx-5 mb-5">
      <x-berita.overlay :news="$first" height="h-[200px]" radius="rounded-[3px]" titleClass="text-[15px] font-bold"
        :clamp="$clamp" :position="$position" class="px-2 pb-2.5" />
    </div>

    @if ($rest->isNotEmpty())
      <div class="mx-5 mb-5 grid gap-2.5">
        @foreach ($rest as $item)
          <article class="flex gap-2.5 border-b border-garis pb-2.5 dark:border-dark-garis">
            <div class="w-[70%] min-w-0">
              <h3 class="mb-[5px] text-sm leading-[1.3] font-medium">
                <a href="{{ $item->url() }}"
                  class="{{ $clamp }} text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-200 dark:hover:text-aksi-terang">{{ $item->title }}</a>
              </h3>
              <p class="text-[10px] leading-tight text-teks-2 dark:text-gray-400">
                <x-berita.tanggal :news="$item" :icon="false" />
              </p>
            </div>
            <a href="{{ $item->url() }}" tabindex="-1" aria-hidden="true" class="w-[30%] shrink-0 self-start">
              <img src="{{ $item->thumbUrl(240) }}" alt="{{ $item->title }}" loading="lazy"
                class="tepi-sampul {{ $position }} aspect-[12/7] w-full rounded-[3px] bg-garis object-cover dark:bg-dark-garis">
            </a>
          </article>
        @endforeach
      </div>
    @endif
  </section>
@endif
