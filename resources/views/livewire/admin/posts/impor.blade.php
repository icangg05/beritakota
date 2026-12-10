@use('App\Livewire\Admin\Posts\Impor')
@use('App\Support\ImporWordpress')
@use('App\Support\SumberWordpress')
@php
  $berjalan = $status === Impor::BERJALAN;
  $mediaBerjalan = $statusMedia === Impor::BERJALAN;
  // Selama salah satu proses berjalan, isian dan tombol proses lainnya dikunci.
  $sibuk = $berjalan || $mediaBerjalan;
  $tanggal = fn (string $t) => \Illuminate\Support\Carbon::parse($t)->translatedFormat('j M Y');
  $angka = fn (int $n) => number_format($n, 0, ',', '.');
  $lencana = [
      ImporWordpress::BARU => ['adm-lencana--sukses', 'Baru'],
      ImporWordpress::DIPERBARUI => ['adm-lencana--info', 'Diperbarui'],
      ImporWordpress::DILEWATI => ['', 'Dilewati'],
  ];
  $jenisMedia = ['sampul' => 'Sampul', 'gambar' => 'Gambar', 'berkas' => 'Dokumen'];
  // Ada yang gagal bukan karena gangguan situs lama (melewati batas ukuran, jenis tidak dikenali): mencoba lagi saja
  // tidak akan menyalinnya.
  $perluTindakan = $tertunda->contains(fn ($post) => in_array(false, array_column($sebabMedia[$post->id] ?? [], 'sementara'), true));
  $adaMedia = $jumlahTertunda > 0 || $statusMedia !== '';
