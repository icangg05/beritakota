{{-- Denah tempat banner di satu halaman situs: layar desktop dan layar HP berdampingan, dengan petak banner yang
     memang ada di halaman itu (App\Support\TempatBanner): banner samping di sidebar ketiga halaman (di HP kolom
     samping turun ke bawah isi), banner panjang di atas judul halaman berita saja.
     halaman: beranda | kategori | berita (kunci App\Support\TempatBanner::HALAMAN).
     tempat: per jenis, ['sorot' => bool, 'gambar' => ?url, 'gambarHp' => ?url]. Petak yang disorot berwarna kuning
     sorot dan memuat gambarnya (utuh, tanpa dipotong, jadi bentuk yang tidak pas langsung terlihat); petak lain
     bergaris putus. Di petak lebar layar HP dipakai gambarHp, atau gambar desktop yang mengecil bila tidak ada.
     Murni hiasan penjelas: letaknya juga ditulis sebagai teks oleh pemakainya. Gaya: .adm-denah di admin.css. --}}
@props(['halaman', 'tempat' => []])

@php
  // [x, y, lebar, tinggi] dalam satuan viewBox. Desktop 240×170: kolom isi x 10–158, sidebar x 170–230.
  $petak = [
      'desktop' => [
          'lebar' => [10, 20, 148, 18],
          'samping' => [170, 20, 60, 50],
      ],
      // HP 70×170: satu kolom x 6–64; petak samping muncul setelah isi halaman.
      'hp' => [
          'lebar' => [6, 14, 58, 18],
          'samping' => [11, 118, 48, 40],
      ],
  ];

  // Hanya jenis yang punya tempat di halaman ini yang digambar.
  $jenisDiSini = array_values(array_filter(
      array_keys(\App\Support\TempatBanner::JENIS),
      fn (string $jenis) => \App\Support\TempatBanner::ada($jenis, $halaman),
  ));

  // Isi halaman sebagai balok abu: [kelas, x, y, lebar, tinggi].
  $isi = [
      'desktop' => match ($halaman) {
          'beranda' => [
              ['pita', 10, 20, 148, 6],
              ['foto', 10, 30, 80, 44],
              ['foto', 94, 30, 22, 12], ['teks', 120, 31, 38, 3], ['garis', 120, 36, 30, 2],
              ['foto', 94, 46, 22, 12], ['teks', 120, 47, 38, 3], ['garis', 120, 52, 26, 2],
              ['foto', 94, 62, 22, 12], ['teks', 120, 63, 38, 3], ['garis', 120, 68, 32, 2],
              ['pita', 10, 82, 72, 5], ['pita', 86, 82, 72, 5],
              ['blok', 10, 90, 72, 14], ['blok', 86, 90, 72, 14],
              ['blok', 10, 107, 72, 14], ['blok', 86, 107, 72, 14],
              ['pita', 10, 128, 148, 5],
              ['blok', 10, 136, 72, 13], ['blok', 86, 136, 72, 13],
              ['blok', 10, 152, 72, 9], ['blok', 86, 152, 72, 9],
          ],
          'kategori' => [
              ['teks', 10, 21, 54, 6],
              ['foto', 10, 34, 46, 27], ['teks', 61, 35, 90, 4], ['garis', 61, 43, 97, 2.5], ['garis', 61, 48, 97, 2.5], ['garis', 61, 53, 70, 2.5],
              ['foto', 10, 67, 46, 27], ['teks', 61, 68, 76, 4], ['garis', 61, 76, 97, 2.5], ['garis', 61, 81, 97, 2.5], ['garis', 61, 86, 54, 2.5],
              ['foto', 10, 100, 46, 27], ['teks', 61, 101, 84, 4], ['garis', 61, 109, 97, 2.5], ['garis', 61, 114, 97, 2.5], ['garis', 61, 119, 62, 2.5],
              ['foto', 10, 133, 46, 27], ['teks', 61, 134, 70, 4], ['garis', 61, 142, 97, 2.5], ['garis', 61, 147, 97, 2.5], ['garis', 61, 152, 76, 2.5],
          ],
          default => [
              ['teks', 10, 45, 140, 6], ['teks', 10, 54, 96, 6],
              ['titik', 10, 66, 8, 8], ['garis', 22, 67, 44, 2.5], ['garis', 22, 71.5, 30, 2],
              ['titik', 134, 67, 6, 6], ['titik', 143, 67, 6, 6], ['titik', 152, 67, 6, 6],
              ['foto', 10, 80, 148, 56],
              ['garis', 10, 142, 148, 2.5], ['garis', 10, 148, 148, 2.5], ['garis', 10, 154, 148, 2.5], ['garis', 10, 160, 104, 2.5],
          ],
      },
      'hp' => match ($halaman) {
          'beranda' => [
              ['pita', 6, 14, 58, 5],
              ['foto', 6, 22, 58, 30], ['teks', 6, 55, 50, 3], ['garis', 6, 60, 36, 2.5],
              ['pita', 6, 69, 58, 4], ['blok', 6, 76, 58, 13], ['blok', 6, 92, 58, 13],
          ],
          'kategori' => [
              ['teks', 6, 15, 30, 5],
              ['foto', 6, 25, 58, 28], ['teks', 6, 56, 50, 3], ['garis', 6, 61, 58, 2], ['garis', 6, 65, 40, 2],
              ['foto', 6, 73, 58, 22], ['teks', 6, 98, 44, 3], ['garis', 6, 103, 58, 2],
          ],
          default => [
              ['teks', 6, 37, 58, 4.5], ['teks', 6, 44, 40, 4.5],
              ['titik', 6, 52, 5, 5], ['garis', 14, 53, 26, 2.5],
              ['foto', 6, 60, 58, 30],
              ['garis', 6, 94, 58, 2], ['garis', 6, 98, 58, 2], ['garis', 6, 102, 58, 2], ['garis', 6, 106, 38, 2],
          ],
      },
  ];

  // Kotak sidebar di bawah petak samping (desktop): bingkai, pil judul, satu foto, tiga baris judul + gambar kecil.
  $kotak = [
      ['pil', 175, 77, 26, 6], ['foto', 175, 88, 50, 24],
      ['teks', 175, 117, 34, 3], ['garis', 175, 122, 22, 2], ['foto', 213, 116, 12, 9],
      ['teks', 175, 131, 30, 3], ['garis', 175, 136, 24, 2], ['foto', 213, 130, 12, 9],
      ['teks', 175, 145, 34, 3], ['garis', 175, 150, 18, 2], ['foto', 213, 144, 12, 9],
  ];

  $layar = [
      'desktop' => ['kotak' => '0 0 240 170', 'sudut' => 4, 'kepala' => 'M.5 4.5a4 4 0 0 1 4-4h231a4 4 0 0 1 4 4V12H.5z', 'w' => 239, 'h' => 169],
      'hp' => ['kotak' => '0 0 70 170', 'sudut' => 7, 'kepala' => 'M.5 7.5a7 7 0 0 1 7-7h55a7 7 0 0 1 7 7V10H.5z', 'w' => 69, 'h' => 169],
  ];
