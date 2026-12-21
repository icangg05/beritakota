<?php

namespace App\Livewire\Admin\Posts;

use App\Models\Post;
use App\Support\ImporWordpress;
use App\Support\MediaTakTerpakai;
use App\Support\MediaWordpress;
use App\Support\SumberWordpress;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;
use Throwable;

/**
 * Ambil berita dari sistem lama (WordPress) menurut rentang tanggal terbit, maksimal 1 tahun (khusus admin).
 * "Cek jumlah" menghitung dulu berita pada rentang itu (baru, sudah ada, pos sampah, alamat bentrok, kategori
 * baru) tanpa menyimpan apa pun. Kategori lama yang belum ada di portal otomatis ditambahkan saat mengambil.
 *
 * Proses berjalan per halaman API (ImporWordpress::PER_HALAMAN berita): setiap langkah satu permintaan Livewire
 * yang memanggil langkah berikutnya lewat $this->js(), sehingga tidak ada permintaan panjang yang terpotong
 * max_execution_time dan kemajuannya tampil. Bila dihentikan atau galat, proses bisa dilanjutkan dari halaman
 * berikutnya; berita yang sudah diambil dilewati sehingga mengulang rentang yang sama aman.
 *
 * Sampul, gambar di isi, dan dokumen tiap berita ikut diunduh ke portal ini saat beritanya diambil. "Unduh gambar"
 * adalah proses kedua dengan cara kerja yang sama (beberapa berita per langkah) untuk berita yang masih menaut ke
 * situs lama: yang diambil sebelum gambar ikut diunduh, atau yang unduhannya gagal (App\Support\MediaWordpress).
 * Berita yang masih menaut ke situs lama didaftar di kartu itu, lengkap dengan berkas yang gagal dan sebabnya.
 *
 * Selama kedua proses berjalan tampil perkiraan sisa waktu dan jam selesainya, dari rata-rata waktu per berita sejauh
 * ini (lihat keteranganWaktu()); jeda saat dihentikan tidak ikut dihitung. Setelah selesai tampil lama prosesnya dan
 * jam selesainya.
 *
 * Begitu pengambilan selesai dan ada berita yang diperbarui, gambar dan berkas yang tidak lagi dipakai berita mana
 * pun langsung dibersihkan (MediaTakTerpakai::sapuSetelahImpor), supaya berkas yang diganti atau dicabut di situs
 * lama tidak menumpuk di portal.
 */
#[Layout('layouts::admin')]
#[Title('Ambil dari sistem lama')]
class Impor extends Component
{
    public const BERJALAN = 'berjalan';

    public const BERHENTI = 'berhenti';

    public const SELESAI = 'selesai';

    private const PROSES_IMPOR = 'impor';

    private const PROSES_MEDIA = 'media';

    /** Baris riwayat terbaru yang disimpan (ikut bolak-balik di snapshot Livewire). */
    private const MAKS_LOG = 300;

    /** Berita per langkah "Unduh gambar"; kecil karena gambar yang sudah hilang dijawab lambat oleh situs lama. */
    private const MEDIA_PER_LANGKAH = 3;

    /** Berita yang masih menaut ke situs lama yang didaftar di kartu "Unduh gambar"; sisanya diringkas. */
    public const MAKS_TERTUNDA = 25;

    /** Berkas gagal yang dirinci per berita, dan berita yang sebabnya diingat (ikut di snapshot Livewire). */
    private const MAKS_SEBAB = 5;

    private const MAKS_BERITA_SEBAB = 200;

    public string $dari = '';

    public string $sampai = '';

    public bool $perbarui = false;

    public bool $lewatiSampah = true;

    /**
     * Hasil Cek jumlah untuk rentang $cek['dari'] sampai $cek['sampai'] (lihat ImporWordpress::periksa()), atau
     * null bila belum dicek atau rentangnya diubah.
     */
    #[Locked]
    public ?array $cek = null;

    #[Locked]
    public ?string $galatCek = null;

    /** '' (belum mulai), berjalan, berhenti (dihentikan atau galat; bisa dilanjutkan), selesai. */
    #[Locked]
    public string $status = '';

    /** Rentang, alamat situs lama, dan opsi yang dikunci saat proses dimulai. */
    #[Locked]
    public array $proses = [];

