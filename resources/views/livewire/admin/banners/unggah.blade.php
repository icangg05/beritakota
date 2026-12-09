{{-- Kotak unggah gambar banner. Petak pratinjaunya sekaligus tombol pilih berkas: seluruh petak bisa diketuk, baik
     saat masih kosong (ajakan memilih) maupun saat sudah berisi gambar (untuk menggantinya). Di bawahnya kemajuan
     unggah, ukuran gambar, dan saran rasio.
     isian: nama isian di form (image | mobileImage); pratinjau: URL gambar yang sedang dipakai atau baru dipilih;
     ukuran: [lebar, tinggi] gambar itu; rasio, contoh: rasio yang disarankan dan satu contoh ukurannya (ukuran
     piksel bebas); maks: lebar tampil di situs dalam px, batas lebar pratinjau; peringatan: catatan bila bentuk
     gambar jauh dari saran (tidak menghalangi simpan); keterangan: kalimat tambahan di bawah saran. $type dan $form
     datang dari isi tab pemakainya: id diberi akhiran jenis (dua tab dalam satu halaman), dan kotak dibuat ulang
     setelah banner disimpan ($form->putaran). --}}
@php
  $model = $type . '.' . $isian;
  $idGalat = $isian . '-' . $type . '-galat';
  $ada = $pratinjau && ! $errors->has($model);
@endphp
<div class="adm-unggah adm-unggah--banner" style="--maks-tampil: {{ $maks }}px" wire:key="unggah-{{ $isian }}-{{ $type }}-{{ $form->putaran }}"
  x-data="{ unggah: false, kemajuan: 0 }"
  x-on:livewire-upload-start="unggah = true; kemajuan = 0"
  x-on:livewire-upload-progress="kemajuan = $event.detail.progress"
  x-on:livewire-upload-finish="unggah = false" x-on:livewire-upload-error="unggah = false"
  x-on:livewire-upload-cancel="unggah = false">
  <label class="adm-unggah__pratinjau adm-unggah__petak">
    <input wire:model="{{ $model }}" type="file" accept="image/jpeg,image/png,image/webp"
      aria-label="{{ $ada ? 'Ganti' : 'Pilih' }} {{ $nama }}"
      @error($model) aria-invalid="true" aria-describedby="{{ $idGalat }}" @enderror>
    @if ($ada)
      <img src="{{ $pratinjau }}" alt="Pratinjau {{ $nama }}">
    @else
      <span class="adm-unggah__kosong">
        <x-ikon name="image-plus" />
        <span class="adm-unggah__teks">
          <span>{{ $kosong }}</span>
          <span class="adm-unggah__ajak">Ketuk untuk memilih gambar</span>
        </span>
      </span>
    @endif
  </label>

  <div class="adm-kemajuan" x-show="unggah" x-cloak role="progressbar" aria-label="Mengunggah {{ $nama }}"
    x-bind:aria-valuenow="kemajuan" aria-valuemin="0" aria-valuemax="100">
    <span x-bind:style="`width: ${kemajuan}%`"></span>
  </div>

  @if ($ada || ($tambahan ?? null))
    <div class="adm-unggah__baris">
      @if ($ada)
        @if ($ukuran)
          <span class="adm-unggah__ukuran">{{ $ukuran[0] }} × {{ $ukuran[1] }} px</span>
        @endif
        <span class="adm-unggah__petunjuk">Ketuk gambar untuk menggantinya.</span>
      @endif
      {{ $tambahan ?? '' }}
    </div>
  @endif

  <p class="adm-bantuan">Saran rasio <strong>{{ $rasio }}</strong>, misalnya {{ $contoh }}. Ukuran piksel bebas. JPG, PNG, atau WebP, maksimal {{ $maksGambarMb }} MB.
    {{ $keterangan ?? '' }}</p>
  @if ($ada && ($peringatan ?? null))
    <p class="adm-peringatan" id="{{ $isian }}-{{ $type }}-catatan"><x-ikon name="triangle-alert" /> <span>{{ $peringatan }}</span></p>
  @endif
  @error($model)
    <p class="adm-galat" id="{{ $idGalat }}"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
  @enderror
</div>
