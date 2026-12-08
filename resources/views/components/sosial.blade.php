{{--
  Tautan media sosial Pemkot Kendari dengan logo resmi berwarna asli tiap aplikasi (components/sosial/logo).
  Ukuran "kecil" untuk bar tanggal: deret logo saja. "daftar" untuk kaki: satu baris per akun berisi logo di atas
  keping kaca (utilitas keping-kaca di app.css), nama aplikasi, dan nama akunnya. "ikuti" untuk ajakan di bawah isi
  berita (components/berita/ikuti): susunan yang sama di atas kertas abu `bilah` bertepi garis (seperti kotak
  "Baca juga", supaya tidak menyatu dengan latar putih halaman), satu kotak yang terbagi per akun (berdampingan
  mulai md), dengan keping "Ikuti" putih bertepi `aksi` yang terisi saat disorot.
  kanal: batasi akun yang tampil, mis. ['facebook', 'instagram']; kosong berarti semua.
--}}
@props(['ukuran' => 'kecil', 'kanal' => null])

@php
  // Nama akun dibaca dari alamatnya, mis. https://www.instagram.com/kendarikotagoid/ menjadi @kendarikotagoid.
  // Alamat yang segmen pertamanya bukan nama akun (profile.php, /channel/...) tampil tanpa nama akun.
  $akun = function (string $url): ?string {
      $segmen = explode('/', trim((string) parse_url($url, PHP_URL_PATH), '/'))[0];
      $bukanAkun = ['channel', 'c', 'user', 'pages', 'people', 'groups', 'p', 'watch', 'profile.php'];

      return preg_match('/^@?[\w.\-]{3,}$/', $segmen) === 1 && !in_array(strtolower($segmen), $bukanAkun, true)
          ? '@' . ltrim($segmen, '@')
          : null;
  };

  // Alamat akun diatur di config/seo.php (dipakai juga data terstruktur); akun yang dikosongkan tidak tampil.
  $socials = collect(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'])
      ->map(fn (string $label, string $kunci) => ['label' => $label, 'kunci' => $kunci, 'url' => config('seo.sosial.' . $kunci)])
      ->filter(fn (array $social) => filled($social['url']) && ($kanal === null || in_array($social['kunci'], $kanal, true)))
      ->values();
@endphp

@if ($ukuran === 'daftar')
  @if ($socials->isNotEmpty())
    <ul {{ $attributes->class(['divide-y divide-white/15 overflow-hidden rounded-[5px] border border-white/20']) }}>
      @foreach ($socials as $social)
        <li>
          <a href="{{ $social['url'] }}" target="_blank" rel="noopener"
            class="group flex items-center gap-3 px-3 py-2.5 -outline-offset-2 transition-colors duration-300 hover:bg-white/10">
            <span class="keping-kaca flex size-10 shrink-0 items-center justify-center rounded-[6px]">
              <x-sosial.logo :kunci="$social['kunci']" class="size-6" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-sm leading-tight font-bold text-white">{{ $social['label'] }}</span>
              @if ($namaAkun = $akun($social['url']))
                <bdi translate="no" class="mt-1 block truncate text-[13px] leading-tight text-white/80">{{ $namaAkun }}</bdi>
              @endif
            </span>
            <i class="fa-solid fa-arrow-up-right-from-square text-[11px] text-white/70 transition-[translate,color] duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-white motion-reduce:transition-none rtl:group-hover:-translate-x-0.5"
              aria-hidden="true"></i>
            <span class="sr-only">(buka di tab baru)</span>
          </a>
        </li>
      @endforeach
    </ul>
  @endif
@elseif ($ukuran === 'ikuti')
  @if ($socials->isNotEmpty())
    <ul
      {{ $attributes->class(['grid divide-y divide-garis overflow-hidden rounded-[5px] border border-garis bg-bilah md:auto-cols-fr md:grid-flow-col md:divide-x md:divide-y-0 dark:divide-dark-garis dark:border-dark-garis dark:bg-dark-secondary']) }}>
      @foreach ($socials as $social)
        <li class="min-w-0">
          <a href="{{ $social['url'] }}" target="_blank" rel="noopener"
            class="group flex h-full items-center gap-3 px-3.5 py-3 -outline-offset-2 transition-colors duration-300 hover:bg-white dark:hover:bg-white/5">
            <x-sosial.logo :kunci="$social['kunci']" class="size-9 shrink-0" />
            <span class="min-w-0 flex-1">
              <span class="block text-[15px] leading-tight font-bold text-teks dark:text-gray-100">{{ $social['label'] }}</span>
              <bdi translate="no"
                class="mt-1 block truncate text-[13px] leading-tight text-teks-2 dark:text-gray-400">{{ $akun($social['url']) ?? 'Pemkot Kendari' }}</bdi>
            </span>
            <span
              class="inline-flex shrink-0 items-center gap-1.5 rounded-[3px] border border-aksi bg-white px-3 py-1.5 text-[13px] leading-none font-bold text-aksi transition-colors duration-300 group-hover:bg-aksi group-hover:text-white dark:border-aksi-terang dark:bg-dark-primary dark:text-aksi-terang dark:group-hover:bg-aksi-terang dark:group-hover:text-dark-latar">
              Ikuti
              <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
            </span>
            <span class="sr-only">Pemkot Kendari (buka di tab baru)</span>
          </a>
        </li>
      @endforeach
    </ul>
  @endif
@else
  <div {{ $attributes->class(['flex items-center gap-1.5']) }}>
    @foreach ($socials as $social)
      <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"
        class="flex size-[22px] shrink-0 items-center justify-center transition-transform duration-300 hover:-translate-y-0.5">
        <x-sosial.logo :kunci="$social['kunci']" class="size-5" />
      </a>
    @endforeach
  </div>
@endif