@endphp

<div {{ $attributes->class(['adm-denah']) }} aria-hidden="true">
  @foreach ($layar as $alat => $l)
    <svg class="adm-denah__layar adm-denah__layar--{{ $alat }}" viewBox="{{ $l['kotak'] }}" xmlns="http://www.w3.org/2000/svg" focusable="false">
      <rect class="d-kertas" x=".5" y=".5" width="{{ $l['w'] }}" height="{{ $l['h'] }}" rx="{{ $l['sudut'] }}" />
      <path class="d-kepala" d="{{ $l['kepala'] }}" />

      @foreach ($isi[$alat] as [$kelas, $x, $y, $w, $h])
        <rect class="d-{{ $kelas }}" x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}"
          rx="{{ $kelas === 'titik' ? $w / 2 : ($kelas === 'foto' || $kelas === 'blok' ? 1.5 : 1) }}" />
      @endforeach

      @if ($alat === 'desktop')
        <rect class="d-bingkai" x="170.5" y="80.5" width="59" height="80" rx="2" />
        @foreach ($kotak as [$kelas, $x, $y, $w, $h])
          <rect class="d-{{ $kelas }}" x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" rx="{{ $kelas === 'pil' ? 3 : 1 }}" />
        @endforeach
      @else
        {{-- Halaman HP jauh lebih panjang dari denahnya: tiga titik menandai isi yang dilewati. --}}
        @foreach ([31, 35, 39] as $cx)
          <circle class="d-jeda" cx="{{ $cx }}" cy="112.5" r=".9" />
        @endforeach
        <rect class="d-pil" x="6" y="162" width="22" height="5" rx="2.5" />
      @endif

      @foreach ($jenisDiSini as $jenis)
        @php
          $t = $tempat[$jenis] ?? [];
          [$x, $y, $w, $h] = $petak[$alat][$jenis];
          $gambar = $alat === 'hp' && $jenis === 'lebar' ? ($t['gambarHp'] ?? null) ?: ($t['gambar'] ?? null) : ($t['gambar'] ?? null);
        @endphp
        <rect @class(['d-tempat', 'd-tempat--sorot' => $t['sorot'] ?? false]) x="{{ $x + 0.5 }}" y="{{ $y + 0.5 }}"
          width="{{ $w - 1 }}" height="{{ $h - 1 }}" rx="1.5" />
        @if (($t['sorot'] ?? false) && $gambar)
          <image href="{{ $gambar }}" x="{{ $x + 1 }}" y="{{ $y + 1 }}" width="{{ $w - 2 }}" height="{{ $h - 2 }}"
            preserveAspectRatio="xMidYMid meet" />
        @endif
      @endforeach
    </svg>
  @endforeach
</div>
