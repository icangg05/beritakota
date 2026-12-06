{{-- Kartu bergambar: judul dan tanggal putih di atas gradien gelap dari bawah. --}}
@props([
    'news',
    'height' => 'h-[260px]',
    'radius' => '',
    'tag' => 'h3',
    'titleClass' => 'text-lg font-bold',
    'eager' => false,
    'tall' => false,
])

<a href="{{ $news->url() }}" {{ $attributes->class(["relative flex flex-col justify-end overflow-hidden p-2.5 $height $radius"]) }}>
  <img src="{{ $news->thumbUrl(960) }}" alt="{{ $news->title }}"
    @if ($eager) fetchpriority="high" @else loading="lazy" @endif
    class="absolute inset-0 size-full bg-dark-secondary object-cover">
  <span @class(['absolute inset-0', 'tirai-tinggi' => $tall, 'tirai' => !$tall]) aria-hidden="true"></span>
  <x-berita.tanggal :news="$news" class="relative mb-[5px] text-[11px] text-white/95" />
  <{{ $tag }} class="relative leading-[1.25] text-white {{ $titleClass }}">{{ $news->title }}</{{ $tag }}>
</a>
