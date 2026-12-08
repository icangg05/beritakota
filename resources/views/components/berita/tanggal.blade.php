{{-- Tanggal terbit dengan ikon jam.
     time: tanggal dan jam lengkap (halaman detail). tanggalRelatif: dari <x-kolom> halaman (beranda), tanggal ditulis
     relatif ("2 jam yang lalu") dan tanggal lengkapnya tetap ada di title serta atribut datetime. --}}
@aware(['tanggalRelatif' => false])
@props(['news', 'icon' => true, 'time' => false])

@php
  $lengkap = $news->created_at->translatedFormat('j F Y, H:i') . ' WITA';
  $relatif = $tanggalRelatif && !$time;
  $label = match (true) {
      $time => $lengkap,
      $relatif => $news->created_at->diffForHumans(),
      default => $news->created_at->translatedFormat('j F Y'),
  };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5']) }}>
  @if ($icon)
    <i class="fa-regular fa-clock" aria-hidden="true"></i>
  @endif
  <time datetime="{{ $news->created_at->toAtomString() }}" @if ($relatif) title="{{ $lengkap }}" @endif>{{ $label }}</time>
</span>
