@php
  $url = $post->url();
  $mainCategory = $post->categories->first();
  $description = $post->excerpt(35);

  $breadcrumb = $mainCategory
      ? [['title' => $mainCategory->name, 'url' => $mainCategory->url()], ['title' => $post->title]]
      : [['title' => $post->title]];

  // Teks bagikan sama di semua tombol: "Judul | Baca selengkapnya: alamat" (teks_bagikan, app/Helpers/helpers.php).
  // X dan Telegram menerima seluruh teks dalam satu parameter: X tidak perlu url terpisah (tautannya sudah di teks),
  // dan Telegram menaruh parameter url di depan text, jadi seluruh teks dimasukkan ke url supaya judulnya di depan.
  $shareText = teks_bagikan($post->title, $url);
  $shares = [
      ['label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f', 'url' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url), 'class' => 'bg-[#0866ff] hover:bg-[#1a50a6]'],
      ['label' => 'X', 'icon' => 'fa-brands fa-x-twitter', 'url' => 'https://twitter.com/intent/tweet?text=' . rawurlencode($shareText), 'class' => 'bg-teks hover:bg-[#3a3333] dark:bg-gray-700 dark:hover:bg-gray-600'],
      ['label' => 'WhatsApp', 'icon' => 'fa-brands fa-whatsapp', 'url' => 'https://wa.me/?text=' . rawurlencode(teks_bagikan($post->title, $url, true)), 'class' => 'bg-[#30d14e] hover:bg-[#069d22]'],
      ['label' => 'Telegram', 'icon' => 'fa-brands fa-telegram', 'url' => 'https://t.me/share/url?url=' . rawurlencode($shareText), 'class' => 'bg-[#34aae2] hover:bg-[#1f8fc4]'],
  ];
  $stats = [
      ['kolom' => 'shares', 'label' => 'Dibagikan', 'kata' => 'dibagikan', 'nilai' => (int) $post->shares],
      // $dibaca: angka dibaca yang sudah memuat kunjungan ini (PostController), supaya tidak melompat saat dihitung.
      ['kolom' => 'views', 'label' => 'Dibaca', 'kata' => 'dibaca', 'nilai' => (int) $dibaca],
  ];
  $shareClasses =
      'flex size-8 items-center justify-center rounded-full text-[17px] text-white transition-colors duration-500';

  // "Baca Juga" disisipkan setelah paragraf kedua; bila tidak memungkinkan, ditaruh setelah isi.
  // $alsoRead: berita terkait teratas (PostController); carousel "Berita Terkait" berisi urutan berikutnya.
  $alsoReadHtml = $alsoRead ? view('components.berita.baca-juga', ['news' => $alsoRead])->render() : '';
  // Gambar lokal di isi yang berkasnya hilang diganti gambar bawaan (App\Support\Gambar::perbaikiIsi).
  $content = \App\Support\Gambar::perbaikiIsi((string) $post->content);
  // Video YouTube yang membuka isi tampil di tempat sampul (App\Support\VideoUtama), jadi dibuang dari isi.
  $video = \App\Support\VideoUtama::dariIsi($content);
  $content = $video['isi'] ?? $content;
  $contentWithAlsoRead = $alsoRead ? insert_after_paragraph($content, $alsoReadHtml) : null;
  $initial = str($post->authorName())->trim()->substr(0, 1)->upper();

  // Perkiraan lama membaca, rumusnya sama dengan penghitung di editor admin (hitung() di
  // resources/js/admin/rich-editor.js): 200 kata per menit, dibulatkan ke atas, paling sedikit 1 menit.
  $teksIsi = html_entity_decode(preg_replace('/<[^>]*>/', ' ', (string) $post->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $jumlahKata = count(preg_split('/\s+/u', $teksIsi, -1, PREG_SPLIT_NO_EMPTY));
  $menitBaca = max(1, (int) ceil($jumlahKata / 200));
@endphp

<x-layouts.app :title="$post->title" :description="$description" :image="$post->imageUrl()" :imageAlt="$post->title"
  :canonical="$url" type="article" :publishedTime="$post->created_at->toAtomString()"
  :modifiedTime="$post->updated_at?->toAtomString()" :section="$mainCategory?->name" :author="$post->authorName()"
  :feed="$mainCategory ? ['title' => $mainCategory->judul(), 'url' => route('categories.feed', $mainCategory)] : null">
  <x-slot:head>
    <x-json-ld :data="\App\Support\Seo::artikel($post, $description)" />
    <x-json-ld :data="\App\Support\Seo::remahRoti($breadcrumb, $url)" />
  </x-slot:head>

  <x-kolom>
    <x-banner jenis="lebar" class="mb-5" :malas="false" />

    {{-- data-penampil-lingkup: sampul dan gambar di isi berita bisa diklik untuk dibuka di penampil gambar
         (components/berita/penampil, resources/js/penampil.js). data-baca dan data-baca-isi: awal dan akhir yang
         diukur bilah kemajuan membaca di kepala (initKemajuanBaca di resources/js/app.js). --}}
    <article data-view-url="{{ route('posts.view', $post) }}" data-penampil-lingkup data-baca>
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
            {{-- Waktu terbit dan perkiraan lama baca: masing-masing berikon, jadi cukup dipisah jarak (tanpa titik
                 pemisah yang bisa tertinggal sendirian saat baris terlipat di HP). --}}
            <p class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-teks-2 dark:text-gray-400">
              <x-berita.tanggal :news="$post" :time="true" />
              <span class="inline-flex items-center gap-1.5"
                title="Perkiraan waktu membaca, {{ number_format($jumlahKata, 0, ',', '.') }} kata">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                {{ $menitBaca }} menit baca
              </span>
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2.5">
          {{-- Jumlah dibagikan dan dibaca; diperbarui resources/js/app.js dari jawaban penghitung. --}}
          <dl class="flex items-center">
            @foreach ($stats as $stat)
              <div @class([
                  'flex flex-col-reverse items-center px-3 leading-none first:ps-0',
                  'border-s border-garis dark:border-dark-garis' => !$loop->first,
              ])>
                <dt class="mt-1 text-[10px] font-semibold tracking-[0.06em] text-teks-2 uppercase dark:text-gray-400">
                  {{ $stat['label'] }}</dt>
                <dd class="text-lg font-bold text-teks tabular-nums dark:text-gray-100" data-jumlah="{{ $stat['kolom'] }}"
                  title="{{ number_format($stat['nilai'], 0, ',', '.') }} kali {{ $stat['kata'] }}">
                  {{ format_views($stat['nilai']) }}</dd>
              </div>
            @endforeach
          </dl>

          <div class="flex items-center gap-1.5">
            @foreach ($shares as $share)
              <a href="{{ $share['url'] }}" target="_blank" rel="noopener" aria-label="Bagikan ke {{ $share['label'] }}"
                data-share-url="{{ route('posts.share', $post) }}" class="{{ $shareClasses }} {{ $share['class'] }}">
                <i class="{{ $share['icon'] }}" aria-hidden="true"></i>
              </a>
            @endforeach
            {{-- Salin tautan: tanpa alert, tombolnya sendiri yang memberi tanda (resources/js/app.js salinTautan). --}}
            <span x-data="salinTautan(@js($url))" class="relative inline-flex">
              <button type="button" x-on:click="salin()" data-share-url="{{ route('posts.share', $post) }}"
                x-bind:data-status="status || null" x-bind:aria-label="status === 'gagal' ? 'Gagal menyalin tautan' : 'Salin tautan'"
                aria-label="Salin tautan" class="tombol-salin {{ $shareClasses }} bg-aksi hover:bg-aksi-hover">
                <i class="fa-solid fa-link tombol-salin__ikon text-[15px]" aria-hidden="true" x-show="!status"></i>
                <i class="fa-solid fa-check tombol-salin__ikon text-[16px]" aria-hidden="true" x-show="status === 'disalin'" x-cloak></i>
                <i class="fa-solid fa-xmark tombol-salin__ikon text-[16px]" aria-hidden="true" x-show="status === 'gagal'" x-cloak></i>
              </button>
              <span class="tombol-salin__label" aria-hidden="true" x-show="status" x-cloak
                x-text="status === 'gagal' ? 'Gagal menyalin' : 'Tautan disalin'"></span>
              <span class="sr-only" role="status" x-text="status === 'disalin' ? 'Tautan disalin' : (status === 'gagal' ? 'Gagal menyalin tautan' : '')"></span>
            </span>
          </div>
        </div>
      </div>

      {{-- Gambar utama: berkas sampulnya sendiri (hasil kompres otomatis saat diunggah), bukan versi kecil seperti
           di kartu dan daftar halaman lain. Tombolnya membuka penampil gambar dengan berkas yang sama (data-penuh).
           Berita tanpa sampul memakai gambar bawaan dan tidak bisa diperbesar.

           Berita yang diawali video: sampul menjadi gambar muka videonya dan pemutar YouTube baru dimuat saat
           diklik (videoSampul di resources/js/app.js). Tanpa sampul sendiri dipakai gambar muka dari YouTube,
           dipotong 16 : 9 karena versi yang selalu ada berpita hitam. Tanpa JavaScript tautannya membuka YouTube. --}}
      @if ($video)
        @php
          $gambarTajam = $post->hasImage() ? [] : [
              \App\Support\VideoUtama::gambar($video['id'], 'maxresdefault'),
              \App\Support\VideoUtama::gambar($video['id'], 'sddefault'),
          ];
        @endphp
        <div x-data="videoSampul(@js($video['putar']), @js($gambarTajam))"
          class="mb-2.5">
          <template x-if="putar">
            <iframe x-bind:src="alamat" title="Video YouTube: {{ $post->title }}" allowfullscreen
              allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
              class="block aspect-video w-full rounded-[7px] border-0 bg-black"></iframe>
          </template>
          <a href="{{ \App\Support\VideoUtama::tautan($video['id']) }}" target="_blank" rel="noopener"
            x-show="!putar" x-on:click.prevent="putar = true" aria-label="Putar video: {{ $post->title }}"
            class="group relative block w-full rounded-[7px]">
            <img x-ref="gambar" alt="{{ $post->title }}" fetchpriority="high"
              src="{{ $post->hasImage() ? $post->coverUrl() : \App\Support\VideoUtama::gambar($video['id']) }}"
              @class([
                  'tepi-sampul w-full rounded-[7px] bg-garis dark:bg-dark-garis',
                  'aspect-video object-cover' => !$post->hasImage(),
              ])>
            <span
              class="pointer-events-none absolute inset-0 m-auto flex size-14 items-center justify-center rounded-full bg-black/60 text-xl text-white shadow-lg transition-colors duration-300 group-hover:bg-aksi md:size-16 md:text-2xl"
              aria-hidden="true">
              <i class="fa-solid fa-play ms-1"></i>
            </span>
          </a>
        </div>
      @elseif ($post->hasImage())
        <button type="button" data-penampil-pemicu data-penuh="{{ $post->imageUrl() }}"
          aria-label="Perbesar gambar utama" class="group relative mb-2.5 block w-full rounded-[7px]">
          <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" fetchpriority="high"
            class="tepi-sampul w-full rounded-[7px] bg-garis dark:bg-dark-garis">
          <span
            class="pointer-events-none absolute end-2.5 top-2.5 flex size-8 items-center justify-center rounded-[5px] bg-black/55 text-sm text-white transition-colors duration-300 group-hover:bg-black/75"
            aria-hidden="true">
            <i class="fa-solid fa-expand"></i>
          </span>
        </button>
      @else
        <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" fetchpriority="high"
          class="tepi-sampul mb-2.5 w-full rounded-[7px] bg-garis dark:bg-dark-garis">
      @endif

      {{-- Isi berita --}}
      <div data-penampil-isi data-baca-isi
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
            <x-berita.panah-geser />
          </div>
          <div class="swiper" data-carousel="1,2,3">
            <div class="swiper-wrapper">
              @foreach ($relatedNews as $item)
                <article class="swiper-slide">
                  <a href="{{ $item->url() }}" tabindex="-1" aria-hidden="true" class="block">
                    <img src="{{ $item->thumbUrl(480) }}" alt="{{ $item->title }}" loading="lazy"
                      class="tepi-sampul aspect-[12/7] w-full rounded-[7px] bg-garis object-cover object-top dark:bg-dark-garis">
                  </a>
                  <h3 class="mt-2 px-[5px] text-base leading-[1.3] font-bold md:text-sm">
                    <a href="{{ $item->url() }}"
                      class="line-clamp-3 text-teks-2 transition-colors duration-500 hover:text-aksi dark:text-gray-100 dark:hover:text-aksi-terang">{{ $item->title }}</a>
                  </h3>
                </article>
              @endforeach
            </div>
            <div class="swiper-pagination static! mt-4 flex justify-center"></div>
          </div>
        </section>
      @endif
    </article>

    <x-berita.penampil />

    <x-slot:sidebar>
      <x-banner jenis="samping" class="mx-5 -mt-5 mb-10 lg:mx-0" />
      <x-berita.sidebar title="Terbaru" :posts="$latestNews" position="object-top" />
    </x-slot:sidebar>
  </x-kolom>
</x-layouts.app>
