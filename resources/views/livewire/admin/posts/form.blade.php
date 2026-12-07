@php
  // Bilah alat editor per kelompok: [ikon, label, aksi klik, status aktif (aria-pressed), syarat nonaktif].
  $alatEditor = [
      [
          ['heading-2', 'Judul bagian (H2)', "run('toggleHeading', { level: 2 })", "isActive('heading', { level: 2 })"],
          ['heading-3', 'Subjudul (H3)', "run('toggleHeading', { level: 3 })", "isActive('heading', { level: 3 })"],
      ],
      [
          ['bold', 'Tebal', "run('toggleBold')", "isActive('bold')"],
          ['italic', 'Miring', "run('toggleItalic')", "isActive('italic')"],
          ['underline', 'Garis bawah', "run('toggleUnderline')", "isActive('underline')"],
          ['strikethrough', 'Coret', "run('toggleStrike')", "isActive('strike')"],
      ],
      [
          ['list', 'Daftar poin', "run('toggleBulletList')", "isActive('bulletList')"],
          ['list-ordered', 'Daftar bernomor', "run('toggleOrderedList')", "isActive('orderedList')"],
          ['quote', 'Kutipan', "run('toggleBlockquote')", "isActive('blockquote')"],
          ['minus', 'Garis pemisah', "run('setHorizontalRule')", null],
      ],
      [
          ['align-left', 'Rata kiri', "run('setTextAlign', 'left')", "isAligned('left')"],
          ['align-center', 'Rata tengah', "run('setTextAlign', 'center')", "isAligned('center')"],
          ['align-right', 'Rata kanan', "run('setTextAlign', 'right')", "isAligned('right')"],
          ['align-justify', 'Rata kiri-kanan', "run('setTextAlign', 'justify')", "isAligned('justify')"],
      ],
      [
          ['link', 'Tautan', 'setLink()', "isActive('link')"],
          ['image', 'Sisipkan gambar', 'pickImage()', null, 'uploading'],
          ['youtube', 'Sisipkan video YouTube', 'addYoutube()', null],
      ],
      [
          ['undo-2', 'Urungkan', "run('undo')", null],
          ['redo-2', 'Ulangi', "run('redo')", null],
      ],
  ];
  $adaSampul = ($image && ! $errors->has('image')) || ($post?->image && ! $removeImage);
  $awalanSlug = preg_replace('#^https?://#', '', rtrim(url('/'), '/')) . '/';
@endphp
{{-- jagaPerubahan: konfirmasi bila halaman di-refresh/ditutup atau pindah menu saat ada perubahan yang belum disimpan. --}}
<form wire:submit="save" class="adm-tumpuk" novalidate
  x-data="jagaPerubahan(@js($post ? 'Perubahan berita belum disimpan. Tinggalkan halaman ini?' : 'Berita yang sedang ditulis belum disimpan. Tinggalkan halaman ini?'))">
  <x-admin.kepala :judul="$post ? 'Sunting berita' : 'Tulis berita'"
    :keterangan="$post ? 'Perubahan langsung tampil di portal setelah disimpan.' : 'Isi judul, tulis beritanya, lalu simpan untuk menerbitkan.'"
    :kembali="route('admin.posts.index')" kembali-label="Daftar berita">
    @if ($post)
      <x-slot:aksi>
        <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="adm-tombol adm-tombol--sekunder"><x-ikon
            name="external-link" /> Lihat di situs</a>
      </x-slot:aksi>
    @endif
  </x-admin.kepala>

  @include('livewire.admin.partials.flash')

  @if ($errors->any())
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
          <div wire:ignore x-data="richEditor({ placeholder: 'Tulis isi berita di sini…' })" class="adm-editor">
            <div class="adm-editor__alat" role="toolbar" aria-label="Format isi berita">
              @foreach ($alatEditor as $kelompok)
                @if (! $loop->first)
                  <span class="adm-editor__pisah" aria-hidden="true"></span>
                @endif
                {{-- Satu kelompok tidak terpecah saat bilah alat membungkus di layar sempit. --}}
                <span class="adm-editor__grup">
                @foreach ($kelompok as $a)
                  <button type="button" x-on:click="{{ $a[2] }}" title="{{ $a[1] }}" aria-label="{{ $a[1] }}"
                    @if ($a[3]) x-bind:aria-pressed="{{ $a[3] }} ? 'true' : 'false'" aria-pressed="false" @endif
                    x-bind:disabled="!ready{{ isset($a[4]) ? ' || ' . $a[4] : '' }}">
                    <x-ikon :name="$a[0]" />
                  </button>
                @endforeach
                </span>
              @endforeach
              <span class="adm-catatan" x-show="uploading" x-cloak role="status">&nbsp;Mengunggah gambar…</span>
              <input type="file" x-ref="imageInput" accept="image/jpeg,image/png,image/webp" hidden
                x-on:change="uploadImage($event)">
            </div>
            <div class="adm-editor__muat" x-show="!ready">Memuat editor…</div>
            <div x-ref="editor" class="adm-editor__isi"></div>
          </div>
          @error('editorImage')
            <p class="adm-galat"><x-ikon name="circle-alert" /> <span>Gambar di isi berita: {{ $message }}</span></p>
          @enderror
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
          <x-admin.isian label="Tanggal terbit" untuk="publishedAt" wajib
            bantuan="Berita diurutkan menurut tanggal ini di portal.">
            <input wire:model="publishedAt" id="publishedAt" type="datetime-local" class="adm-masukan">
          </x-admin.isian>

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

  {{-- Satu-satunya tombol simpan: menempel di bawah layar sehingga selalu terjangkau, di desktop maupun ponsel. --}}
  <div class="adm-bilah-simpan">
    <p class="adm-bilah-simpan__status" role="status">
      @if ($post)
        <span wire:dirty><span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span> Ada perubahan yang belum disimpan.</span>
        <span wire:dirty.remove><span class="adm-simbol" aria-hidden="true"></span> Tersimpan, belum ada perubahan.</span>
      @else
        <span><span class="adm-simbol adm-simbol--baru" aria-hidden="true"></span> Berita baru, terbit setelah disimpan.</span>
      @endif
    </p>
    <div class="adm-bilah-simpan__aksi">
      <a href="{{ route('admin.posts.index') }}" wire:navigate class="adm-tombol adm-tombol--hantu">Batal</a>
      <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="save, image, editorImage">
        <x-ikon name="save" />
        <span wire:loading.remove wire:target="save">{{ $post ? 'Simpan perubahan' : 'Simpan & terbitkan' }}</span>
        <span wire:loading wire:target="save">Menyimpan…</span>
      </button>
    </div>
  </div>
</form>