    #[Locked]
    public int $halaman = 0;

    #[Locked]
    public int $totalHalaman = 0;

    #[Locked]
    public int $total = 0;

    #[Locked]
    public int $diproses = 0;

    /** @var array<string, int> */
    #[Locked]
    public array $hitung = [];

    /** @var list<array{status: string, judul: string, alasan: ?string, post_id: ?int, tautan: ?string, statistik: ?array, media: ?array, sebab: list<array>}> terbaru dulu */
    #[Locked]
    public array $log = [];

    /** @var list<string> nama kategori lama yang ditambahkan ke portal selama proses ini */
    #[Locked]
    public array $kategoriBaru = [];

    /** @var array{lokal: int, hilang: int, gagal: int} gambar dan berkas selama proses ini, menurut keadaannya */
    #[Locked]
    public array $hitungMedia = [];

    #[Locked]
    public ?string $galat = null;

    /**
     * Pewaktu tiap proses (PROSES_IMPOR = pengambilan, PROSES_MEDIA = "Unduh gambar"): lama berjalan (milidetik)
     * sebelum giliran yang sekarang, kapan giliran yang sekarang mulai (milidetik Unix; 0 bila sedang tidak berjalan),
     * dan kapan prosesnya selesai (detik Unix). Jeda saat dihentikan tidak dihitung; lihat hentikanPewaktu().
     *
     * @var array<string, array{lama: int, sejak: int, selesai: ?int}>
     */
    #[Locked]
    public array $pewaktu = [];

    /**
     * Hasil pembersihan media tak terpakai di akhir pengambilan: jumlah berkas dan bitanya. Null bila tidak
     * dijalankan (tidak ada berita yang diperbarui, pembersihan otomatis dimatikan, atau gagal).
     *
     * @var array{jumlah: int, bita: int}|null
     */
    #[Locked]
    public ?array $dibersihkan = null;

    /** Keadaan "Unduh gambar": '' (belum mulai), berjalan, berhenti (bisa dilanjutkan), selesai. */
    #[Locked]
    public string $statusMedia = '';

    /**
     * Kemajuan "Unduh gambar"; terakhir = ID berita terakhir yang diproses, sehingga berita yang gagal lagi tidak
     * diulang pada putaran yang sama.
     *
     * @var array{total: int, diproses: int, lokal: int, hilang: int, gagal: int, terakhir: int}
     */
    #[Locked]
    public array $media = [];

    /**
     * Sebab gagal terakhir yang diketahui per berita (kunci: ID berita), dari pengambilan maupun "Unduh gambar" pada
     * kunjungan ini; lihat ringkas(). Hanya dipakai untuk berita yang masih ditandai pending_media.
     *
     * @var array<int, list<array{jenis: ?string, nama: ?string, url: ?string, sebab: string, sementara: bool}>>
     */
    #[Locked]
    public array $sebabMedia = [];

    public function mount(): void
    {
        $this->authorize('import', Post::class);

        $this->pakaiBulan('ini');
        $this->hitung = $this->hitungKosong();
        $this->hitungMedia = $this->mediaKosong();
    }

    /** Isi rentang dengan bulan ini (sampai hari ini) atau seluruh bulan lalu. */
    public function pakaiBulan(string $bulan): void
    {
        if ($this->status === self::BERJALAN) {
            return;
        }

        $awal = $bulan === 'lalu' ? now()->subMonthNoOverflow()->startOfMonth() : now()->startOfMonth();

        $this->dari = $awal->toDateString();
        $this->sampai = ($bulan === 'lalu' ? $awal->copy()->endOfMonth() : now())->toDateString();
        $this->resetValidation();
        $this->lupakanCek();
    }

    public function updatedDari(): void
    {
        $this->lupakanCek();
    }

    public function updatedSampai(): void
    {
        $this->lupakanCek();
    }

    /** Hitung berita pada rentang tanpa mengambilnya. */
    public function cekJumlah(): void
    {
        $this->authorize('import', Post::class);

        if ($this->status === self::BERJALAN || ! $this->rentangSah()) {
            return;
        }

        $this->lupakanCek();

        try {
            $domain = SumberWordpress::domain();
            $this->cek = app(ImporWordpress::class)->pakaiDomain($domain)
                ->periksa(Carbon::parse($this->dari), Carbon::parse($this->sampai))
                + ['dari' => $this->dari, 'sampai' => $this->sampai, 'domain' => $domain];
        } catch (RuntimeException $e) {
            $this->galatCek = $e->getMessage();
        }
    }

