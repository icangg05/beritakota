{{-- Carousel kartu tinggi untuk berita paling banyak dibaca. --}}
@props(['posts'])

@if ($posts->isNotEmpty())
  <section class="mb-[30px]" aria-labelledby="judul-populer" data-carousel-wrap>
    <div class="mb-[15px] flex items-center justify-between gap-3">
      <h2 id="judul-populer" class="inline-flex items-center gap-2 text-lg leading-tight font-bold text-teks md:text-xl dark:text-gray-100">
        <i class="fa-solid fa-fire text-[0.9em]" aria-hidden="true"></i>
        Terpopuler
      </h2>
      <div class="flex gap-1.5">
        <button type="button" data-carousel-prev aria-label="Geser ke kiri"
          class="inline-flex h-[30px] items-center rounded-[5px] bg-aksi px-3.5 text-[13px] text-white transition-colors duration-300 hover:bg-aksi-hover">
          <i class="fa-solid fa-angle-left" aria-hidden="true"></i>
        </button>
        <button type="button" data-carousel-next aria-label="Geser ke kanan"
          class="inline-flex h-[30px] items-center rounded-[5px] bg-aksi px-3.5 text-[13px] text-white transition-colors duration-300 hover:bg-aksi-hover">
          <i class="fa-solid fa-angle-right" aria-hidden="true"></i>
        </button>
      </div>
    </div>

    <div class="swiper" data-carousel="2,3,4">
      <div class="swiper-wrapper">
        @foreach ($posts as $item)
          <div class="swiper-slide">
            <x-berita.overlay :news="$item" :tall="true" height="h-[260px] md:h-[280px]" radius="rounded-[5px]"
              titleClass="text-sm font-bold" />
          </div>
        @endforeach
      </div>
      <div class="swiper-pagination static! mt-4 flex justify-center"></div>
    </div>
  </section>
@endif
