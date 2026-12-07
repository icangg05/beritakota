@use('App\Livewire\Admin\Posts\Impor')
@use('App\Support\ImporWordpress')
@use('App\Support\SumberWordpress')
@php
  $berjalan = $status === Impor::BERJALAN;
  $tanggal = fn (string $t) => \Illuminate\Support\Carbon::parse($t)->translatedFormat('j M Y');
  $angka = fn (int $n) => number_format($n, 0, ',', '.');
  $lencana = [
      ImporWordpress::BARU => ['adm-lencana--sukses', 'Baru'],
      ImporWordpress::DIPERBARUI => ['adm-lencana--info', 'Diperbarui'],
      ImporWordpress::DILEWATI => ['', 'Dilewati'],
  ];
@endphp
<div class="adm-tumpuk">
  @include('livewire.admin.partials.flash')

  <x-admin.kepala judul="Ambil dari sistem lama"
    keterangan="Salin berita dari situs WordPress lama ke portal ini menurut tanggal terbitnya. Gambar tetap dimuat dari situs lama."
    :kembali="route('admin.posts.index')" kembali-label="Daftar berita" />

  <form wire:submit="mulai" class="adm-kartu adm-kartu--sempit" novalidate>
    <div class="adm-kartu__kepala">
      <h2 class="adm-kartu__judul">Rentang tanggal terbit
        <small>Semua berita yang terbit di situs lama pada rentang ini diambil. Maksimal 1 bulan ({{ ImporWordpress::MAKS_HARI }} hari).</small>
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
          @disabled($berjalan) @error('dari') aria-invalid="true" aria-describedby="dari-galat" @enderror>
      </x-admin.isian>

      <x-admin.isian label="Sampai tanggal" untuk="sampai" wajib>
        <input id="sampai" type="date" class="adm-masukan" wire:model="sampai" max="{{ now()->toDateString() }}"
          @disabled($berjalan) @error('sampai') aria-invalid="true" aria-describedby="sampai-galat" @enderror>
      </x-admin.isian>

      <div class="penuh adm-impor-cepat" role="group" aria-label="Isi rentang dengan cepat">
        <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil" wire:click="pakaiBulan('ini')"
          @disabled($berjalan)><x-ikon name="calendar-days" /> Bulan ini</button>
        <button type="button" class="adm-tombol adm-tombol--sekunder adm-tombol--kecil" wire:click="pakaiBulan('lalu')"
          @disabled($berjalan)><x-ikon name="calendar-days" /> Bulan lalu</button>
      </div>

      <x-admin.isian class="penuh" label="Pilihan" :galat="false"
        bantuan="Kategori lama yang belum ada di portal otomatis ditambahkan. Jumlah dibaca dan dibagikan ikut dibawa dari situs lama.">
        <div class="adm-impor-opsi">
          <label class="adm-centang-baris">
            <input type="checkbox" class="adm-centang" wire:model.live="lewatiSampah" @disabled($berjalan)>
            <span>Lewati pos tanpa kategori dan tanpa gambar sampul
              <small class="adm-catatan">Pola pos sampah (judi daring dan sejenisnya) yang disusupkan ke situs lama.</small></span>
          </label>
          <label class="adm-centang-baris">
            <input type="checkbox" class="adm-centang" wire:model.live="perbarui" @disabled($berjalan)>
            <span>Perbarui berita yang sudah pernah diambil
              <small class="adm-catatan">Judul, isi, sampul, dan kategori ditimpa data situs lama; suntingan di portal ini hilang.</small></span>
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
        <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="cekJumlah" @disabled($berjalan)
          wire:loading.attr="disabled" wire:target="cekJumlah, mulai">
          <x-ikon name="search" />
          <span wire:loading.remove wire:target="cekJumlah">Cek jumlah</span>
          <span wire:loading wire:target="cekJumlah">Menghitung…</span>
        </button>
        <button type="submit" class="adm-tombol" @disabled($berjalan) wire:loading.attr="disabled" wire:target="mulai, cekJumlah">
          <x-ikon name="inbox" />
          <span>{{ $berjalan ? 'Sedang mengambil…' : ($cek && $akanDiambil + $akanDiperbarui > 0 ? 'Ambil ' . $angka($akanDiambil + $akanDiperbarui) . ' berita' : 'Ambil berita') }}</span>
        </button>
      </div>
    </div>
  </form>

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
                    @if ($baris['alasan'])
                      <small>{{ $baris['alasan'] }}</small>
                    @elseif ($statistik = $baris['statistik'] ?? null)
                      <small>{{ sprintf('%s dibaca · %s dibagikan di situs lama', number_format($statistik['views'], 0, ',', '.'), number_format($statistik['shares'], 0, ',', '.')) }}</small>
                    @endif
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
          </div>
          @php($adaHasil = ($hitung[ImporWordpress::BARU] ?? 0) + ($hitung[ImporWordpress::DIPERBARUI] ?? 0) > 0)
          @if ($status !== Impor::SELESAI || $adaHasil)
          <div class="adm-kartu__kaki">
            @if ($berjalan)
              <button type="button" class="adm-tombol adm-tombol--sekunder" wire:click="hentikan"><x-ikon name="x" />
                Hentikan</button>
            @elseif ($status === Impor::BERHENTI)
              <button type="button" class="adm-tombol" wire:click="lanjutkan" wire:loading.attr="disabled"
                wire:target="lanjutkan"><x-ikon name="redo-2" /> {{ $galat ? 'Coba lagi' : 'Lanjutkan' }}</button>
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
