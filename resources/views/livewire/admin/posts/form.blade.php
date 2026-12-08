@php
  // Bilah alat editor per kelompok: [ikon, label, aksi klik, status aktif (aria-pressed), syarat nonaktif].
  $alatEditor = [
      [
          ['bold', 'Tebal (Ctrl+B)', "run('toggleBold')", "isActive('bold')"],
          ['italic', 'Miring (Ctrl+I)', "run('toggleItalic')", "isActive('italic')"],
          ['underline', 'Garis bawah (Ctrl+U)', "run('toggleUnderline')", "isActive('underline')"],
          ['strikethrough', 'Coret', "run('toggleStrike')", "isActive('strike')"],
          ['superscript', 'Pangkat atas, seperti m²', "run('toggleSuperscript')", "isActive('superscript')"],
          ['subscript', 'Indeks bawah, seperti H₂O', "run('toggleSubscript')", "isActive('subscript')"],
          ['remove-formatting', 'Hapus format', 'hapusFormat()', null],
      ],
      [
          ['list', 'Daftar poin', "run('toggleBulletList')", "isActive('bulletList')"],
          ['list-ordered', 'Daftar bernomor', "run('toggleOrderedList')", "isActive('orderedList')"],
          ['quote', 'Kutipan', "run('toggleBlockquote')", "isActive('blockquote')"],
          ['minus', 'Garis pemisah', "run('setHorizontalRule')", null],
      ],
      [
          ['align-left', 'Rata kiri', "ratakan('left')", "isAligned('left')"],
          ['align-center', 'Rata tengah', "ratakan('center')", "isAligned('center')"],
          ['align-right', 'Rata kanan', "ratakan('right')", "isAligned('right')"],
          ['align-justify', 'Rata kiri-kanan', "ratakan('justify')", "isAligned('justify')", 'mediaTerpilih()'],
      ],
      [
          ['link', 'Tautan (Ctrl+K)', 'bukaTautan()', "isActive('link') || panel === 'tautan'"],
          ['image', 'Sisipkan gambar', 'pilihGambar()', null, 'unggah.aktif'],
          ['images', 'Sisipkan galeri gambar', 'pilihGaleri()', null, 'unggah.aktif'],
          ['youtube', 'Sisipkan video YouTube', 'bukaVideo()', "panel === 'video'"],
          ['table', 'Sisipkan tabel', "run('insertTable', { rows: 3, cols: 3, withHeaderRow: true })", "isActive('table')"],
          ['paperclip', 'Lampirkan berkas', 'pilihBerkas()', null, 'unggah.aktif'],
      ],
  ];
  // Urungkan dan ulangi berdiri paling depan, sebelum pilihan gaya teks.
  $alatRiwayat = [
      ['undo-2', 'Urungkan (Ctrl+Z)', "run('undo')", null, "!bisa('undo')"],
      ['redo-2', 'Ulangi (Ctrl+Y)', "run('redo')", null, "!bisa('redo')"],
  ];
  // Tombol perataan dan lebar di bilah konteks gambar dan video.
  $rataMedia = [['kiri', 'align-left', 'Rata kiri, teks mengalir di kanannya'], ['tengah', 'align-center', 'Rata tengah'], ['kanan', 'align-right', 'Rata kanan, teks mengalir di kirinya']];
  $lebarMedia = [25, 50, 75, 100];
  $ekstensiBerkas = \App\Livewire\Admin\Posts\Form::EKSTENSI_BERKAS;
  // Galat unggahan di editor tampil di dalam editor; bukan tanda berita gagal disimpan.
  $galatSimpan = collect($errors->keys())->reject(fn ($kunci) => str_starts_with($kunci, 'editorImage') || str_starts_with($kunci, 'editorFile'))->isNotEmpty();
  $adaSampul = ($image && ! $errors->has('image')) || ($post?->image && ! $removeImage);
  $awalanSlug = preg_replace('#^https?://#', '', rtrim(url('/'), '/')) . '/';
  // Berita yang belum terbit: berita baru atau draf. Tombol utamanya "Terbitkan", bukan "Simpan perubahan".
  $draf = (bool) $post?->isDraft();
  $terbit = $post && ! $draf;
@endphp
{{-- jagaPerubahan: konfirmasi bila halaman di-refresh/ditutup atau pindah menu saat ada perubahan yang belum disimpan.
     Enter di isian teks memilih jalan yang aman: berita yang belum terbit disimpan sebagai draf, bukan langsung diterbitkan. --}}
