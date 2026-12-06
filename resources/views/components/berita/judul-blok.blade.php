{{-- Bilah judul blok berwarna penuh, dengan tautan "Lihat Semua" di kanan. --}}
@props(['title', 'url' => null, 'id' => null, 'icon' => 'fa-solid fa-bars-staggered'])

<div class="mb-5 flex items-center justify-between gap-3 rounded-[3px] bg-aksi px-2.5 py-2">
  <h2 @if ($id) id="{{ $id }}" @endif class="flex items-center gap-2 text-lg leading-tight font-bold text-white">
    <i class="{{ $icon }} text-[0.85em]" aria-hidden="true"></i>
    <span>{{ $title }}</span>
  </h2>
  @if ($url)
    <a href="{{ $url }}"
      class="inline-flex shrink-0 items-center gap-1.5 text-[13px] font-bold text-white hover:underline">
      Lihat Semua<span class="sr-only"> berita {{ $title }}</span>
      <i class="fa-solid fa-angle-right text-[0.9em]" aria-hidden="true"></i>
    </a>
  @endif
</div>
