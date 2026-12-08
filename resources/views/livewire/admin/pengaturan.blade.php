<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="settings" judul="Pengaturan" keterangan="Batas ukuran dan kompres gambar untuk semua unggahan di panel, alamat situs berita lama, cadangan database, dan pembersihan media tak terpakai." />

  {{-- Batas unggahan dan media tak terpakai di kiri; sumber sistem lama dan cadangan database di kanan. Satu kolom di layar sempit. --}}
  <div class="adm-kisi adm-kisi--dua">
    <div class="adm-tumpuk">
      <form wire:submit="save" class="adm-tumpuk" novalidate>
        <section class="adm-kartu">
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

        <section class="adm-kartu">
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

      {{-- Media tak terpakai: dibersihkan otomatis sekali sehari tanpa cron (App\Support\MediaTakTerpakai); tombol
           di sini menjalankannya saat itu juga setelah dikonfirmasi di dialog bersama di layout. --}}
      <section id="media" class="adm-kartu">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul">Media tak terpakai <small>Gambar dan lampiran yang tidak dipakai berita mana pun.</small></h2>
        </div>
        <div class="adm-kartu__isi adm-form">
          <dl class="adm-rincian">
            <div>
              <dt>Pembersihan otomatis</dt>
              <dd>{{ $mediaOtomatis ? 'Sekali sehari, saat situs dibuka' : 'Dimatikan' }}</dd>
            </div>
            <div>
              <dt>Terakhir dibersihkan</dt>
              <dd>
                @if ($mediaTerakhir)
                  <time datetime="{{ $mediaTerakhir['waktu']->toIso8601String() }}">{{ $mediaTerakhir['waktu']->translatedFormat('j M Y, H.i') }}</time>
                  {{ $mediaTerakhir['cara'] }}:
                  @if ($mediaTerakhir['jumlah'] > 0)
                    {{ number_format($mediaTerakhir['jumlah'], 0, ',', '.') }} berkas dihapus ({{ \App\Support\CadanganDatabase::ukuranTeks($mediaTerakhir['bita']) }})
                  @else
                    tidak ada yang perlu dihapus
                  @endif
                @else
                  Belum ada pembersihan
                @endif
              </dd>
            </div>
          </dl>

          <p class="adm-bantuan">Berkas tertinggal bila berita batal disimpan, gambar atau lampiran dicabut dari isi, atau berita dihapus. Berkas berumur kurang dari {{ \App\Support\MediaTakTerpakai::UMUR_MIN_JAM }} jam dilewati supaya berita yang sedang ditulis tidak kehilangan gambarnya.</p>
        </div>
        <div class="adm-kartu__kaki">
          <button type="button" class="adm-tombol adm-tombol--sekunder" wire:loading.attr="disabled" wire:target="bersihkanMedia"
            x-on:click="$dispatch('konfirmasi', {
              judul: 'Bersihkan media tak terpakai?',
              pesan: 'Gambar dan lampiran yang tidak dipakai berita mana pun dan berumur lebih dari {{ \App\Support\MediaTakTerpakai::UMUR_MIN_JAM }} jam dihapus dari server. Penghapusan ini tidak bisa dibatalkan.',
              tombol: 'Ya, bersihkan',
              aksi: () => $wire.bersihkanMedia(),
            })">
            <x-ikon name="trash-2" />
            <span wire:loading.remove wire:target="bersihkanMedia">Bersihkan sekarang</span>
            <span wire:loading wire:target="bersihkanMedia">Membersihkan…</span>
          </button>
        </div>
      </section>
    </div>

    <div class="adm-tumpuk">
      {{-- Alamat baru hanya bisa disimpan setelah Cek koneksi berhasil ($domainTercek). `diketik` mematikan tombol
           Simpan alamat begitu isiannya diubah, tanpa menunggu server; server menolak juga bila dilewati. --}}
      <form wire:submit="simpanSumber" id="sumber-lama" class="adm-kartu" novalidate
        x-data="{ diketik: false }" x-on:sumber-dicek.window="diketik = false">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul">Sistem lama (WordPress) <small>Sumber berita untuk menu Berita, Ambil dari sistem lama.</small></h2>
        </div>
        <div class="adm-kartu__isi adm-form">
          <x-admin.isian label="Alamat situs lama" untuk="domainLama" wajib
            bantuan="Alamat utama situs WordPress lama. Berita diambil dari alamat ini ditambah /wp-json/wp/v2. Untuk menggantinya, isi alamat baru lalu tekan Cek koneksi; alamat bisa disimpan setelah terhubung.">
            <input id="domainLama" type="url" class="adm-masukan" wire:model.blur="domainLama" x-on:input="diketik = true"
              placeholder="https://berita.kendarikota.go.id" inputmode="url" autocomplete="off" spellcheck="false"
              @error('domainLama') aria-invalid="true" aria-describedby="domainLama-galat" @enderror>
          </x-admin.isian>

          @if ($hasilCek)
            {{-- Hasil cek milik alamat yang tadi dicek: disembunyikan begitu isiannya diubah. --}}
            <div @class(['adm-info' => $hasilCek[0], 'adm-pemberitahuan' => ! $hasilCek[0]]) role="status" x-show="! diketik">
              <x-ikon :name="$hasilCek[0] ? 'circle-check' : 'circle-alert'" />
              <span>{{ $hasilCek[1] }}</span>
            </div>
          @endif
        </div>
        <div class="adm-kartu__kaki">
          <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="cekSumber" wire:loading.attr="disabled"
            wire:target="cekSumber">
            <x-ikon name="link" />
            <span wire:loading.remove wire:target="cekSumber">Cek koneksi</span>
            <span wire:loading wire:target="cekSumber">Memeriksa…</span>
          </button>
          <button type="submit" class="adm-tombol" @disabled($domainTercek === null)
            x-bind:disabled="diketik || $wire.domainTercek === null">
            <x-ikon name="save" />
            <span wire:loading.remove wire:target="simpanSumber">Simpan alamat</span>
            <span wire:loading wire:target="simpanSumber">Menyimpan…</span>
          </button>
        </div>
      </form>

      {{-- Cadangan database: kata sandi diperiksa di sini, berkasnya dialirkan Admin\CadanganController. Peramban
           dibawa ke alamat unduhan lewat peristiwa "unduh-cadangan"; karena jawabannya lampiran, halaman ini tetap
           terbuka, lalu disegarkan sekali supaya baris "Terakhir diunduh" ikut berganti. --}}
      @if ($cadanganDidukung)
        <form wire:submit="unduhCadangan" id="cadangan" class="adm-kartu" novalidate
          x-on:unduh-cadangan.window="window.location.assign($event.detail.url); setTimeout(() => $el.isConnected && $wire.$refresh(), 6000)">
          <div class="adm-kartu__kepala">
            <h2 class="adm-kartu__judul">Cadangan database <small>Salinan semua berita, kategori, pengguna, dan pengaturan dalam satu berkas.</small></h2>
          </div>
          <div class="adm-kartu__isi adm-form">
            <dl class="adm-rincian">
              @if ($cadanganRingkasan)
                <div>
                  <dt>Isi database</dt>
                  <dd>{{ number_format($cadanganRingkasan['tabel'], 0, ',', '.') }} tabel, sekitar {{ \App\Support\CadanganDatabase::ukuranTeks($cadanganRingkasan['bita']) }}</dd>
                </div>
              @endif
              <div>
                <dt>Terakhir diunduh</dt>
                <dd>
                  @if ($cadanganTerakhir)
                    <time datetime="{{ $cadanganTerakhir['waktu']->toIso8601String() }}">{{ $cadanganTerakhir['waktu']->translatedFormat('j M Y, H.i') }}</time>@if ($cadanganTerakhir['oleh'] !== '') oleh {{ $cadanganTerakhir['oleh'] }}@endif
                  @else
                    Belum pernah
                  @endif
                </dd>
              </div>
            </dl>

            <x-admin.isian label="Kata sandi Anda" untuk="sandiCadangan" wajib
              bantuan="Diminta setiap kali mengunduh, karena berkas cadangan memuat data akun semua pengguna.">
              <x-admin.sandi id="sandiCadangan" wire:model="sandiCadangan" autocomplete="current-password" />
            </x-admin.isian>

            <p class="adm-bantuan">Gambar dan berkas unggahan tidak ikut dicadangkan. Berkas cadangan dipulihkan lewat menu Import di phpMyAdmin dan menimpa tabel yang sama di database tujuan.</p>
          </div>
          <div class="adm-kartu__kaki">
            <button type="submit" class="adm-tombol" wire:loading.attr="disabled" wire:target="unduhCadangan">
              <x-ikon name="download" />
              <span wire:loading.remove wire:target="unduhCadangan">Unduh cadangan</span>
              <span wire:loading wire:target="unduhCadangan">Memeriksa…</span>
            </button>
          </div>
        </form>
      @else
        <section id="cadangan" class="adm-kartu">
          <div class="adm-kartu__kepala">
            <h2 class="adm-kartu__judul">Cadangan database <small>Salinan semua berita, kategori, pengguna, dan pengaturan dalam satu berkas.</small></h2>
          </div>
          <div class="adm-kartu__isi">
            <div class="adm-pemberitahuan" role="status">
              <x-ikon name="circle-alert" />
              <span>Cadangan dari panel hanya tersedia untuk database MySQL, MariaDB, atau SQLite. Cadangkan database ini dengan alat bawaan servernya.</span>
            </div>
          </div>
        </section>
      @endif
    </div>
  </div>
</div>
