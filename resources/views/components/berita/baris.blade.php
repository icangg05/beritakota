{{--
  Berita satu baris: gambar 40% di kiri, judul + tanggal di kanan.
  boxed: kartu berbayang tipis (blok kategori). slide: bergeser 4px saat disorot (blok terbaru).
  clamp: batas baris judul (line-clamp-4 bawaan; line-clamp-2 di blok Berita Terbaru).
--}}
@props(['news', 'boxed' => false, 'slide' => false, 'clock' => true, 'radius' => 'rounded-[3px]', 'tone' => 'teks-2', 'clamp' => 'line-clamp-4'])

<article @class([
    'flex gap-2.5',
    'rounded-[5px] bg-white px-[7px] pt-[7px] pb-0.5 shadow-kartu dark:bg-dark-secondary dark:shadow-none dark:ring-1 dark:ring-dark-garis' => $boxed,
    'transition-transform duration-500 hover:translate-x-1 motion-reduce:transition-none motion-reduce:hover:translate-x-0' => $slide,
])>
  <a href="{{ $news->url() }}" tabindex="-1" aria-hidden="true" @class(['w-[40%] shrink-0 self-start', 'pb-[5px]' => $boxed])>
    <img src="{{ $news->thumbUrl(320) }}" alt="{{ $news->title }}" loading="lazy"
      class="tepi-sampul {{ $radius }} aspect-[12/7] w-full bg-garis object-cover object-top dark:bg-dark-garis">
  </a>
  <div class="w-[60%] min-w-0">
    <h3 class="mb-[5px] text-sm leading-[1.25] font-bold">
      <a href="{{ $news->url() }}" @class([
          $clamp,
          'transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang',
          'text-teks' => $tone === 'teks',
          'text-teks-2' => $tone !== 'teks',
      ])>{{ $news->title }}</a>
    </h3>
    <p class="text-[10px] leading-tight text-teks-2 dark:text-gray-400">
      <x-berita.tanggal :news="$news" :icon="$clock" />
    </p>
  </div>
</article>
