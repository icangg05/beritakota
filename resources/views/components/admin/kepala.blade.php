{{-- Kepala halaman: pita judul berisi kotak ikon bagian panel (ikon yang sama dengan menunya), judul, keterangan,
     dan aksi di kanan (slot "aksi"). --}}
@props(['judul', 'ikon' => 'file-text', 'keterangan' => null, 'kembali' => null, 'kembaliLabel' => 'Kembali'])
<header class="adm-kepala">
  <span class="adm-kepala__ikon" aria-hidden="true"><x-ikon :name="$ikon" /></span>
  <div class="adm-kepala__teks">
    @if ($kembali)
      <a href="{{ $kembali }}" wire:navigate class="adm-kembali"><x-ikon name="arrow-left" /> {{ $kembaliLabel }}</a>
    @endif
    <h1>{{ $judul }}</h1>
    @if ($keterangan)
      <p>{{ $keterangan }}</p>
    @endif
  </div>
  @isset($aksi)
    <div class="adm-kepala__aksi">{{ $aksi }}</div>
  @endisset
</header>
