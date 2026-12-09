{{-- Gambar sebuah banner. Lebar dan tinggi aslinya ditulis sebagai atribut supaya ruangnya sudah tersedia sebelum
     gambar termuat (halaman tidak melompat). Gambar tidak pernah diperbesar melebihi ukuran aslinya; banner samping
     dibatasi 360px, selebar sidebar desktop, supaya di tablet dan HP tidak memenuhi layar. Banner lebar memakai
     gambar HP-nya di bawah 640px bila ada. --}}
@props(['banner', 'malas' => true])

@php
  $hp = $banner->mobileImageUrl();
  $samping = $banner->type === \App\Support\TempatBanner::SAMPING;
@endphp

<picture>
  @if ($hp)
    <source media="(max-width: 639px)" srcset="{{ $hp }}" width="{{ $banner->mobile_width }}" height="{{ $banner->mobile_height }}">
  @endif
  <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" width="{{ $banner->width }}" height="{{ $banner->height }}"
    @if ($malas) loading="lazy" @endif decoding="async"
    @class(['tepi-sampul mx-auto block h-auto rounded-[3px]', 'max-w-[min(100%,360px)]' => $samping, 'max-w-full' => ! $samping])>
</picture>
