<x-layouts.app :canonical="route('home')">
  <x-slot:head>
    <x-json-ld :data="['@context' => 'https://schema.org', '@graph' => [\App\Support\Seo::situs(), \App\Support\Seo::penerbit()]]" />
  </x-slot:head>

  <h1 class="sr-only">{{ config('app.name') }} — Berita Terbaru Kota Kendari</h1>

  <x-kolom>
    <x-home.ticker :posts="$latestNews->take(5)" />

    <x-home.terbaru :posts="$latestNews->take(4)" />

    @if ($latestNews->isEmpty())
      <p class="text-sm text-teks-2 dark:text-gray-400">Belum ada berita.</p>
    @endif

    @if ($pair->isNotEmpty())
      <div @class(['mb-[30px] grid gap-[30px] md:gap-4', 'md:grid-cols-2' => $pair->count() > 1])>
        @foreach ($pair as $section)
          <section aria-labelledby="blok-{{ $section['category']->slug }}">
            <x-berita.judul-blok :title="$section['category']->name" :url="$section['category']->url()"
              :id="'blok-' . $section['category']->slug" />
            <div class="grid gap-2.5">
              @foreach ($section['posts'] as $item)
                <x-berita.baris :news="$item" :boxed="true" :clock="false" tone="teks" />
              @endforeach
            </div>
          </section>
        @endforeach
      </div>
    @endif

    @if ($featured && $featured['posts']->count() >= 3)
      <x-home.sorotan :category="$featured['category']" :posts="$featured['posts']" />
    @elseif ($featured)
      <x-home.kisi :category="$featured['category']" :posts="$featured['posts']" />
    @endif

    <x-home.populer :posts="$popular" />

    @foreach ($grids as $grid)
      <x-home.kisi :category="$grid['category']" :posts="$grid['posts']" />
    @endforeach

    <x-slot:sidebar>
      <x-banner jenis="samping" class="mx-5 -mt-5 mb-10 lg:mx-0" />
      <x-berita.sidebar title="Terbaru" :posts="$latestNews->slice(4)->values()" position="object-top" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
