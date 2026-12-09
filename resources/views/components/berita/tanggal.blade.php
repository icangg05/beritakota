{{-- Tanggal terbit dengan ikon jam.
     Berita yang terbit kurang dari 24 jam lalu ditulis relatif ("2 jam yang lalu"): di jam-jam pertama kesegaran
     berita berarti dan tulisan relatif masih tepat. Setelah itu ditulis tanggal biasa ("8 Desember 2026"), karena
     tulisan relatif makin kabur ("1 bulan yang lalu" bisa 30 sampai 59 hari) dan title tidak bisa dibuka di HP.
     Tanggal terbit di masa depan juga ditulis tanggal biasa, bukan "2 jam dari sekarang". Tanggal dan jam lengkap
     tetap ada di title dan atribut datetime.
     time: tanggal dan jam lengkap, dipakai garis tanggal berita di halaman detail, karena itu catatan waktu terbitnya. --}}
@props(['news', 'icon' => true, 'time' => false])

@php
  // Lama tulisan relatif dipakai sejak berita terbit, dalam jam.
  $batasRelatif = 24;

  $terbit = $news->created_at;
  $lengkap = $terbit->translatedFormat('j F Y, H:i') . ' WITA';
  $label = match (true) {
      $time => $lengkap,
      $terbit->gt(now()->subHours($batasRelatif)) && $terbit->lte(now()) => $terbit->diffForHumans(),
      default => $terbit->translatedFormat('j F Y'),
  };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5']) }}>
  @if ($icon)
    <i class="fa-regular fa-clock" aria-hidden="true"></i>
  @endif
  <time datetime="{{ $terbit->toAtomString() }}"@unless ($time) title="{{ $lengkap }}"@endunless>{{ $label }}</time>
</span>
