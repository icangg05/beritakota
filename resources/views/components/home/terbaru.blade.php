{{-- "Berita Terbaru": satu kartu bergambar besar (55%) dan tiga baris (45%). Judul di blok ini maksimal 3 baris. --}}
@props(['posts'])

@php
  $lead = $posts->first();
  $rest = $posts->slice(1);
@endphp

@if ($lead)
  <section class="mb-[30px]" aria-labelledby="judul-terbaru">
    <h2 id="judul-terbaru" class="mb-5 inline-flex items-center gap-2 text-xl leading-tight font-bold text-teks dark:text-gray-100">
      <i class="fa-solid fa-newspaper text-[0.9em]" aria-hidden="true"></i>
      Berita Terbaru
    </h2>

    <div class="flex flex-col gap-5 md:flex-row md:gap-2.5">
      <div class="md:w-[55%]">
        <x-berita.overlay :news="$lead" :eager="true" titleClass="text-lg font-bold" position="object-top"
          clamp="line-clamp-3" />
      </div>

      @if ($rest->isNotEmpty())
        <div class="grid content-start gap-2.5 md:w-[45%]">
          @foreach ($rest as $item)
            <x-berita.baris :news="$item" :slide="true" clamp="line-clamp-3" />
          @endforeach
        </div>
      @endif
    </div>
  </section>
@endif
