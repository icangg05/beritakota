{{-- Kartu bergambar: judul dan tanggal putih di atas gradien gelap dari bawah.
     clamp: batas baris judul (line-clamp-4 bawaan; line-clamp-3 di blok Berita Terbaru; di sidebar mengikuti sidebar).
     Garis tepi sampul (tepi-sampul) dipasang di tirai, karena tirai menutupi foto.
     position: titik potong sampul (object-center bawaan; object-top di beranda dan halaman kategori). --}}
@props([
    'news',
    'height' => 'h-[260px]',
    'radius' => '',
    'tag' => 'h3',
    'titleClass' => 'text-lg font-bold',
    'clamp' => 'line-clamp-4',
    'position' => 'object-center',
    'eager' => false,
    'tall' => false,
])

<a href="{{ $news->url() }}" {{ $attributes->class(["relative flex flex-col justify-end overflow-hidden p-2.5 $height $radius"]) }}>
  <img src="{{ $news->thumbUrl(960) }}" alt="{{ $news->title }}"
    @if ($eager) fetchpriority="high" @else loading="lazy" @endif
    class="absolute inset-0 size-full bg-dark-secondary object-cover {{ $position }}">
  <span @class(['tepi-sampul absolute inset-0', 'tirai-tinggi' => $tall, 'tirai' => !$tall]) aria-hidden="true"></span>
  <x-berita.tanggal :news="$news" class="relative mb-[5px] text-[11px] text-white/95" />
  <{{ $tag }} class="relative {{ $clamp }} leading-[1.25] text-white {{ $titleClass }}">{{ $news->title }}</{{ $tag }}>
</a>