@endphp
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala ikon="inbox" judul="Ambil dari sistem lama"
    keterangan="Salin berita dari situs WordPress lama ke portal ini menurut tanggal terbitnya. Gambar dan dokumennya ikut diunduh dan disimpan di portal ini."
    :kembali="route('admin.posts.index')" kembali-label="Daftar berita" />

  {{-- Kartu gambar yang masih di situs lama berada di kolom kanan form; tanpa kartu itu form tetap selebar nyaman.
       Pembungkusnya selalu dirender agar morph Livewire tidak membangun ulang form saat kartu muncul atau hilang. --}}
  <div @class(['adm-kisi adm-kisi--impor' => $adaMedia])>
    <form wire:submit="mulai" @class(['adm-kartu', 'adm-kartu--sempit' => ! $adaMedia]) novalidate>
      <div class="adm-kartu__kepala">
        <h2 class="adm-kartu__judul">Rentang tanggal terbit
          <small>Semua berita yang terbit di situs lama pada rentang ini diambil. Maksimal {{ ImporWordpress::MAKS_TAHUN }} tahun.</small>
        </h2>
      </div>

      <div class="adm-kartu__isi adm-form adm-form--dua">
        <x-admin.isian class="penuh" label="Situs lama"
          bantuan="Diambil lewat REST API WordPress: {{ SumberWordpress::api($domain) }}/posts">
          <p class="adm-impor-sumber">
            <a href="{{ $domain }}" target="_blank" rel="noopener">{{ SumberWordpress::host($domain) }}</a>
            @can('manageSettings')
              <a href="{{ route('admin.settings') }}#sumber-lama" wire:navigate class="adm-kartu__tautan">Ubah alamat
                <x-ikon name="arrow-right" /></a>
            @endcan
          </p>
        </x-admin.isian>

        <x-admin.isian label="Dari tanggal" untuk="dari" wajib>
          <input id="dari" type="date" class="adm-masukan" wire:model="dari" max="{{ now()->toDateString() }}"
            @disabled($sibuk) @error('dari') aria-invalid="true" aria-describedby="dari-galat" @enderror>
        </x-admin.isian>

        <x-admin.isian label="Sampai tanggal" untuk="sampai" wajib>
          <input id="sampai" type="date" class="adm-masukan" wire:model="sampai" max="{{ now()->toDateString() }}"
            @disabled($sibuk) @error('sampai') aria-invalid="true" aria-describedby="sampai-galat" @enderror>
        </x-admin.isian>

        <div class="penuh adm-impor-cepat" role="group" aria-label="Isi rentang dengan cepat">
          <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil" wire:click="pakaiBulan('ini')"
            @disabled($sibuk)><x-ikon name="calendar-days" /> Bulan ini</button>
          <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil" wire:click="pakaiBulan('lalu')"
            @disabled($sibuk)><x-ikon name="calendar-days" /> Bulan lalu</button>
        </div>

        <x-admin.isian class="penuh" label="Pilihan" :galat="false"
          bantuan="Kategori lama yang belum ada di portal otomatis ditambahkan. Jumlah dibaca dan dibagikan ikut dibawa dari situs lama. Gambar dikompres seperti unggahan di editor; yang sudah tidak ada di situs lama dibuang dari berita.">
          <div class="adm-impor-opsi">
            <label class="adm-centang-baris">
              <input type="checkbox" class="adm-centang" wire:model.live="lewatiSampah" @disabled($sibuk)>
              <span>Lewati pos tanpa kategori dan tanpa gambar sampul
                <small class="adm-catatan">Pola pos sampah (judi daring dan sejenisnya) yang disusupkan ke situs lama.</small></span>
            </label>
            <label class="adm-centang-baris">
              <input type="checkbox" class="adm-centang" wire:model.live="perbarui" @disabled($sibuk)>
              <span>Perbarui berita yang sudah pernah diambil
                <small class="adm-catatan">Judul, isi, sampul, dan kategori ditimpa data situs lama; suntingan di portal ini hilang. Gambar dan berkas lama yang tidak lagi dipakai dibersihkan begitu selesai.</small></span>
            </label>
          </div>
        </x-admin.isian>

        @if ($galatCek)
          <div class="penuh adm-pemberitahuan" role="alert">
            <x-ikon name="circle-alert" />
            <span>Jumlah berita belum bisa dicek. {{ $galatCek }}</span>
          </div>
        @elseif ($cek)
          @php
            $akanDiambil = $cek['baru'] + ($lewatiSampah ? 0 : $cek['sampah']);
            $akanDiperbarui = $perbarui ? $cek['sudah_ada'] : 0;
          @endphp
          <section class="penuh adm-impor-cek" aria-labelledby="judul-cek" wire:key="cek-{{ $cek['dari'] }}-{{ $cek['sampai'] }}">
            <h3 class="adm-impor-cek__judul" id="judul-cek">
              {{ $angka($cek['total']) }} berita terbit di situs lama
              <small>{{ $tanggal($cek['dari']) }} sampai {{ $tanggal($cek['sampai']) }}, {{ SumberWordpress::host($cek['domain']) }}</small>
            </h3>
            <div class="adm-angka">
              <div class="adm-angka__sel">
                <span class="adm-angka__label"><strong>Akan ditambahkan</strong><span class="adm-angka__ket">Berita baru di portal</span></span>
                <span class="adm-angka__nilai">{{ $angka($akanDiambil) }}</span>
              </div>
              <div class="adm-angka__sel">
                <span class="adm-angka__label"><strong>Sudah ada di portal</strong>
                  <span class="adm-angka__ket">{{ $perbarui ? 'Diperbarui dengan data situs lama' : 'Dilewati' }}</span></span>
                <span class="adm-angka__nilai">{{ $angka($cek['sudah_ada']) }}</span>
              </div>
              <div class="adm-angka__sel">
                <span class="adm-angka__label"><strong>Diduga pos sampah</strong>
                  <span class="adm-angka__ket">{{ $lewatiSampah ? 'Dilewati' : 'Ikut diambil' }}</span></span>
                <span class="adm-angka__nilai">{{ $angka($cek['sampah']) }}</span>
              </div>
              @if ($cek['bentrok'] > 0)
                <div class="adm-angka__sel">
                  <span class="adm-angka__label"><strong>Alamat bentrok</strong>
                    <span class="adm-angka__ket">Alamatnya sudah dipakai berita lain; dilewati</span></span>
                  <span class="adm-angka__nilai">{{ $angka($cek['bentrok']) }}</span>
                </div>
              @endif
            </div>
            <p class="adm-impor-cek__kategori">
              @if ($cek['kategori_baru'])
                <x-ikon name="tag" />
                <span>{{ count($cek['kategori_baru']) }} kategori baru akan ditambahkan: {{ implode(', ', $cek['kategori_baru']) }}.</span>
              @else
                <x-ikon name="circle-check" />
                <span>Semua kategorinya sudah ada di portal.</span>
              @endif
            </p>
          </section>
        @endif
      </div>

      <div class="adm-kartu__kaki adm-impor-kaki">
        <p class="adm-catatan">{{ $angka($jumlahImpor) }} berita dari sistem lama sudah ada di portal.</p>
        <div class="adm-impor-kaki__aksi">
          <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="cekJumlah" @disabled($sibuk)
            wire:loading.attr="disabled" wire:target="cekJumlah, mulai">
            <x-ikon name="search" />
            <span wire:loading.remove wire:target="cekJumlah">Cek jumlah</span>
            <span wire:loading wire:target="cekJumlah">Menghitung…</span>
          </button>
          <button type="submit" class="adm-tombol" @disabled($sibuk) wire:loading.attr="disabled" wire:target="mulai, cekJumlah">
            <x-ikon name="inbox" />
            <span>{{ $berjalan ? 'Sedang mengambil…' : ($cek && $akanDiambil + $akanDiperbarui > 0 ? 'Ambil ' . $angka($akanDiambil + $akanDiperbarui) . ' berita' : 'Ambil berita') }}</span>
          </button>
        </div>
      </div>
    </form>

    @if ($adaMedia)
      <section class="adm-kartu" aria-labelledby="judul-media"
        x-data="jagaPerubahan('Pengunduhan gambar masih berjalan dan akan berhenti bila halaman ini ditinggalkan. Tinggalkan halaman?')"
        x-effect="kotor = $wire.statusMedia === @js(Impor::BERJALAN)">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul" id="judul-media">Gambar yang masih di situs lama
            <small>Berita yang diambil sebelum gambar ikut diunduh, atau yang unduhannya gagal. Unduh gambar menyalin gambar dan dokumennya ke portal ini.</small>
          </h2>
        </div>

        <div class="adm-kartu__isi adm-tumpuk adm-impor-kemajuan">
          <p class="adm-impor-status" role="status" aria-live="polite">
            @switch($statusMedia)
              @case(Impor::BERJALAN)
                <span class="adm-simbol adm-simbol--baru" aria-hidden="true"></span>
                Mengunduh gambar berita {{ $angka(min($media['diproses'] + 1, $media['total'])) }} dari {{ $angka($media['total']) }}…
              @break
              @case(Impor::SELESAI)
                <span class="adm-simbol" aria-hidden="true"></span>
                Selesai. {{ $angka($media['diproses']) }} berita diperiksa.
              @break
              @case(Impor::BERHENTI)
                <span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span>
                Dihentikan. Lanjutkan untuk mengunduh sisanya.
              @break
              @default
                <span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span>
                {{ $angka($jumlahTertunda) }} berita masih memuat gambar atau berkas dari {{ SumberWordpress::host($domain) }}.
            @endswitch
          </p>

          @if ($statusMedia !== '')
            @php
              $persenMedia = $media['total'] > 0 ? min(100, (int) floor($media['diproses'] / $media['total'] * 100)) : 100;
            @endphp
            <div class="adm-kemajuan" role="progressbar" aria-label="Kemajuan pengunduhan gambar" aria-valuemin="0"
              aria-valuemax="100" aria-valuenow="{{ $persenMedia }}">
              <span style="width: {{ $persenMedia }}%"></span>
            </div>
            <p class="adm-catatan">
              {{ $angka($media['lokal']) }} gambar/berkas disalin ke portal
              @if ($media['hilang'] > 0)
                &middot; {{ $angka($media['hilang']) }} sudah tidak ada di situs lama
              @endif
              @if ($media['gagal'] > 0)
                &middot; {{ $angka($media['gagal']) }} gagal diunduh
              @endif
            </p>
            {{-- Diperbarui tiap langkah (beberapa berita) selesai. --}}
            <x-admin.perkiraan-waktu :waktu="$waktuMedia" />
          @endif

          @if ($statusMedia === Impor::SELESAI && $jumlahTertunda > 0)
            <div class="adm-pemberitahuan" role="status">
              <x-ikon name="circle-alert" />
              @if ($perluTindakan)
                <span>{{ $angka($jumlahTertunda) }} berita di bawah ini masih memuat gambar atau berkas dari situs lama; sebabnya tertulis di tiap berita. Sebagian tidak akan tersalin hanya dengan mencoba lagi. Bila ukurannya melewati batas, naikkan batas unggah di
                  @can('manageSettings')
                    <a href="{{ route('admin.settings') }}" wire:navigate>Pengaturan</a>
                  @else
                    Pengaturan
                  @endcan
                  lalu coba lagi. Untuk sebab lain, buka beritanya dan unggah sendiri gambar atau berkasnya.</span>
              @else
                <span>{{ $angka($jumlahTertunda) }} berita di bawah ini masih memuat gambar atau berkas dari situs lama karena situs lama sedang bermasalah. Coba lagi beberapa saat lagi.</span>
              @endif
            </div>
          @endif
        </div>

        @if ($tertunda->isNotEmpty())
          <ul class="adm-daftar adm-impor-riwayat" aria-label="Berita yang masih memuat gambar atau berkas dari situs lama">
            @foreach ($tertunda as $post)
              <li wire:key="tertunda-{{ $post->id }}">
                <div class="adm-daftar__baris">
                  <span class="adm-daftar__teks">
                    <a href="{{ route('admin.posts.edit', $post->id) }}" wire:navigate><strong>{{ $post->title }}</strong></a>
                    @forelse ($sebabMedia[$post->id] ?? [] as $gagal)
                      <small>
                        @if ($gagal['nama'])
                          {{ $jenisMedia[$gagal['jenis']] ?? 'Berkas' }}
                          <a href="{{ $gagal['url'] }}" target="_blank" rel="noopener noreferrer" class="adm-impor-berkas">{{ $gagal['nama'] }}</a>:
                        @endif
                        {{ $gagal['sebab'] }}
                      </small>
                    @empty
                      <small>{{ $mediaBerjalan ? 'Menunggu giliran.' : 'Gambar atau berkasnya belum disalin ke portal ini.' }}</small>
                    @endforelse
                  </span>
                  @if ($post->source_url)
                    <a href="{{ $post->source_url }}" target="_blank" rel="noopener noreferrer" class="adm-daftar__nilai adm-kartu__tautan"
                      aria-label="Buka berita asli &quot;{{ $post->title }}&quot; di situs lama (tab baru)">Asli <x-ikon
                        name="external-link" /></a>
                  @endif
                </div>
              </li>
            @endforeach
            @if ($jumlahTertunda > $tertunda->count())
              <li>
                <div class="adm-daftar__baris">
                  <span class="adm-daftar__teks"><small>Dan {{ $angka($jumlahTertunda - $tertunda->count()) }} berita lainnya.</small></span>
                </div>
              </li>
            @endif
          </ul>
        @endif

        @if ($mediaBerjalan || $jumlahTertunda > 0)
          <div class="adm-kartu__kaki">
            @if ($mediaBerjalan)
              <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="hentikanMedia"><x-ikon name="x" />
                Hentikan</button>
            @elseif ($statusMedia === Impor::BERHENTI)
              <button type="button" class="adm-tombol" wire:click="lanjutkanMedia" @disabled($berjalan)
                wire:loading.attr="disabled" wire:target="lanjutkanMedia"><x-ikon name="redo-2" /> Lanjutkan</button>
            @else
              <button type="button" class="adm-tombol" wire:click="unduhMedia" @disabled($berjalan)
                wire:loading.attr="disabled" wire:target="unduhMedia, mulai"><x-ikon name="image" />
                {{ $statusMedia === Impor::SELESAI ? 'Coba lagi' : 'Unduh gambar' }}</button>
            @endif
          </div>
        @endif
      </section>
    @endif
  </div>

  @if ($status !== '')
    {{-- jagaPerubahan: konfirmasi bila halaman ditinggalkan saat proses masih berjalan. --}}
    <div class="adm-kisi adm-kisi--dasbor"
      x-data="jagaPerubahan('Pengambilan berita masih berjalan dan akan berhenti bila halaman ini ditinggalkan. Tinggalkan halaman?')"
      x-effect="kotor = $wire.status === @js(Impor::BERJALAN)">
      <section class="adm-kartu" aria-labelledby="judul-proses">
        <div class="adm-kartu__kepala">
          <h2 class="adm-kartu__judul" id="judul-proses">Proses pengambilan
            <small>{{ $tanggal($proses['dari']) }} sampai {{ $tanggal($proses['sampai']) }} dari {{ SumberWordpress::host($proses['domain']) }}</small>
          </h2>
        </div>

        <div class="adm-kartu__isi adm-tumpuk adm-impor-kemajuan">
          <p class="adm-impor-status" role="status" aria-live="polite">
            @switch($status)
              @case(Impor::BERJALAN)
                <span class="adm-simbol adm-simbol--baru" aria-hidden="true"></span>
                {{ $halaman === 0 ? 'Menghubungi situs lama…' : 'Mengambil halaman ' . ($halaman + 1) . ' dari ' . max($totalHalaman, $halaman + 1) . '…' }}
              @break
              @case(Impor::SELESAI)
                <span class="adm-simbol" aria-hidden="true"></span>
                Selesai. {{ $angka($diproses) }} berita diperiksa.
              @break
              @default
                <span class="adm-simbol adm-simbol--arsir" aria-hidden="true"></span>
                {{ $galat ? 'Terhenti karena galat.' : 'Dihentikan.' }} Lanjutkan untuk mengambil sisanya.
            @endswitch
          </p>

          <div class="adm-kemajuan" role="progressbar" aria-label="Kemajuan pengambilan" aria-valuemin="0"
            aria-valuemax="100" aria-valuenow="{{ $persen }}">
            <span style="width: {{ $persen }}%"></span>
          </div>
          <p class="adm-catatan">
            {{ $angka($diproses) }} dari {{ $angka(max($total, $diproses)) }} berita
            @if ($totalHalaman > 0)
              &middot; halaman {{ $halaman }} dari {{ $totalHalaman }}
            @endif
          </p>
          {{-- Perkiraan dari rata-rata waktu per berita sejauh ini; diperbarui tiap halaman selesai. --}}
          <x-admin.perkiraan-waktu :waktu="$waktu" />

          @if ($galat)
            <div class="adm-pemberitahuan" role="alert">
              <x-ikon name="circle-alert" />
              <span>{{ $galat }}</span>
            </div>
          @endif

          @if ($kategoriBaru)
            <div class="adm-info">
              <x-ikon name="tag" />
              <span>{{ count($kategoriBaru) }} kategori baru ditambahkan ke portal: {{ implode(', ', $kategoriBaru) }}.
                @can('viewAny', App\Models\Category::class)
                  Nama dan urutannya bisa dirapikan di menu <a href="{{ route('admin.categories.index') }}" wire:navigate>Kategori</a>.
                @endcan
              </span>
            </div>
          @endif
        </div>

        @if ($log)
          <ul class="adm-daftar adm-impor-riwayat" aria-label="Riwayat pengambilan, terbaru di atas">
            @foreach ($log as $baris)
              <li wire:key="log-{{ $loop->remaining }}">
                <div class="adm-daftar__baris">
                  <span @class(['adm-lencana', $lencana[$baris['status']][0]])>{{ $lencana[$baris['status']][1] }}</span>
                  <span class="adm-daftar__teks">
                    @if ($baris['post_id'])
                      <a href="{{ route('admin.posts.edit', $baris['post_id']) }}" wire:navigate><strong>{{ $baris['judul'] }}</strong></a>
                    @else
                      <strong>{{ $baris['judul'] }}</strong>
                    @endif
                    @php
                      $statistik = $baris['statistik'] ?? null;
                      $gambar = $baris['media'] ?? null;
                      $rincian = array_filter([
                          $statistik ? sprintf('%s dibaca · %s dibagikan di situs lama', $angka($statistik['views']), $angka($statistik['shares'])) : null,
                          $gambar && $gambar['lokal'] > 0 ? $angka($gambar['lokal']) . ' gambar/berkas disalin' : null,
                          $gambar && $gambar['hilang'] > 0 ? $angka($gambar['hilang']) . ' sudah tidak ada di situs lama' : null,
                          $gambar && $gambar['gagal'] > 0 ? $angka($gambar['gagal']) . ' gagal diunduh' : null,
                      ]);
                    @endphp
                    @if ($baris['alasan'])
                      <small>{{ $baris['alasan'] }}</small>
                    @elseif ($rincian)
                      <small>{{ implode(' · ', $rincian) }}</small>
                    @endif
                    @foreach ($baris['sebab'] ?? [] as $gagal)
                      <small>
                        @if ($gagal['nama'])
                          {{ $jenisMedia[$gagal['jenis']] ?? 'Berkas' }}
                          <a href="{{ $gagal['url'] }}" target="_blank" rel="noopener noreferrer" class="adm-impor-berkas">{{ $gagal['nama'] }}</a>:
                        @endif
                        {{ $gagal['sebab'] }}
                      </small>
                    @endforeach
                  </span>
                  @if ($baris['tautan'])
                    <a href="{{ $baris['tautan'] }}" target="_blank" rel="noopener noreferrer" class="adm-daftar__nilai adm-kartu__tautan"
                      aria-label="Buka berita asli &quot;{{ $baris['judul'] }}&quot; di situs lama (tab baru)">Asli <x-ikon
                        name="external-link" /></a>
                  @endif
                </div>
              </li>
            @endforeach
          </ul>
        @elseif ($status === Impor::SELESAI)
          <x-admin.kosong ikon="search-x" judul="Tidak ada berita pada rentang ini"
            keterangan="Situs lama tidak menerbitkan berita pada tanggal tersebut. Coba rentang lain." />
        @endif
      </section>

      <div class="adm-tumpuk">
        <section class="adm-kartu" aria-labelledby="judul-hasil">
          <div class="adm-kartu__kepala">
            <h2 class="adm-kartu__judul" id="judul-hasil">Hasil</h2>
          </div>
          <div class="adm-angka">
            <div class="adm-angka__sel">
              <span class="adm-angka__label"><strong>Baru</strong><span class="adm-angka__ket">Ditambahkan ke portal</span></span>
              <span class="adm-angka__nilai">{{ $angka($hitung[ImporWordpress::BARU] ?? 0) }}</span>
            </div>
            <div class="adm-angka__sel">
              <span class="adm-angka__label"><strong>Diperbarui</strong><span class="adm-angka__ket">Ditimpa data situs lama</span></span>
              <span class="adm-angka__nilai">{{ $angka($hitung[ImporWordpress::DIPERBARUI] ?? 0) }}</span>
            </div>
            <div class="adm-angka__sel">
              <span class="adm-angka__label"><strong>Dilewati</strong><span class="adm-angka__ket">Sudah ada, pos sampah, atau alamat bentrok</span></span>
              <span class="adm-angka__nilai">{{ $angka($hitung[ImporWordpress::DILEWATI] ?? 0) }}</span>
            </div>
            @if (array_sum($hitungMedia) > 0)
              <div class="adm-angka__sel">
                <span class="adm-angka__label"><strong>Gambar disalin</strong><span class="adm-angka__ket">Gambar dan dokumen di portal ini</span></span>
                <span class="adm-angka__nilai">{{ $angka($hitungMedia['lokal']) }}</span>
              </div>
              @if ($hitungMedia['hilang'] > 0)
                <div class="adm-angka__sel">
                  <span class="adm-angka__label"><strong>Gambar hilang</strong><span class="adm-angka__ket">Sudah tidak ada di situs lama; dibuang dari berita</span></span>
                  <span class="adm-angka__nilai">{{ $angka($hitungMedia['hilang']) }}</span>
                </div>
              @endif
              @if ($hitungMedia['gagal'] > 0)
                <div class="adm-angka__sel">
                  <span class="adm-angka__label"><strong>Gagal diunduh</strong><span class="adm-angka__ket">Masih dimuat dari situs lama</span></span>
                  <span class="adm-angka__nilai">{{ $angka($hitungMedia['gagal']) }}</span>
                </div>
              @endif
            @endif
            @if (($dibersihkan['jumlah'] ?? 0) > 0)
              <div class="adm-angka__sel">
                <span class="adm-angka__label"><strong>Berkas lama dibersihkan</strong><span class="adm-angka__ket">Tidak lagi dipakai berita mana pun ({{ App\Support\CadanganDatabase::ukuranTeks($dibersihkan['bita']) }})</span></span>
                <span class="adm-angka__nilai">{{ $angka($dibersihkan['jumlah']) }}</span>
              </div>
            @endif
          </div>
          @php($adaHasil = ($hitung[ImporWordpress::BARU] ?? 0) + ($hitung[ImporWordpress::DIPERBARUI] ?? 0) > 0)
          @if ($status !== Impor::SELESAI || $adaHasil)
          <div class="adm-kartu__kaki">
            @if ($berjalan)
              <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="hentikan"><x-ikon name="x" />
                Hentikan</button>
            @elseif ($status === Impor::BERHENTI)
              <button type="button" class="adm-tombol" wire:click="lanjutkan" @disabled($mediaBerjalan)
                wire:loading.attr="disabled" wire:target="lanjutkan"><x-ikon name="redo-2" /> {{ $galat ? 'Coba lagi' : 'Lanjutkan' }}</button>
            @endif
            @if (! $berjalan && $adaHasil)
              <a href="{{ route('admin.posts.index', ['sumber' => App\Models\Post::SOURCE_WORDPRESS]) }}" wire:navigate
                class="adm-tombol adm-tombol--sekunder"><x-ikon name="newspaper" /> Lihat berita sistem lama</a>
            @endif
          </div>
          @endif
        </section>
      </div>
    </div>
  @endif
</div>
