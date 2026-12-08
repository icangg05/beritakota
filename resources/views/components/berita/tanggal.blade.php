{{-- Tanggal terbit dengan ikon jam.
     Di semua halaman publik tanggal berita ditulis relatif ("2 jam yang lalu"); tanggal lengkapnya tetap ada di
     title dan atribut datetime. time: tanggal dan jam lengkap, dipakai garis tanggal berita di halaman detail,
     karena itu catatan waktu terbitnya. --}}
@props(['news', 'icon' => true, 'time' => false])

@php
  $lengkap = $news->created_at->translatedFormat('j F Y, H:i') . ' WITA';
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5']) }}>
  @if ($icon)
    <i class="fa-regular fa-clock" aria-hidden="true"></i>
  @endif
  <time datetime="{{ $news->created_at->toAtomString() }}"@unless ($time) title="{{ $lengkap }}"@endunless>{{ $time ? $lengkap : $news->created_at->diffForHumans() }}</time>
</span>