<form wire:submit="{{ $terbit ? 'save' : 'saveDraft' }}" class="adm-tumpuk" novalidate
  x-data="jagaPerubahan(@js($post ? 'Perubahan berita belum disimpan. Tinggalkan halaman ini?' : 'Berita yang sedang ditulis belum disimpan. Tinggalkan halaman ini?'))">
  <x-admin.kepala ikon="newspaper" :judul="$post ? 'Sunting berita' : 'Tulis berita'"
    :keterangan="$terbit ? 'Perubahan langsung tampil di portal setelah disimpan.' : ($draf ? 'Draf ini belum tampil di portal. Terbitkan bila sudah siap.' : 'Isi judul dan tulis beritanya, lalu terbitkan atau simpan dulu sebagai draf.')"
    :kembali="route('admin.posts.index')" kembali-label="Daftar berita">
    @if ($terbit)
      <x-slot:aksi>
        <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon
            name="external-link" /> Lihat di situs</a>
      </x-slot:aksi>
    @endif
  </x-admin.kepala>

  @include('livewire.admin.partials.flash')

  @if ($galatSimpan)
    <div class="adm-pemberitahuan" role="alert">
      <x-ikon name="circle-alert" />
      <span>Berita belum tersimpan. Periksa isian yang ditandai merah di bawah.</span>
    </div>
  @endif

  <div class="adm-kisi adm-kisi--utama adm-kisi--rentang">
    {{-- Kolom utama: judul, alamat, isi --}}
    <section class="adm-kartu" aria-label="Isi berita">
      <div class="adm-kartu__isi adm-form">
        <x-admin.isian label="Judul berita" untuk="title" wajib>
          <input wire:model.live.blur="title" id="title" type="text" class="adm-masukan adm-masukan--judul"
            placeholder="Contoh: Wali Kota Kendari Resmikan Taman Kota Baru" autocomplete="off"
            @error('title') aria-invalid="true" aria-describedby="title-galat" @enderror>
        </x-admin.isian>

        <x-admin.isian label="Alamat berita" untuk="slug" wajib
          :bantuan="$post ? 'Mengubah alamat berita yang sudah terbit membuat tautan lama yang sudah dibagikan tidak berlaku.' : 'Terisi otomatis dari judul. Boleh diubah sebelum disimpan.'">
          <div class="adm-awalan">
            <span>{{ $awalanSlug }}</span>
            <input wire:model.live.blur="slug" id="slug" type="text" placeholder="judul-berita" autocomplete="off"
              spellcheck="false" @error('slug') aria-invalid="true" aria-describedby="slug-galat" @enderror>
          </div>
        </x-admin.isian>

        <x-admin.isian class="adm-isian--rentang" label="Isi berita" galat="content" wajib>
          <div wire:ignore class="adm-editor" x-bind:class="{ 'adm-editor--penuh': penuh }"
            x-data="richEditor({ placeholder: 'Tulis isi berita di sini…', maksGambarMb: @js($maksGambarMb), maksBerkasMb: @js($maksBerkasMb), ekstensiBerkas: @js($ekstensiBerkas) })"
            x-on:keydown.escape="tekanEscape($event)">
            {{-- Bilah alat, panel isian, dan bilah konteks menempel bersama di atas isi saat digulir. --}}
            <div class="adm-editor__kepala" x-on:keydown.enter="enterDiIsian($event)">
              <div class="adm-editor__alat" role="toolbar" aria-label="Format isi berita">
                <span class="adm-editor__grup">
                  @foreach ($alatRiwayat as $a)
                    <button type="button" x-on:click="{{ $a[2] }}" title="{{ $a[1] }}" aria-label="{{ $a[1] }}"
                      x-bind:disabled="!ready || {{ $a[4] }}">
                      <x-ikon :name="$a[0]" />
                    </button>
                  @endforeach
                </span>
                <span class="adm-editor__pisah" aria-hidden="true"></span>
                <select class="adm-editor__gaya" aria-label="Gaya teks" title="Gaya teks" x-bind:value="gaya()"
                  x-on:change="aturGaya($event.target.value)" x-bind:disabled="!ready">
                  <option value="p">Paragraf</option>
                  <option value="2">Judul bagian</option>
                  <option value="3">Subjudul</option>
                  <option value="4">Subjudul kecil</option>
                </select>
                @foreach ($alatEditor as $kelompok)
                  <span class="adm-editor__pisah" aria-hidden="true"></span>
                  {{-- Satu kelompok tidak terpecah saat bilah alat membungkus di layar sempit. --}}
                  <span class="adm-editor__grup">
                  @foreach ($kelompok as $a)
                    <button type="button" x-on:click="{{ $a[2] }}" title="{{ $a[1] }}" aria-label="{{ $a[1] }}"
                      @if ($a[3]) x-bind:aria-pressed="({{ $a[3] }}) ? 'true' : 'false'" aria-pressed="false" @endif
                      x-bind:disabled="!ready{{ isset($a[4]) ? ' || ' . $a[4] : '' }}">
                      <x-ikon :name="$a[0]" />
                    </button>
                  @endforeach
                  </span>
                @endforeach
                <span class="adm-editor__grup adm-editor__grup--ujung">
                  <button type="button" x-on:click="alihPenuh()" x-bind:disabled="!ready"
                    x-bind:aria-pressed="penuh ? 'true' : 'false'" aria-pressed="false"
                    x-bind:title="penuh ? 'Keluar dari layar penuh (Esc)' : 'Layar penuh'"
                    x-bind:aria-label="penuh ? 'Keluar dari layar penuh' : 'Layar penuh'" aria-label="Layar penuh">
                    <span x-show="!penuh"><x-ikon name="maximize-2" /></span>
                    <span x-show="penuh" x-cloak><x-ikon name="minimize-2" /></span>
                  </button>
                </span>
              </div>

              {{-- Panel tautan: alamat dan teks yang ditampilkan. --}}
              <div class="adm-editor__panel" x-show="panel === 'tautan'" x-cloak role="group" aria-label="Tautan">
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Alamat tautan</span>
                  <input type="text" inputmode="url" x-ref="tautanUrl" x-model="tautan.url" placeholder="https://… atau /category/berita"
                    autocomplete="off" spellcheck="false" x-bind:aria-invalid="tautan.galat ? 'true' : 'false'">
                </label>
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Teks yang ditampilkan</span>
                  <input type="text" x-model="tautan.teks" placeholder="Kosongkan untuk menampilkan alamatnya" autocomplete="off">
                </label>
                <label class="adm-editor__centang">
                  <input type="checkbox" class="adm-centang" x-model="tautan.tabBaru"> Buka di tab baru
                </label>
                <div class="adm-editor__panel-aksi">
                  <button type="button" class="adm-tombol adm-tombol--kecil" x-on:click="simpanTautan()">
                    <span x-text="tautan.ada ? 'Perbarui tautan' : 'Pasang tautan'"></span>
                  </button>
                  <button type="button" class="adm-tombol adm-tombol--kecil adm-tombol--sekunder" x-show="tautan.ada"
                    x-on:click="hapusTautan()"><x-ikon name="unlink" /> Lepas tautan</button>
                  <button type="button" class="adm-tombol adm-tombol--kecil adm-tombol--hantu" x-on:click="tutupPanel()">Batal</button>
                </div>
                <p class="adm-galat adm-editor__panel-galat" x-show="tautan.galat" role="alert"><x-ikon name="circle-alert" />
                  <span x-text="tautan.galat"></span></p>
              </div>

              {{-- Panel video YouTube. --}}
              <div class="adm-editor__panel" x-show="panel === 'video'" x-cloak role="group" aria-label="Video YouTube">
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Alamat video YouTube</span>
                  <input type="text" inputmode="url" x-ref="videoUrl" x-model="video.url" placeholder="https://www.youtube.com/watch?v=…"
                    autocomplete="off" spellcheck="false" x-bind:aria-invalid="video.galat ? 'true' : 'false'">
                </label>
                <div class="adm-editor__panel-aksi">
                  <button type="button" class="adm-tombol adm-tombol--kecil" x-on:click="simpanVideo()">Sisipkan video</button>
                  <button type="button" class="adm-tombol adm-tombol--kecil adm-tombol--hantu" x-on:click="tutupPanel()">Batal</button>
                </div>
                <p class="adm-galat adm-editor__panel-galat" x-show="video.galat" role="alert"><x-ikon name="circle-alert" />
                  <span x-text="video.galat"></span></p>
              </div>

              {{-- Panel lampiran: berkas yang baru dipilih menunggu di sini sampai namanya dipastikan. --}}
              <div class="adm-editor__panel" x-show="panel === 'lampiran'" x-cloak role="group" aria-label="Lampiran berkas">
                <label class="adm-editor__isian adm-editor__isian--lebar adm-editor__isian--berakhiran">
                  <span>Nama berkas</span>
                  <input type="text" x-ref="lampiranNama" x-model="lampiran.nama" maxlength="120" autocomplete="off" spellcheck="false"
                    x-bind:placeholder="lampiran.asli" aria-describedby="lampiran-bantuan">
                  <span aria-hidden="true" x-text="'.' + lampiran.ekstensi"></span>
                </label>
                <div class="adm-editor__panel-aksi">
                  <button type="button" class="adm-tombol adm-tombol--kecil" x-on:click="simpanLampiran()"><x-ikon name="paperclip" />
                    Lampirkan</button>
                  <button type="button" class="adm-tombol adm-tombol--kecil adm-tombol--sekunder" x-on:click="pakaiNamaAsli()"
                    x-bind:disabled="lampiran.nama.trim() === lampiran.asli"><x-ikon name="undo-2" /> Pakai nama asli</button>
                  <button type="button" class="adm-tombol adm-tombol--kecil adm-tombol--hantu" x-on:click="tutupPanel()">Batal</button>
                </div>
                <p class="adm-bantuan adm-editor__panel-ket" id="lampiran-bantuan">
                  Nama ini tampil di tautan lampiran dan menjadi nama berkas saat diunduh. Nama asli:
                  <strong x-text="lampiran.asli + '.' + lampiran.ekstensi"></strong> (<span x-text="lampiran.ukuran"></span>).
                </p>
              </div>

              {{-- Bilah konteks: pengaturan benda yang sedang dipilih di isi berita. --}}
              <div class="adm-editor__konteks" x-show="!panel && konteks() === 'gambar'" x-cloak role="group" aria-label="Pengaturan gambar">
                <strong class="adm-editor__benda"><x-ikon name="image" /> Gambar</strong>
                <span class="adm-editor__pilih" role="group" aria-label="Perataan gambar">
                  @foreach ($rataMedia as [$nilai, $ikon, $label])
                    <button type="button" title="{{ $label }}" aria-label="{{ $label }}" x-on:click="atur({ rata: '{{ $nilai }}' })"
                      x-bind:aria-pressed="atr().rata === '{{ $nilai }}' ? 'true' : 'false'"><x-ikon :name="$ikon" /></button>
                  @endforeach
                </span>
                <span class="adm-editor__pilih" role="group" aria-label="Lebar gambar">
                  @foreach ($lebarMedia as $persen)
                    <button type="button" x-on:click="aturLebar({{ $persen }})" aria-label="Lebar {{ $persen }} persen"
                      x-bind:aria-pressed="atr().lebar === {{ $persen }} ? 'true' : 'false'">{{ $persen }}%</button>
                  @endforeach
                </span>
                <label class="adm-editor__isian adm-editor__isian--angka">
                  <span>Lebar</span>
                  <input type="number" min="20" max="100" step="1" inputmode="numeric" x-bind:value="atr().lebar"
                    x-on:change="aturLebar($event.target.value)">
                  <span aria-hidden="true">%</span>
                </label>
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Keterangan</span>
                  <input type="text" x-bind:value="atr().keterangan" x-on:input="atur({ keterangan: $event.target.value })"
                    placeholder="Tampil di bawah gambar">
                </label>
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Teks alternatif</span>
                  <input type="text" x-bind:value="atr().alt" x-on:input="atur({ alt: $event.target.value })"
                    placeholder="Isi gambar, untuk pembaca layar">
                </label>
                <span class="adm-editor__konteks-aksi">
                  <button type="button" class="adm-editor__tk" x-on:click="pilihGambar(true)" x-bind:disabled="unggah.aktif"><x-ikon
                      name="replace" /> Ganti</button>
                  <button type="button" class="adm-editor__tk adm-editor__tk--bahaya" x-on:click="hapusTerpilih()"><x-ikon
                      name="trash-2" /> Hapus</button>
                </span>
              </div>

              <div class="adm-editor__konteks" x-show="!panel && konteks() === 'video'" x-cloak role="group" aria-label="Pengaturan video">
                <strong class="adm-editor__benda"><x-ikon name="youtube" /> Video</strong>
                <span class="adm-editor__pilih" role="group" aria-label="Perataan video">
                  @foreach ($rataMedia as [$nilai, $ikon, $label])
                    <button type="button" title="{{ $label }}" aria-label="{{ $label }}" x-on:click="atur({ rata: '{{ $nilai }}' })"
                      x-bind:aria-pressed="atr().rata === '{{ $nilai }}' ? 'true' : 'false'"><x-ikon :name="$ikon" /></button>
                  @endforeach
                </span>
                <span class="adm-editor__pilih" role="group" aria-label="Lebar video">
                  @foreach ($lebarMedia as $persen)
                    <button type="button" x-on:click="aturLebar({{ $persen }})" aria-label="Lebar {{ $persen }} persen"
                      x-bind:aria-pressed="atr().lebar === {{ $persen }} ? 'true' : 'false'">{{ $persen }}%</button>
                  @endforeach
                </span>
                <label class="adm-editor__isian adm-editor__isian--angka">
                  <span>Lebar</span>
                  <input type="number" min="20" max="100" step="1" inputmode="numeric" x-bind:value="atr().lebar"
                    x-on:change="aturLebar($event.target.value)">
                  <span aria-hidden="true">%</span>
                </label>
                <span class="adm-editor__konteks-aksi">
                  <button type="button" class="adm-editor__tk adm-editor__tk--bahaya" x-on:click="hapusTerpilih()"><x-ikon
                      name="trash-2" /> Hapus</button>
                </span>
              </div>

              <div class="adm-editor__konteks" x-show="!panel && konteks() === 'galeri'" x-cloak role="group" aria-label="Pengaturan galeri">
                <strong class="adm-editor__benda"><x-ikon name="images" /> Galeri</strong>
                <span class="adm-editor__berlabel">
                  <span class="adm-editor__ket" aria-hidden="true">Kolom</span>
                  <span class="adm-editor__pilih" role="group" aria-label="Jumlah kolom">
                    @foreach ([1, 2, 3, 4, 5, 6] as $kolom)
                      <button type="button" x-on:click="atur({ kolom: {{ $kolom }} })" aria-label="{{ $kolom }} kolom"
                        x-bind:aria-pressed="atr().kolom === {{ $kolom }} ? 'true' : 'false'">{{ $kolom }}</button>
                    @endforeach
                  </span>
                </span>
                <button type="button" class="adm-editor__tk" x-on:click="pilihGaleri(true)" x-bind:disabled="unggah.aktif"><x-ikon
                    name="image-plus" /> Tambah gambar</button>
                <span class="adm-editor__sekat" aria-hidden="true"></span>
                <span class="adm-editor__ket" x-text="`Gambar ${galeriAktif() + 1} dari ${atr().gambar?.length ?? 0}`"
                  title="Seret gambar di galeri untuk mengubah urutannya, atau pakai tombol geser di sebelah ini."></span>
                <span class="adm-editor__pilih" role="group" aria-label="Urutan gambar">
                  <button type="button" title="Geser ke depan" aria-label="Geser gambar ke depan" x-on:click="geserGambar(-1)"
                    x-bind:disabled="galeriAktif() === 0"><x-ikon name="chevron-left" /></button>
                  <button type="button" title="Geser ke belakang" aria-label="Geser gambar ke belakang" x-on:click="geserGambar(1)"
                    x-bind:disabled="galeriAktif() >= (atr().gambar?.length ?? 0) - 1"><x-ikon name="chevron-right" /></button>
                </span>
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Keterangan</span>
                  <input type="text" x-bind:value="gambarAktif().keterangan" x-on:input="aturGambarGaleri({ keterangan: $event.target.value })"
                    placeholder="Tampil di bawah gambar ini">
                </label>
                <label class="adm-editor__isian adm-editor__isian--lebar">
                  <span>Teks alternatif</span>
                  <input type="text" x-bind:value="gambarAktif().alt" x-on:input="aturGambarGaleri({ alt: $event.target.value })"
                    placeholder="Isi gambar, untuk pembaca layar">
                </label>
                <span class="adm-editor__konteks-aksi">
                  <button type="button" class="adm-editor__tk adm-editor__tk--bahaya" x-on:click="hapusGambarGaleri()"><x-ikon
                      name="x" /> Buang gambar ini</button>
                  <button type="button" class="adm-editor__tk adm-editor__tk--bahaya" x-on:click="hapusTerpilih()"><x-ikon
                      name="trash-2" /> Hapus galeri</button>
                </span>
              </div>

              <div class="adm-editor__konteks" x-show="!panel && konteks() === 'tabel'" x-cloak role="group" aria-label="Pengaturan tabel">
                <strong class="adm-editor__benda"><x-ikon name="table" /> Tabel</strong>
                <span class="adm-editor__pilih" role="group" aria-label="Baris">
                  <button type="button" x-on:click="run('addRowBefore')" title="Tambah baris di atas"><x-ikon name="arrow-up" /> Baris</button>
                  <button type="button" x-on:click="run('addRowAfter')" title="Tambah baris di bawah"><x-ikon name="arrow-down" /> Baris</button>
                  <button type="button" x-on:click="run('deleteRow')" title="Hapus baris ini"><x-ikon name="minus" /> Baris</button>
                </span>
                <span class="adm-editor__pilih" role="group" aria-label="Kolom">
                  <button type="button" x-on:click="run('addColumnBefore')" title="Tambah kolom di kiri"><x-ikon name="arrow-left" /> Kolom</button>
                  <button type="button" x-on:click="run('addColumnAfter')" title="Tambah kolom di kanan"><x-ikon name="arrow-right" /> Kolom</button>
                  <button type="button" x-on:click="run('deleteColumn')" title="Hapus kolom ini"><x-ikon name="minus" /> Kolom</button>
                </span>
                <button type="button" class="adm-editor__tk" x-on:click="run('toggleHeaderRow')"><x-ikon name="rows-3" /> Baris judul</button>
                <button type="button" class="adm-editor__tk" x-on:click="run('mergeOrSplit')" x-bind:disabled="!bisa('mergeOrSplit')"><x-ikon
                    name="columns-3" /> Gabung atau pisah sel</button>
                <span class="adm-editor__konteks-aksi">
                  <button type="button" class="adm-editor__tk adm-editor__tk--bahaya" x-on:click="run('deleteTable')"><x-ikon
                      name="trash-2" /> Hapus tabel</button>
                </span>
              </div>

              <div class="adm-editor__konteks" x-show="!panel && konteks() === 'tautan'" x-cloak role="group" aria-label="Tautan terpilih">
                <strong class="adm-editor__benda"><x-ikon name="link" /> Tautan</strong>
                <a class="adm-editor__alamat" target="_blank" rel="noopener noreferrer" x-bind:href="alamatTautan()"
                  x-text="alamatTautan()"></a>
                <span class="adm-editor__konteks-aksi">
                  <button type="button" class="adm-editor__tk" x-on:click="bukaTautan()"><x-ikon name="pencil" /> Ubah</button>
                  <button type="button" class="adm-editor__tk adm-editor__tk--bahaya" x-on:click="hapusTautan()"><x-ikon
                      name="unlink" /> Lepas tautan</button>
                </span>
              </div>

              {{-- Unggahan berjalan dan galat unggahan, tepat di tempat mata sedang bekerja. --}}
              <div class="adm-editor__unggah" x-show="unggah.aktif" x-cloak role="status">
                <span x-text="`${unggah.label}… ${unggah.persen}%`"></span>
                <span class="adm-kemajuan" aria-hidden="true"><span x-bind:style="`width: ${unggah.persen}%`"></span></span>
              </div>
              <div class="adm-editor__galat" x-show="galat" x-cloak role="alert">
                <x-ikon name="circle-alert" />
                <span x-text="galat"></span>
                <button type="button" x-on:click="galat = ''" aria-label="Tutup pesan"><x-ikon name="x" /></button>
              </div>
            </div>

            <div class="adm-editor__muat" x-show="!ready">Memuat editor…</div>
            <div x-ref="editor" class="adm-editor__isi"></div>

            <div class="adm-editor__kaki">
              <span x-text="`${hitung().kata.toLocaleString('id-ID')} kata · sekitar ${hitung().menit} menit baca`">0 kata</span>
              <span class="adm-editor__petunjuk">Seret gambar ke sini atau tempel dari papan klip. Klik gambar untuk mengatur lebar dan
                perataannya.</span>
            </div>

            <input type="file" x-ref="masukanGambar" accept="image/jpeg,image/png,image/webp" hidden
              x-on:change="dariMasukan($event, 'gambar')">
            <input type="file" x-ref="masukanGaleri" accept="image/jpeg,image/png,image/webp" multiple hidden
              x-on:change="dariMasukan($event, 'galeri')">
            <input type="file" x-ref="masukanBerkas" accept="{{ collect($ekstensiBerkas)->map(fn ($e) => '.' . $e)->join(',') }},image/jpeg,image/png,image/webp" hidden
              x-on:change="dariMasukan($event, 'berkas')">
          </div>
          <p class="adm-bantuan">Gambar JPG, PNG, atau WebP maksimal {{ $maksGambarMb }} MB{{ $kompresAktif ? ', otomatis dikompres ke WebP' : '' }}.
            Lampiran {{ strtoupper(collect($ekstensiBerkas)->join(', ')) }} maksimal {{ $maksBerkasMb }} MB.</p>
        </x-admin.isian>
      </div>
    </section>

    {{-- Kolom samping: penerbitan, sampul, kategori --}}
    <aside class="adm-samping adm-samping--statis" aria-label="Pengaturan berita">
      @if ($post?->isImported())
        <section class="adm-kartu" aria-labelledby="judul-asal">
          <div class="adm-kartu__kepala">
            <h2 class="adm-kartu__judul" id="judul-asal">Asal berita</h2>
            <span class="adm-lencana adm-lencana--info">{{ $post->sourceLabel() }}</span>
          </div>
          <div class="adm-kartu__isi adm-form">
            @if ($post->pending_media > 0)
              <p class="adm-bantuan">Diambil dari situs lama lewat API WordPress. {{ $post->pending_media }} gambar atau
                berkasnya belum tersalin ke portal ini dan masih dimuat dari
                {{ $post->source_url ? parse_url($post->source_url, PHP_URL_HOST) : 'situs lama' }}. Salin lewat tombol
                Unduh gambar di halaman Ambil dari sistem lama.</p>
            @else
              <p class="adm-bantuan">Diambil dari situs lama lewat API WordPress. Sampul dan gambar di isi berita sudah
                disalin ke portal ini.</p>
            @endif
            @if ($post->source_url)
              <a href="{{ $post->source_url }}" target="_blank" rel="noopener noreferrer" class="adm-kartu__tautan">Lihat
                berita asli <x-ikon name="external-link" /></a>
            @endif
          </div>
        </section>
      @endif

      <section class="adm-kartu">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul">Penerbitan</h2>
        </div>
        <div class="adm-kartu__isi adm-form">
          @if ($terbit)
            <x-admin.isian label="Tanggal terbit" untuk="publishedAt" wajib
              bantuan="Berita diurutkan menurut tanggal ini di portal.">
              <input wire:model="publishedAt" id="publishedAt" type="datetime-local" class="adm-masukan">
            </x-admin.isian>
          @else
            <x-admin.isian label="Tanggal terbit" untuk="publishedAt" opsional
              bantuan="Kosongkan agar memakai waktu saat berita diterbitkan. Isi bila tanggalnya perlu ditentukan sendiri, misalnya untuk berita kegiatan yang sudah lewat.">
              <input wire:model="publishedAt" id="publishedAt" type="datetime-local" class="adm-masukan">
            </x-admin.isian>
          @endif

          @if ($authors->isNotEmpty())
            <x-admin.isian label="Penulis" untuk="userId" wajib>
              <select wire:model="userId" id="userId" class="adm-masukan adm-pilihan">
                <option value="">Pilih penulis</option>
                @foreach ($authors as $author)
                  <option value="{{ $author->id }}">{{ $author->name }}</option>
                @endforeach
              </select>
            </x-admin.isian>
          @endif
        </div>
      </section>

      <section class="adm-kartu">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul">Gambar sampul <small>Tampil di kartu berita dan saat dibagikan.</small></h2>
        </div>
        <div class="adm-kartu__isi">
          <div class="adm-unggah" x-data="{ unggah: false, kemajuan: 0 }"
            x-on:livewire-upload-start="unggah = true; kemajuan = 0"
            x-on:livewire-upload-progress="kemajuan = $event.detail.progress"
            x-on:livewire-upload-finish="unggah = false" x-on:livewire-upload-error="unggah = false"
            x-on:livewire-upload-cancel="unggah = false">
            <div class="adm-unggah__pratinjau">
              @if ($image && ! $errors->has('image'))
                <img src="{{ $image->temporaryUrl() }}" alt="Pratinjau gambar sampul baru">
              @elseif ($post?->image && ! $removeImage)
                <img src="{{ $post->thumbUrl(640) }}" alt="Gambar sampul saat ini">
              @else
                <div class="adm-unggah__kosong">
                  <x-ikon name="image-plus" />
                  <span>Belum ada gambar sampul</span>
                </div>
              @endif
            </div>

            <div class="adm-kemajuan" x-show="unggah" x-cloak role="progressbar" aria-label="Mengunggah gambar"
              x-bind:aria-valuenow="kemajuan" aria-valuemin="0" aria-valuemax="100">
              <span x-bind:style="`width: ${kemajuan}%`"></span>
            </div>

            <div class="adm-unggah__baris">
              <label class="adm-tombol adm-tombol--sekunder adm-tombol--kecil adm-unggah__pilih">
                <input wire:model="image" type="file" accept="image/jpeg,image/png,image/webp"
                  @error('image') aria-invalid="true" @enderror>
                <x-ikon name="image-plus" /> {{ $adaSampul ? 'Ganti gambar' : 'Pilih gambar' }}
              </label>
              @if ($post?->image && ! $image)
                <label class="adm-centang-baris">
                  <input wire:model.live="removeImage" type="checkbox" class="adm-centang"> Hapus sampul
                </label>
              @endif
            </div>

            <p class="adm-bantuan">JPG, PNG, atau WEBP, maksimal {{ $maksGambarMb }} MB{{ $kompresAktif ? '; otomatis dikompres ke WebP' : '' }}. Tanpa sampul, portal memakai lambang Kota
              Kendari.</p>
            @error('image')
              <p class="adm-galat"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
            @enderror
          </div>
        </div>
      </section>

      <section class="adm-kartu">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul" id="judul-kategori">Kategori</h2>
        </div>
        <div class="adm-kartu__isi">
          @if ($categories->isEmpty())
            <p class="adm-bantuan">Belum ada kategori. Admin dapat menambahkannya di menu Kategori.</p>
          @else
            <div class="adm-opsi" role="group" aria-labelledby="judul-kategori">
              @foreach ($categories as $category)
                <label wire:key="kat-{{ $category->id }}">
                  <input wire:model="categoryIds" type="checkbox" value="{{ $category->id }}">
                  <span class="adm-zona adm-zona--{{ $category->zona() }}">{{ $category->name }}</span>
                </label>
              @endforeach
            </div>
          @endif
          @error('categoryIds.*')
            <p class="adm-galat"><x-ikon name="circle-alert" /> <span>{{ $message }}</span></p>
          @enderror
        </div>
      </section>
    </aside>
  </div>

  {{-- Bilah simpan menempel di bawah layar sehingga selalu terjangkau, di desktop maupun ponsel.
       Berita yang belum terbit: "Simpan draf" dan "Terbitkan". Berita yang sudah terbit: "Jadikan draf" dan "Simpan perubahan". --}}
  <div class="adm-bilah-simpan">
    <p class="adm-bilah-simpan__status" role="status">
      @if ($post)
        <span wire:dirty><span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span> Ada perubahan yang belum disimpan.</span>
        @if ($draf)
          <span wire:dirty.remove><span class="adm-simbol adm-simbol--baru" aria-hidden="true"></span> Draf tersimpan, belum tampil di portal.</span>
        @else
          <span wire:dirty.remove><span class="adm-simbol" aria-hidden="true"></span> Terbit di portal, belum ada perubahan.</span>
        @endif
      @else
        <span><span class="adm-simbol adm-simbol--baru" aria-hidden="true"></span> Berita baru, belum disimpan.</span>
      @endif
    </p>
    <div class="adm-bilah-simpan__aksi">
      <a href="{{ route('admin.posts.index') }}" wire:navigate class="adm-tombol adm-tombol--hantu">Batal</a>
      @if ($terbit)
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:loading.attr="disabled"
          wire:target="save, saveDraft, image, editorImage, editorImages, editorFile"
          x-on:click="$dispatch('konfirmasi', {
            judul: 'Jadikan draf?',
            pesan: 'Berita ini ditarik dari portal dan tidak bisa dibuka pembaca sampai diterbitkan lagi. Perubahan yang sedang Anda buat ikut disimpan.',
            tombol: 'Ya, jadikan draf',
            jenis: 'tarik',
            aksi: () => $wire.saveDraft(),
          })">
          <x-ikon name="eye-off" />
          <span wire:loading.remove wire:target="saveDraft">Jadikan draf</span>
          <span wire:loading wire:target="saveDraft">Menyimpan…</span>
        </button>
        <button type="submit" class="adm-tombol" wire:loading.attr="disabled"
          wire:target="save, saveDraft, image, editorImage, editorImages, editorFile">
          <x-ikon name="save" />
          <span wire:loading.remove wire:target="save">Simpan perubahan</span>
          <span wire:loading wire:target="save">Menyimpan…</span>
        </button>
      @else
        <button type="submit" class="adm-tombol adm-tombol--sekunder" wire:loading.attr="disabled"
          wire:target="save, saveDraft, image, editorImage, editorImages, editorFile">
          <x-ikon name="save" />
          <span wire:loading.remove wire:target="saveDraft">Simpan draf</span>
          <span wire:loading wire:target="saveDraft">Menyimpan…</span>
        </button>
        <button type="button" class="adm-tombol" wire:click="save" wire:loading.attr="disabled"
          wire:target="save, saveDraft, image, editorImage, editorImages, editorFile">
          <x-ikon name="send" />
          <span wire:loading.remove wire:target="save">Terbitkan</span>
          <span wire:loading wire:target="save">Menerbitkan…</span>
        </button>
      @endif
    </div>
  </div>
</form>
