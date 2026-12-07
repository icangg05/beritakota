{{--
  Tautan media sosial Pemkot Kendari dengan logo resmi berwarna asli tiap aplikasi (SVG sebaris, tidak
  bergantung Font Awesome). Ukuran "kecil" untuk bar tanggal; "besar" untuk kaki: logo di atas keping putih
  agar warna merek tetap terbaca di latar biru.
--}}
@props(['ukuran' => 'kecil'])

@php
  // ID gradien Instagram unik per pemakaian; komponen ini tampil dua kali di satu halaman.
  $igGradien = 'ig-gradien-' . \Illuminate\Support\Str::random(6);
  // Alamat akun diatur di config/seo.php (dipakai juga data terstruktur); akun yang dikosongkan tidak tampil.
  $socials = collect(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'])
      ->map(fn (string $label, string $kunci) => ['label' => $label, 'kunci' => $kunci, 'url' => config('seo.sosial.' . $kunci)])
      ->filter(fn (array $social) => filled($social['url']))
      ->values();
  $besar = $ukuran === 'besar';
@endphp

<div {{ $attributes->class(['flex items-center', 'gap-1.5' => !$besar, 'flex-wrap justify-center gap-2.5' => $besar]) }}>
  @foreach ($socials as $social)
    <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"
      @class([
          'flex shrink-0 items-center justify-center transition-transform duration-300 hover:-translate-y-0.5',
          'size-[22px]' => !$besar,
          'size-10 rounded-[6px] bg-white shadow-sm' => $besar,
      ])>
      <svg viewBox="0 0 24 24" aria-hidden="true" @class(['size-5' => !$besar, 'size-6' => $besar])>
        @switch($social['kunci'])
          @case('facebook')
            <circle cx="12" cy="12" r="11.5" fill="#fff" />
            <path fill="#0866ff"
              d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z" />
          @break

          @case('instagram')
            <defs>
              <radialGradient id="{{ $igGradien }}" cx="0.28" cy="1.08" r="1.3">
                <stop offset="0" stop-color="#fdf497" />
                <stop offset="0.08" stop-color="#fdf497" />
                <stop offset="0.45" stop-color="#fd5949" />
                <stop offset="0.62" stop-color="#d6249f" />
                <stop offset="0.95" stop-color="#285aeb" />
              </radialGradient>
            </defs>
            <rect width="24" height="24" rx="6.5" fill="url(#{{ $igGradien }})" />
            <rect x="5" y="5" width="14" height="14" rx="4.2" fill="none" stroke="#fff" stroke-width="1.8" />
            <circle cx="12" cy="12" r="3.3" fill="none" stroke="#fff" stroke-width="1.8" />
            <circle cx="16.25" cy="7.75" r="1.05" fill="#fff" />
          @break

          @case('youtube')
            <path fill="#ff0000"
              d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814Z" />
            <path fill="#fff" d="M9.545 15.568V8.432L15.818 12l-6.273 3.568Z" />
          @break
        @endswitch
      </svg>
    </a>
  @endforeach
</div>
