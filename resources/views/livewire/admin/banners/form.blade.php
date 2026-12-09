{{-- Isi satu tab di halaman Banner (livewire/admin/banners/index): isian satu banner di kiri, denah letaknya di
     kanan. $type: jenis banner sekaligus nama form-nya di komponen (App\Livewire\Admin\Banners\IsianBanner), jadi
     wire:model dan kunci galatnya berawalan jenis itu ("lebar.title"); $form: form-nya; $banner: banner yang
     tersimpan. Halaman memuat dua isi tab sekaligus, jadi semua id diberi akhiran jenisnya. Nama dan status banner
     ada di tabnya, tombol simpan di bilah bawah halaman. --}}
@use('App\Support\TempatBanner')
@php
  $id = fn (string $nama) => $nama . '-' . $type;
  $kunci = fn (string $nama) => $type . '.' . $nama;
  $nama = $jenis['label'];
  $namaKecil = \Illuminate\Support\Str::lcfirst($nama);
@endphp
<div class="adm-kartu__isi adm-banner">
  <div class="adm-form">
    <x-admin.isian label="Gambar" :galat="false" wajib>
      @include('livewire.admin.banners.unggah', [
          'isian' => 'image',
          'nama' => 'gambar ' . $namaKecil,
          'pratinjau' => $pratinjau,
          'ukuran' => $ukuran,
          'kosong' => 'Belum ada gambar',
          'rasio' => TempatBanner::rasio($type),
          'contoh' => TempatBanner::contoh($type),
          'maks' => TempatBanner::lebarTampil($type),
          'peringatan' => $catatan,
      ])
    </x-admin.isian>

    @if ($lebar)
      <x-admin.isian label="Gambar untuk HP" :galat="false" opsional>
        @include('livewire.admin.banners.unggah', [
            'isian' => 'mobileImage',
            'nama' => 'gambar ' . $namaKecil . ' untuk HP',
            'pratinjau' => $pratinjauHp,
            'ukuran' => $ukuranHp,
            'kosong' => 'Belum ada gambar untuk HP',
            'rasio' => TempatBanner::rasio($type, true),
            'contoh' => TempatBanner::contoh($type, true),
            'maks' => TempatBanner::lebarTampil($type, true),
            'peringatan' => $catatanHp,
            'keterangan' => 'Tanpa gambar ini, gambar di atas dikecilkan selebar layar HP sehingga tulisannya sulit dibaca.',
            'tambahan' => $adaHpLama && ! $form->mobileImage
                ? new \Illuminate\Support\HtmlString('<label class="adm-centang-baris"><input wire:model.live="' . $kunci('removeMobileImage') . '" type="checkbox" class="adm-centang"> Hapus gambar HP</label>')
                : null,
        ])
      </x-admin.isian>
    @endif

    <x-admin.isian label="Keterangan gambar" :untuk="$id('title')" :galat="false" wajib :class="$errors->has($kunci('title')) ? 'galat' : ''"
      bantuan="Isi banner dalam beberapa kata. Dibacakan pembaca layar bagi pengunjung yang tidak melihat gambarnya.">
      <input wire:model="{{ $kunci('title') }}" id="{{ $id('title') }}" type="text" class="adm-masukan" maxlength="150" autocomplete="off"
        placeholder="Contoh: Bayar PBB sebelum 31 Desember"
        @error($kunci('title')) aria-invalid="true" aria-describedby="{{ $id('title') }}-galat" @enderror>
      @error($kunci('title'))
        <p class="adm-galat" id="{{ $id('title') }}-galat"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
      @enderror
    </x-admin.isian>

    <x-admin.isian label="Tautan" :untuk="$id('url')" :galat="false" opsional :class="$errors->has($kunci('url')) ? 'galat' : ''"
      bantuan="Alamat yang dibuka saat banner diklik. Kosongkan bila banner hanya untuk dilihat.">
      <input wire:model="{{ $kunci('url') }}" id="{{ $id('url') }}" type="text" inputmode="url" class="adm-masukan" maxlength="500"
        autocomplete="off" spellcheck="false" placeholder="https://… atau /category/berita"
        @error($kunci('url')) aria-invalid="true" aria-describedby="{{ $id('url') }}-galat" @enderror>
      @error($kunci('url'))
        <p class="adm-galat" id="{{ $id('url') }}-galat"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
      @enderror
    </x-admin.isian>

    <x-admin.isian bantuan="Tanpa centang, gambar tetap tersimpan di sini tetapi tidak tampil di situs.">
      <label class="adm-centang-baris">
        <input type="checkbox" class="adm-centang" wire:model="{{ $kunci('active') }}"> Tayangkan di situs
      </label>
    </x-admin.isian>

    <x-admin.isian
      bantuan="Menampilkan tulisan kecil “Iklan” di atas banner agar pembaca bisa membedakannya dari berita. Biarkan kosong untuk informasi Pemkot sendiri.">
      <label class="adm-centang-baris">
        <input type="checkbox" class="adm-centang" wire:model="{{ $kunci('labeled') }}"> Tandai sebagai iklan
      </label>
    </x-admin.isian>

    {{-- Menghapus berlaku untuk banner di tab ini saja dan langsung dijalankan, tidak menunggu tombol simpan. --}}
    @if ($banner)
      <div class="adm-banner__hapus">
        <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil adm-tombol--hapus"
          wire:loading.attr="disabled" wire:target="save, hapus"
          x-on:click="$dispatch('konfirmasi', {
            judul: @js('Hapus ' . $namaKecil . '?'),
            pesan: @js($nama . ' beserta gambarnya akan dihapus dan tidak tampil lagi di situs. Untuk menyembunyikannya sementara, cukup lepas centang “Tayangkan di situs”.'),
            tombol: 'Ya, hapus banner',
            aksi: () => $wire.hapus(@js($type)),
          })"><x-ikon name="trash-2" /> Hapus {{ $namaKecil }}</button>
      </div>
    @endif
  </div>

  <div class="adm-banner__tampil" role="group" aria-labelledby="{{ $id('tampil') }}">
    <div class="adm-banner__tampil-kepala">
      <h3 id="{{ $id('tampil') }}">Tampil di</h3>
      <p class="adm-bantuan">{{ $jenis['ket'] }} Petak kuning menunjukkan letaknya di layar desktop dan HP.</p>
    </div>

    <div class="adm-banner__denah">
      @foreach ($jenis['halaman'] as $halaman => $letak)
        <div class="adm-banner__halaman" wire:key="{{ $id('denah-' . $halaman) }}">
          <div class="adm-banner__halaman-kepala">
            <h4>{{ TempatBanner::HALAMAN[$halaman] }}</h4>
            @if ($alamat[$halaman])
              <a href="{{ $alamat[$halaman] }}" class="adm-kartu__tautan"
                aria-label="Buka halaman {{ TempatBanner::HALAMAN[$halaman] }} di situs">Buka halaman <x-ikon name="external-link" /></a>
            @endif
          </div>

          <x-admin.denah :halaman="$halaman" :tempat="[$type => [
              'sorot' => true,
              'gambar' => $errors->has($kunci('image')) ? null : $pratinjau,
              'gambarHp' => $errors->has($kunci('mobileImage')) ? null : $pratinjauHp,
          ]]" />

          <p class="adm-banner__letak">{{ $letak }}{{ $lebar ? '' : '; di HP turun ke bawah isi halaman' }}.</p>
        </div>
      @endforeach
    </div>
  </div>
</div>
