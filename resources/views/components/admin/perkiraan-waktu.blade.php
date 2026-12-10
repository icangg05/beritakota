{{--
  Baris waktu di bawah bilah kemajuan proses panjang (halaman Ambil dari sistem lama): perkiraan sisa dan jam selesai
  selama berjalan, perkiraan sisa bila dilanjutkan saat dihentikan, atau lama proses dan jam selesai setelah selesai.
  $waktu dari Impor::keteranganWaktu(); null = tidak ada yang ditampilkan.
--}}
@props(['waktu'])
@if ($waktu)
  <p {{ $attributes->class('adm-impor-waktu') }}>
    <x-ikon name="clock" />
    <span>
      @if ($waktu['lama'])
        Lama proses {{ $waktu['lama'] }} &middot; selesai {{ $waktu['selesai'] }}
      @elseif ($waktu['selesai'])
        Perkiraan sisa {{ $waktu['sisa'] }} &middot; selesai sekitar {{ $waktu['selesai'] }}
      @else
        Perkiraan sisa {{ $waktu['sisa'] }} bila dilanjutkan
      @endif
    </span>
  </p>
@endif
