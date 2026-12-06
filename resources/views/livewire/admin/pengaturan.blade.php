<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala judul="Pengaturan" keterangan="Batas ukuran unggahan dan kompres gambar untuk semua unggahan di panel." />

  <form wire:submit="save" class="adm-tumpuk" novalidate>
    <section class="adm-kartu adm-kartu--sempit">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul">Unggahan gambar <small>Sampul berita dan gambar di isi berita.</small></h2>
      </div>
      <div class="adm-kartu__isi adm-form adm-form--dua">
        <x-admin.isian label="Maksimal ukuran gambar (MB)" untuk="gambarMb" wajib
          bantuan="JPG, PNG, dan WebP. 1 sampai {{ $plafonGambar }} MB.">
          <input id="gambarMb" type="number" class="adm-masukan" wire:model="gambarMb" min="1" max="{{ $plafonGambar }}"
            step="1" inputmode="numeric" style="max-width: 10rem"
            @error('gambarMb') aria-invalid="true" aria-describedby="gambarMb-galat" @enderror>
        </x-admin.isian>

        <x-admin.isian label="Kompres gambar" galat="kompres"
          bantuan="Gambar disimpan sebagai WebP yang jauh lebih ringan. Bila hasilnya tidak lebih kecil, berkas asli yang disimpan.">
          <label class="adm-centang-baris">
            <input type="checkbox" class="adm-centang" wire:model.live="kompres"> Kompres ke WebP saat diunggah
          </label>
        </x-admin.isian>

        <x-admin.isian label="Lebar maksimal (px)" untuk="lebarMaks" wajib
          bantuan="Gambar yang lebih lebar diperkecil. {{ \App\Support\PengaturanUnggah::LEBAR_MIN }} sampai {{ \App\Support\PengaturanUnggah::LEBAR_MAKS }} px.">
          <input id="lebarMaks" type="number" class="adm-masukan" wire:model="lebarMaks"
            min="{{ \App\Support\PengaturanUnggah::LEBAR_MIN }}" max="{{ \App\Support\PengaturanUnggah::LEBAR_MAKS }}" step="1"
            inputmode="numeric" style="max-width: 10rem" @disabled(! $kompres)
            @error('lebarMaks') aria-invalid="true" aria-describedby="lebarMaks-galat" @enderror>
        </x-admin.isian>

        <x-admin.isian label="Kualitas WebP (%)" untuk="kualitas" wajib
          bantuan="Makin tinggi makin tajam dan makin berat. Disarankan 80 sampai 85.">
          <input id="kualitas" type="number" class="adm-masukan" wire:model="kualitas"
            min="{{ \App\Support\PengaturanUnggah::KUALITAS_MIN }}" max="{{ \App\Support\PengaturanUnggah::KUALITAS_MAKS }}" step="1"
            inputmode="numeric" style="max-width: 10rem" @disabled(! $kompres)
            @error('kualitas') aria-invalid="true" aria-describedby="kualitas-galat" @enderror>
        </x-admin.isian>
      </div>
    </section>

    <section class="adm-kartu adm-kartu--sempit">
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul">Unggahan berkas <small>Dokumen seperti PDF, DOCX, XLSX, ZIP.</small></h2>
      </div>
      <div class="adm-kartu__isi adm-form adm-form--dua">
        <x-admin.isian label="Maksimal ukuran berkas (MB)" untuk="berkasMb" wajib
          bantuan="1 sampai {{ $plafonBerkas }} MB.">
          <input id="berkasMb" type="number" class="adm-masukan" wire:model="berkasMb" min="1" max="{{ $plafonBerkas }}"
            step="1" inputmode="numeric" style="max-width: 10rem"
            @error('berkasMb') aria-invalid="true" aria-describedby="berkasMb-galat" @enderror>
        </x-admin.isian>
      </div>
      <div class="adm-kartu__kaki">
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="save">
          <x-ikon name="save" />
          <span wire:loading.remove wire:target="save">Simpan pengaturan</span>
          <span wire:loading wire:target="save">Menyimpan…</span>
        </button>
      </div>
    </section>
  </form>
</div>
