{{-- Tanggal terbit dengan ikon jam. --}}
@props(['news', 'icon' => true, 'time' => false])

@php
  $label = $time
      ? $news->created_at->translatedFormat('j F Y, H:i') . ' WITA'
      : $news->created_at->translatedFormat('j F Y');
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5']) }}>
  @if ($icon)
    <i class="fa-regular fa-clock" aria-hidden="true"></i>
  @endif
  <time datetime="{{ $news->created_at->toAtomString() }}">{{ $label }}</time>
</span>