    public function mulai(): void
    {
        $this->authorize('import', Post::class);

        if ($this->status === self::BERJALAN || $this->statusMedia === self::BERJALAN || ! $this->rentangSah()) {
            return;
        }

        $this->proses = [
            'dari' => $this->dari,
            'sampai' => $this->sampai,
            'domain' => SumberWordpress::domain(),
            'opsi' => [
                'perbarui' => $this->perbarui,
                'lewati_sampah' => $this->lewatiSampah,
            ],
        ];
        $this->halaman = $this->totalHalaman = $this->total = $this->diproses = 0;
        $this->hitung = $this->hitungKosong();
        $this->hitungMedia = $this->mediaKosong();
        $this->log = $this->kategoriBaru = [];
        $this->galat = null;
        $this->dibersihkan = null;
        // Hasil "Unduh gambar" sebelumnya tidak berlaku lagi: berita baru bisa menambah yang perlu dicoba.
        $this->statusMedia = '';
        unset($this->pewaktu[self::PROSES_MEDIA]);
        // Angka Cek jumlah berubah begitu berita mulai diambil.
        $this->lupakanCek();
        $this->status = self::BERJALAN;
        $this->mulaiPewaktu(self::PROSES_IMPOR, dariAwal: true);

        $this->langkah();
    }

    /** Langkah berikutnya; dipanggil berantai dari peramban selama proses berjalan. */
    public function lanjut(): void
    {
        $this->authorize('import', Post::class);

        if ($this->status === self::BERJALAN) {
            $this->langkah();
        }
    }

    public function hentikan(): void
    {
        if ($this->status === self::BERJALAN) {
            $this->status = self::BERHENTI;
            $this->hentikanPewaktu(self::PROSES_IMPOR);
        }
    }

    /** Lanjutkan dari halaman berikutnya setelah dihentikan atau galat. */
    public function lanjutkan(): void
    {
        $this->authorize('import', Post::class);

        if ($this->status !== self::BERHENTI || $this->statusMedia === self::BERJALAN) {
            return;
        }

        $this->galat = null;
        $this->status = self::BERJALAN;
        $this->mulaiPewaktu(self::PROSES_IMPOR);
        $this->langkah();
    }

    /** Salin gambar dan berkas berita yang masih menaut ke situs lama ke portal ini. */
    public function unduhMedia(): void
    {
        $this->authorize('import', Post::class);

        if ($this->status === self::BERJALAN || $this->statusMedia === self::BERJALAN) {
            return;
        }

        $this->media = ['total' => Post::withDrafts()->withPendingMedia()->count(), 'diproses' => 0, 'terakhir' => 0] + $this->mediaKosong();
        $this->statusMedia = self::BERJALAN;
        $this->mulaiPewaktu(self::PROSES_MEDIA, dariAwal: true);

        $this->langkahMedia();
    }

    /** Langkah berikutnya "Unduh gambar"; dipanggil berantai dari peramban selama proses berjalan. */
    public function lanjutMedia(): void
    {
        $this->authorize('import', Post::class);

        if ($this->statusMedia === self::BERJALAN) {
            $this->langkahMedia();
        }
    }

    public function hentikanMedia(): void
    {
        if ($this->statusMedia === self::BERJALAN) {
            $this->statusMedia = self::BERHENTI;
            $this->hentikanPewaktu(self::PROSES_MEDIA);
        }
    }

    public function lanjutkanMedia(): void
    {
        $this->authorize('import', Post::class);

        if ($this->statusMedia !== self::BERHENTI || $this->status === self::BERJALAN) {
            return;
        }

        $this->statusMedia = self::BERJALAN;
        $this->mulaiPewaktu(self::PROSES_MEDIA);
        $this->langkahMedia();
    }

