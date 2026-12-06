{{-- Ticker "Berita Terkini": judul berjalan, berhenti saat disorot, bisa ditutup. --}}
@props(['posts'])

@if ($posts->isNotEmpty())
  <div x-data="{ open: true }" x-show="open" role="region" aria-label="Berita terkini"
    class="mb-[15px] overflow-hidden rounded-[3px] bg-kota text-sm text-white">
    <div class="flex items-center gap-1.5 py-1.5 pr-1 pl-2">
      <span class="hidden shrink-0 font-bold md:inline">BERITA TERKINI:</span>
      <div class="ticker-jalur scrollbar-hide min-w-0 flex-1 overflow-hidden">
        <div class="ticker-isi inline-flex animate-ticker whitespace-nowrap">
          @foreach ([false, true] as $copy)
            @foreach ($posts as $item)
              <span class="me-10 inline-flex items-center" @if ($copy) aria-hidden="true" @endif>
                <span class="me-2.5 size-0 border-y-[7px] border-s-[10px] border-y-transparent border-s-ticker"
                  aria-hidden="true"></span>
                <a href="{{ $item->url() }}" @if ($copy) tabindex="-1" @endif
                  class="font-medium text-white hover:underline">{{ $item->title }}</a>
              </span>
            @endforeach
          @endforeach
        </div>
      </div>
      <button type="button" x-on:click="open = false" aria-label="Tutup berita terkini"
        class="flex size-7 shrink-0 items-center justify-center text-base text-white">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>
  </div>
@endif
