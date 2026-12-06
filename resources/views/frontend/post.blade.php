@php
  $url = $post->url();
  $mainCategory = $post->categories->first();
  $description = $post->excerpt(35);

  $breadcrumb = $mainCategory
      ? [['title' => $mainCategory->name, 'url' => $mainCategory->url()], ['title' => $post->title]]
      : [['title' => $post->title]];

  $articleSchema = [
      '@context' => 'https://schema.org',
      '@type' => 'NewsArticle',
      'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
      'headline' => str($post->title)->limit(110)->toString(),
      'description' => $description,
      'image' => [$post->imageUrl()],
      'datePublished' => $post->created_at->toAtomString(),
      'dateModified' => ($post->updated_at ?? $post->created_at)->toAtomString(),
      'author' => [['@type' => 'Person', 'name' => $post->authorName()]],
      'publisher' => [
          '@type' => 'Organization',
          'name' => config('app.name'),
          'logo' => ['@type' => 'ImageObject', 'url' => asset('image/apple-touch-icon.png')],
      ],
      'articleSection' => $post->categories->pluck('name')->all(),
      'inLanguage' => 'id-ID',
  ];

  $breadcrumbSchema = [
      '@context' => 'https://schema.org',
      '@type' => 'BreadcrumbList',
      'itemListElement' => collect([['title' => 'Beranda', 'url' => route('home')], ...$breadcrumb])
          ->values()
          ->map(fn ($item, $i) => array_filter([
              '@type' => 'ListItem',
              'position' => $i + 1,
              'name' => $item['title'],
              'item' => $item['url'] ?? $url,
          ]))
          ->all(),
  ];

  $shareText = $post->title;
  $shares = [
      ['label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f', 'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url), 'class' => 'bg-[#0866ff] hover:bg-[#1a50a6]'],
      ['label' => 'X', 'icon' => 'fa-brands fa-x-twitter', 'url' => 'https://twitter.com/intent/tweet?url=' . rawurlencode($url) . '&text=' . rawurlencode($shareText), 'class' => 'bg-teks hover:bg-[#3a3333] dark:bg-gray-700 dark:hover:bg-gray-600'],
      ['label' => 'WhatsApp', 'icon' => 'fa-brands fa-whatsapp', 'url' => 'https://wa.me/?text=' . rawurlencode("*{$shareText}*\n\nBaca selengkapnya: {$url}"), 'class' => 'bg-[#30d14e] hover:bg-[#069d22]'],
      ['label' => 'Telegram', 'icon' => 'fa-brands fa-telegram', 'url' => 'https://t.me/share/url?url=' . rawurlencode($url) . '&text=' . rawurlencode($shareText), 'class' => 'bg-[#34aae2] hover:bg-[#1f8fc4]'],
  ];
  $shareClasses =
      'flex size-8 items-center justify-center rounded-full text-[17px] text-white transition-colors duration-500';

  // "Baca Juga" disisipkan setelah paragraf kedua; bila tidak memungkinkan, ditaruh setelah isi.
  $alsoRead = $relatedNews->first();
  $alsoReadHtml = $alsoRead ? view('components.berita.baca-juga', ['news' => $alsoRead])->render() : '';
  $content = (string) $post->content;
  $contentWithAlsoRead = $alsoRead ? insert_after_paragraph($content, $alsoReadHtml) : null;
  $initial = str($post->authorName())->trim()->substr(0, 1)->upper();
@endphp

<x-layouts.app :title="$post->title" :description="$description" :image="$post->imageUrl()" :canonical="$url"
  type="article" :publishedTime="$post->created_at->toAtomString()" :modifiedTime="$post->updated_at?->toAtomString()">
  <x-slot:head>
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
  </x-slot:head>

  <x-kolom>
    <article data-view-url="{{ route('posts.view', $post) }}">
      <h1 class="mb-[15px] text-2xl leading-[1.2] font-bold text-teks lg:text-[30px] dark:text-gray-100">
        {{ $post->title }}
      </h1>

      {{-- Penulis, waktu terbit, bagikan --}}
      <div class="mb-5 flex flex-col items-start gap-2.5 px-[5px] md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-2.5">
          <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-aksi text-base font-bold text-white"
            aria-hidden="true">{{ $initial }}</span>
          <div>
            <p class="flex flex-wrap items-center gap-1.5 text-[13px] font-semibold text-teks dark:text-gray-100">
              Oleh {{ $post->authorName() }}
              <i class="fa-solid fa-circle-check text-verif" aria-hidden="true"></i>
              @foreach ($post->categories as $item)
                <x-berita.lencana :category="$item" class="ml-1" />
              @endforeach
            </p>
            <p class="flex flex-wrap items-center gap-x-3 text-xs text-teks-2 dark:text-gray-400">
              <x-berita.tanggal :news="$post" :time="true" />
              <span class="inline-flex items-center gap-1.5">
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                {{ format_views($post->views) }} kali dibaca
              </span>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-1.5">
          @foreach ($shares as $share)
            <a href="{{ $share['url'] }}" target="_blank" rel="noopener" aria-label="Bagikan ke {{ $share['label'] }}"
              data-share-url="{{ route('posts.share', $post) }}" class="{{ $shareClasses }} {{ $share['class'] }}">
              <i class="{{ $share['icon'] }}" aria-hidden="true"></i>
            </a>
          @endforeach
          <button type="button" x-on:click="copyText(@js($url))" aria-label="Salin tautan"
            class="{{ $shareClasses }} bg-aksi hover:bg-aksi-hover">
            <i class="fa-solid fa-link text-[15px]" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      {{-- Gambar utama --}}
      <img src="{{ $post->thumbUrl(1280) }}" alt="{{ $post->title }}" fetchpriority="high"
        class="mb-2.5 w-full rounded-[7px] bg-garis dark:bg-dark-garis">

      {{-- Isi berita --}}
      <div
        class="prose prose-base mt-5 max-w-none text-base leading-[1.65] lg:text-[17px] dark:prose-invert prose-headings:font-bold prose-a:font-medium">
        {!! $contentWithAlsoRead ?? $content !!}
        @if ($alsoRead && $contentWithAlsoRead === null)
          {!! $alsoReadHtml !!}
        @endif
      </div>

      {{-- Kanal resmi --}}
      <x-berita.ikuti />

      {{-- Berita terkait --}}
      @if ($relatedNews->isNotEmpty())
        <section class="mt-[30px]" aria-labelledby="judul-terkait" data-carousel-wrap>
          <div class="mb-5 flex items-center justify-between gap-3">
            <h2 id="judul-terkait" class="inline-flex items-center gap-2 text-[22px] leading-tight font-bold text-teks dark:text-gray-100">
              <i class="fa-solid fa-layer-group text-[0.85em]" aria-hidden="true"></i>
              Berita Terkait
            </h2>
            <div class="flex gap-1.5">
              <button type="button" data-carousel-prev aria-label="Geser ke kiri"
                class="inline-flex h-[30px] items-center rounded-[5px] bg-aksi px-3.5 text-[13px] text-white transition-colors duration-300 hover:bg-aksi-hover">
                <i class="fa-solid fa-angle-left" aria-hidden="true"></i>
              </button>
              <button type="button" data-carousel-next aria-label="Geser ke kanan"
                class="inline-flex h-[30px] items-center rounded-[5px] bg-aksi px-3.5 text-[13px] text-white transition-colors duration-300 hover:bg-aksi-hover">
                <i class="fa-solid fa-angle-right" aria-hidden="true"></i>
              </button>
            </div>
          </div>
          <div class="swiper" data-carousel="1,2,3">
            <div class="swiper-wrapper">
              @foreach ($relatedNews as $item)
                <article class="swiper-slide">
                  <a href="{{ $item->url() }}" tabindex="-1" aria-hidden="true" class="block">
                    <img src="{{ $item->thumbUrl(480) }}" alt="{{ $item->title }}" loading="lazy"
                      class="aspect-[12/7] w-full rounded-[7px] bg-garis object-cover dark:bg-dark-garis">
                  </a>
                  <h3 class="mt-2 px-[5px] text-base leading-[1.3] font-bold md:text-sm">
                    <a href="{{ $item->url() }}"
                      class="text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang">{{ $item->title }}</a>
                  </h3>
                </article>
              @endforeach
            </div>
            <div class="swiper-pagination static! mt-4 flex justify-center"></div>
          </div>
        </section>
      @endif
    </article>

    <x-slot:sidebar>
      <x-berita.sidebar title="Terbaru" :posts="$latestNews" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