    public function render()
    {
        return view('livewire.admin.posts.impor', [
            'domain' => SumberWordpress::domain(),
            'jumlahImpor' => Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)->count(),
            'jumlahTertunda' => Post::withDrafts()->withPendingMedia()->count(),
            // Menurut ID, sama dengan urutan "Unduh gambar" memprosesnya.
            'tertunda' => Post::withDrafts()->withPendingMedia()->orderBy('id')->limit(self::MAKS_TERTUNDA)->get(['id', 'title', 'source_url']),
            'persen' => $this->total > 0 ? min(100, (int) floor($this->diproses / $this->total * 100)) : ($this->status === self::SELESAI ? 100 : 0),
            'waktu' => $this->keteranganWaktu(self::PROSES_IMPOR, $this->status, $this->diproses, $this->total),
            'waktuMedia' => $this->keteranganWaktu(self::PROSES_MEDIA, $this->statusMedia, $this->media['diproses'] ?? 0, $this->media['total'] ?? 0),
        ]);
    }

    /** Ambil dan simpan satu halaman berita dari situs lama, lalu minta halaman berikutnya bila masih ada. */
    private function langkah(): void
    {
        $impor = app(ImporWordpress::class)->pakaiDomain($this->proses['domain']);

        try {
            $hasilHalaman = $impor->ambilHalaman(
                Carbon::parse($this->proses['dari']),
                Carbon::parse($this->proses['sampai']),
                $this->halaman + 1,
            );
        } catch (RuntimeException $e) {
            $this->galat = $e->getMessage();
            $this->status = self::BERHENTI;
            $this->hentikanPewaktu(self::PROSES_IMPOR);

            return;
        }

        $this->total = $hasilHalaman['total'];
        $this->totalHalaman = $hasilHalaman['total_halaman'];

        // Jumlah dibaca dan dibagikan di situs lama (agar tidak mulai dari nol) dan video berita berformat video.
        $halamanLama = $impor->bacaHalamanLama($hasilHalaman['berita'], $this->proses['opsi']);

        foreach ($hasilHalaman['berita'] as $wp) {
            $dariHalaman = $halamanLama[(int) ($wp['id'] ?? 0)] ?? [];

            try {
                $hasil = $impor->simpan($wp, auth()->user(), $this->proses['opsi'], $dariHalaman['statistik'] ?? null, $dariHalaman['video'] ?? null);
            } catch (Throwable $e) {
                report($e);

                $hasil = [
                    'status' => ImporWordpress::DILEWATI,
                    'judul' => html_entity_decode(strip_tags((string) data_get($wp, 'title.rendered', 'ID '.($wp['id'] ?? '?'))), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'alasan' => 'Gagal disimpan karena galat di server (tercatat di log).',
                    'post_id' => null,
                    'tautan' => null,
                    'statistik' => null,
                    'media' => null,
                    'kategori_baru' => [],
                ];
            }

            $this->catat($hasil);
        }

        $this->halaman++;

        // Tanpa header X-WP-TotalPages (dibuang sebagian proxy), halaman yang tidak penuh menandai akhir.
        $habis = $this->totalHalaman > 0
            ? $this->halaman >= $this->totalHalaman
            : count($hasilHalaman['berita']) < ImporWordpress::PER_HALAMAN;
        $this->total = max($this->total, $this->diproses);

        if ($hasilHalaman['berita'] === [] || $habis) {
            $this->status = self::SELESAI;
            $this->hentikanPewaktu(self::PROSES_IMPOR, selesai: true);

            // Berita yang diperbarui melepas gambar dan berkas lamanya: dibersihkan sekarang, tidak menunggu
            // pembersihan harian.
            if ($this->hitung[ImporWordpress::DIPERBARUI] > 0) {
                $this->dibersihkan = MediaTakTerpakai::sapuSetelahImpor();
            }

            return;
        }

        $this->js('$wire.lanjut()');
    }

    /** Salin gambar dan berkas beberapa berita yang masih menaut ke situs lama, lalu minta langkah berikutnya. */
    private function langkahMedia(): void
    {
        $media = app(MediaWordpress::class);
        $berita = Post::withDrafts()->withPendingMedia()
            ->where('id', '>', $this->media['terakhir'])
            ->orderBy('id')
            ->limit(self::MEDIA_PER_LANGKAH)
            ->get();

        foreach ($berita as $post) {
            $this->media['terakhir'] = $post->id;
            $this->media['diproses']++;

            try {
                $hasil = $media->lokalkanBerita($post);
            } catch (Throwable $e) {
                report($e);
                $this->ingatSebab($post->id, [[
                    'jenis' => null, 'nama' => null, 'url' => null, 'sementara' => true,
                    'sebab' => 'Berita ini gagal diproses karena galat di server (tercatat di log).',
                ]]);

                continue;
            }

            foreach (array_keys($this->mediaKosong()) as $keadaan) {
                $this->media[$keadaan] += $hasil[$keadaan];
            }

            $this->ingatSebab($post->id, $hasil['rincian']);
        }

        $this->media['total'] = max($this->media['total'], $this->media['diproses']);

        if ($berita->count() < self::MEDIA_PER_LANGKAH) {
            $this->statusMedia = self::SELESAI;
            $this->hentikanPewaktu(self::PROSES_MEDIA, selesai: true);

            return;
        }

        $this->js('$wire.lanjutMedia()');
    }

    /**
     * Keterangan waktu di kartu proses. Berjalan: perkiraan sisa dan jam selesai. Dihentikan: perkiraan sisa bila
     * dilanjutkan. Selesai: lama proses dan jam selesai. Perkiraan memakai rata-rata waktu per berita sejauh ini, jadi
     * baru ada setelah langkah pertama, dan tidak ada bila jumlah totalnya tidak diketahui (situs lama tidak mengirim
     * X-WP-Total).
     *
     * @return array{sisa: ?string, selesai: ?string, lama: ?string}|null
     */
    private function keteranganWaktu(string $proses, string $status, int $diproses, int $total): ?array
    {
        $pewaktu = $this->pewaktu[$proses] ?? null;

        if ($pewaktu === null) {
            return null;
        }

        $sekarang = now();
        $lamaMs = $pewaktu['lama'] + ($pewaktu['sejak'] > 0 ? max(0, $sekarang->getTimestampMs() - $pewaktu['sejak']) : 0);

        if ($status === self::SELESAI) {
            return $pewaktu['selesai'] === null ? null : [
                'sisa' => null,
                'selesai' => self::jamTeks(Carbon::createFromTimestamp($pewaktu['selesai'], $sekarang->getTimezone())),
                'lama' => self::lamaTeks((int) round($lamaMs / 1000)),
            ];
        }

        if ($diproses === 0 || $total <= $diproses) {
            return null;
        }

        $sisa = (int) round($lamaMs / $diproses * ($total - $diproses) / 1000);

        return [
            'sisa' => self::lamaTeks($sisa),
            'selesai' => $status === self::BERJALAN ? self::jamTeks($sekarang->copy()->addSeconds($sisa)) : null,
            'lama' => null,
        ];
    }

    /** "kurang dari 1 menit", "6 menit", "1 jam 5 menit". */
    private static function lamaTeks(int $detik): string
    {
        if ($detik < 60) {
            return 'kurang dari 1 menit';
        }

        $menit = (int) round($detik / 60);
        $jam = intdiv($menit, 60);
        $menit %= 60;

        return trim(($jam > 0 ? "{$jam} jam " : '').($menit > 0 || $jam === 0 ? "{$menit} menit" : ''));
    }

    /** "pukul 14.32"; diberi "besok" atau tanggalnya bila bukan hari ini. */
    private static function jamTeks(Carbon $waktu): string
    {
        $jam = 'pukul '.$waktu->format('H.i');

        return match (true) {
            $waktu->isToday() => $jam,
            $waktu->isTomorrow() => 'besok '.$jam,
            default => $waktu->translatedFormat('j M Y').' '.$jam,
        };
    }

    /** Mulai giliran berjalan; dariAwal = proses baru, lama giliran sebelumnya dibuang. */
    private function mulaiPewaktu(string $proses, bool $dariAwal = false): void
    {
        $this->pewaktu[$proses] = [
            'lama' => $dariAwal ? 0 : ($this->pewaktu[$proses]['lama'] ?? 0),
            'sejak' => now()->getTimestampMs(),
            'selesai' => null,
        ];
    }

    /** Tambahkan giliran berjalan yang baru berakhir (dihentikan, galat, atau selesai) ke lama proses. */
    private function hentikanPewaktu(string $proses, bool $selesai = false): void
    {
        if (! isset($this->pewaktu[$proses])) {
            return;
        }

        $pewaktu = $this->pewaktu[$proses];

        if ($pewaktu['sejak'] > 0) {
            $pewaktu['lama'] += max(0, now()->getTimestampMs() - $pewaktu['sejak']);
            $pewaktu['sejak'] = 0;
        }

        if ($selesai) {
            $pewaktu['selesai'] = now()->getTimestamp();
        }

        $this->pewaktu[$proses] = $pewaktu;
    }

    private function catat(array $hasil): void
    {
        $this->diproses++;
        $this->hitung[$hasil['status']] = ($this->hitung[$hasil['status']] ?? 0) + 1;

        foreach (array_keys($this->mediaKosong()) as $keadaan) {
            $this->hitungMedia[$keadaan] += $hasil['media'][$keadaan] ?? 0;
        }

        // Yang gagal diunduh dirinci di riwayat dan di kartu "Unduh gambar".
        $hasil['sebab'] = self::ringkas($hasil['media']['rincian'] ?? []);

        if ($hasil['post_id'] && $hasil['media'] !== null) {
            $this->ingatSebab($hasil['post_id'], $hasil['media']['rincian'] ?? []);
        }

        $this->kategoriBaru = array_values(array_unique([...$this->kategoriBaru, ...$hasil['kategori_baru']]));

        unset($hasil['kategori_baru'], $hasil['media']['rincian']);
        array_unshift($this->log, $hasil);
        $this->log = array_slice($this->log, 0, self::MAKS_LOG);
    }

    /**
     * Catat (atau hapus, bila tidak ada lagi yang gagal) sebab gagal satu berita untuk daftar di kartu "Unduh gambar".
     *
     * @param  list<array{jenis: ?string, nama: ?string, url: ?string, sebab: string, sementara: bool}>  $rincian
     */
    private function ingatSebab(int $id, array $rincian): void
    {
        unset($this->sebabMedia[$id]);

        if ($rincian !== []) {
            $this->sebabMedia[$id] = self::ringkas($rincian);
            $this->sebabMedia = array_slice($this->sebabMedia, -self::MAKS_BERITA_SEBAB, null, true);
        }
    }

    /**
     * Paling banyak MAKS_SEBAB berkas dirinci; sisanya diringkas menjadi satu baris yang mewarisi apakah masih ada
     * yang perlu tindakan (sementara = false).
     *
     * @param  list<array{jenis: ?string, nama: ?string, url: ?string, sebab: string, sementara: bool}>  $rincian
     * @return list<array{jenis: ?string, nama: ?string, url: ?string, sebab: string, sementara: bool}>
     */
    private static function ringkas(array $rincian): array
    {
        $tampil = array_slice($rincian, 0, self::MAKS_SEBAB);
        $sisa = array_slice($rincian, self::MAKS_SEBAB);

        if ($sisa !== []) {
            $tampil[] = [
                'jenis' => null, 'nama' => null, 'url' => null,
                'sebab' => 'Dan '.count($sisa).' gambar atau berkas lainnya.',
                'sementara' => ! in_array(false, array_column($sisa, 'sementara'), true),
            ];
        }

        return $tampil;
    }

    /** Validasi tanggal dan batas 1 tahun; galat ditempel ke isian. */
    private function rentangSah(): bool
    {
        $this->validate([
            'dari' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'perbarui' => ['boolean'],
            'lewatiSampah' => ['boolean'],
        ], [], [
            'dari' => 'tanggal mulai',
            'sampai' => 'tanggal selesai',
        ]);

        if ($pesan = ImporWordpress::cekRentang(Carbon::parse($this->dari), Carbon::parse($this->sampai))) {
            $this->addError('sampai', $pesan);

            return false;
        }

        return true;
    }

    private function lupakanCek(): void
    {
        $this->cek = null;
        $this->galatCek = null;
    }

    /** @return array<string, int> */
    private function hitungKosong(): array
    {
        return [ImporWordpress::BARU => 0, ImporWordpress::DIPERBARUI => 0, ImporWordpress::DILEWATI => 0];
    }

    /** @return array{lokal: int, hilang: int, gagal: int} */
    private function mediaKosong(): array
    {
        return [MediaWordpress::LOKAL => 0, MediaWordpress::HILANG => 0, MediaWordpress::GAGAL => 0];
    }
}
