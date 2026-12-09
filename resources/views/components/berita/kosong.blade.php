{{-- Keadaan kosong di kolom isi: kategori yang belum berisi berita, pencarian tanpa hasil, dan halaman cari yang
     belum diberi kata kunci. Kotak pemberitahuan berkertas abu `bilah` bertepi garis (bahasa yang sama dengan
     "Baca juga"): keping ikon, judul, penjelasan (slot), lalu di bawah garis pemisah deret kategori yang sudah berisi
     berita beserta jumlahnya. Halaman pemanggil menaruh blok kisi berita di bawahnya, supaya kolom terisi berita
     sungguhan, bukan hiasan.
     judul: tanpa judul hanya deret kategori yang tampil (halaman cari tanpa kata kunci).
     kategori: hasil Category::berisiBerita(), tiap butir membawa posts_count. --}}
@props(['ikon' => null, 'judul' => null, 'kategori' => null, 'labelKategori' => 'Kategori lain'])

@php
  $adaKategori = $kategori !== null && $kategori->isNotEmpty();
  // Label deret kategori menjadi judul bagian bila kotaknya tidak punya judul sendiri.
  $tagLabel = $judul ? 'h3' : 'h2';
@endphp

@if ($judul || $adaKategori)
  <section @if ($judul) aria-labelledby="judul-kosong" @else aria-labelledby="label-kategori-kosong" @endif
    {{ $attributes->class(['rounded-[5px] border border-garis bg-bilah dark:border-dark-garis dark:bg-dark-secondary']) }}>
    @if ($judul)
      {{-- Di HP keping ikon sebaris dengan judul dan penjelasan memakai lebar penuh di bawahnya; mulai md keping
           berdiri di kiri judul dan penjelasan. --}}
      <div
        class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3.5 gap-y-2.5 p-4 md:items-start md:gap-x-5 md:gap-y-1.5 md:p-6">
        @if ($ikon)
          <span
            class="flex size-10 items-center justify-center rounded-[5px] border border-garis bg-white text-base text-aksi md:row-span-2 md:size-12 md:text-xl dark:border-dark-garis dark:bg-dark-primary dark:text-aksi-terang"
            aria-hidden="true">
            <i class="{{ $ikon }}"></i>
          </span>
        @endif
        <h2 id="judul-kosong" @class([
            'text-lg leading-[1.25] font-bold text-balance break-words text-teks md:text-xl dark:text-gray-100',
            'col-span-2' => !$ikon,
        ])>
          {{ $judul }}
        </h2>
        @if ($slot->isNotEmpty())
          <div @class([
              'col-span-2 max-w-[62ch] text-sm leading-[1.6] text-pretty text-teks-2 dark:text-gray-300',
              'md:col-span-1 md:col-start-2' => $ikon,
          ])>{{ $slot }}</div>
        @endif
      </div>
    @endif

    @if ($adaKategori)
      <nav aria-labelledby="label-kategori-kosong" @class([
          'px-4 py-4 md:px-6',
          'border-t border-garis dark:border-dark-garis' => $judul,
      ])>
        <{{ $tagLabel }} id="label-kategori-kosong" class="mb-2.5 text-[13px] leading-tight font-bold text-teks dark:text-gray-100">
          {{ $labelKategori }}
        </{{ $tagLabel }}>
        <ul class="flex flex-wrap gap-2">
          @foreach ($kategori as $item)
            <li>
              <a href="{{ $item->url() }}"
                class="group inline-flex min-h-10 items-center gap-2 rounded-[3px] border border-garis bg-white ps-3 pe-2.5 text-[13px] leading-tight font-bold text-teks transition-colors duration-300 hover:border-aksi hover:text-aksi dark:border-dark-garis dark:bg-dark-primary dark:text-gray-200 dark:hover:border-aksi-terang dark:hover:text-aksi-terang">
                {{ $item->name }}
                <span
                  class="border-s border-garis ps-2 font-medium text-teks-2 tabular-nums transition-colors duration-300 group-hover:border-aksi/40 group-hover:text-aksi dark:border-dark-garis dark:text-gray-400 dark:group-hover:border-aksi-terang/40 dark:group-hover:text-aksi-terang"
                  translate="no"><span class="sr-only">, </span>{{ number_format($item->posts_count, 0, ',', '.') }}<span
                    class="sr-only"> berita</span></span>
              </a>
            </li>
          @endforeach
        </ul>
      </nav>
    @endif
  </section>
@endif
