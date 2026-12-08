{{-- Carousel kartu tinggi untuk berita paling banyak dibaca. --}}
@props(['posts'])

@if ($posts->isNotEmpty())
  <section class="mb-[30px]" aria-labelledby="judul-populer" data-carousel-wrap>
    <div class="mb-[15px] flex items-center justify-between gap-3">
      <h2 id="judul-populer" class="inline-flex items-center gap-2 text-lg leading-tight font-bold text-teks md:text-xl dark:text-gray-100">
        <i class="fa-solid fa-fire text-[0.9em]" aria-hidden="true"></i>
        Terpopuler
      </h2>
      <x-berita.panah-geser />
    </div>

    <div class="swiper" data-carousel="2,3,4">
      <div class="swiper-wrapper">
        @foreach ($posts as $item)
          <div class="swiper-slide">
            <x-berita.overlay :news="$item" :tall="true" height="h-[260px] md:h-[280px]" radius="rounded-[5px]"
              titleClass="text-sm font-bold" position="object-top" />
          </div>
        @endforeach
      </div>
      <div class="swiper-pagination static! mt-4 flex justify-center"></div>
    </div>
  </section>
@endif
