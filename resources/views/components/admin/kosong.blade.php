{{-- Keadaan kosong di dalam wadah: ikon, judul, keterangan, dan aksi opsional di slot. --}}
@props(['ikon' => 'inbox', 'judul', 'keterangan' => null])
<div class="adm-kosong">
  <span class="adm-kosong__ikon"><x-ikon :name="$ikon" /></span>
  <p class="adm-kosong__judul">{{ $judul }}</p>
  @if ($keterangan)
    <p class="adm-kosong__ket">{{ $keterangan }}</p>
  @endif
  @if (trim($slot) !== '')
    <div class="adm-kosong__aksi">{{ $slot }}</div>
  @endif
</div>
