<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Mengambil berita dari situs berita lama (WordPress) lewat REST API publiknya (/wp-json/wp/v2/posts) menurut
 * rentang tanggal terbit, maksimal MAKS_TAHUN tahun. Dipakai halaman Berita > Ambil dari sistem lama
 * (App\Livewire\Admin\Posts\Impor) dan perintah berita:impor-wordpress.
 *
 * Berita yang diambil ditandai source = 'wordpress' dengan source_id = ID pos WordPress, sehingga berita yang sama
 * tidak tersimpan dua kali. Kategori lama yang belum ada di portal otomatis ditambahkan. Isi dibersihkan
 * ContentSanitizer seperti tulisan dari editor.
 *
 * Sampul, gambar di isi, dan dokumen yang ditautkan ikut diunduh ke portal ini dan gambarnya dikompres ke WebP
 * (App\Support\MediaWordpress), sehingga berita tidak bergantung pada situs lama. Yang sudah tidak ada di situs lama
 * dibuang; yang gagal diunduh tetap menaut ke situs lama dan beritanya ditandai (pending_media) untuk dicoba lagi.
 *
 * Jumlah dibagikan dan dibaca tidak ada di REST API, jadi dibaca dari halaman berita di situs lama (bacaHalamanLama()).
 * Begitu juga video berita berformat video: tema JNews menyimpan alamat YouTube-nya di meta pos, bukan di isi, jadi
 * isi dari REST API tanpa video (sering kosong sama sekali). Videonya dibaca dari halaman yang sama dan disisipkan di
 * awal isi seperti video dari editor. Berita yang telanjur diambil tanpa video: perintah berita:video-wordpress.
 */
final class ImporWordpress
{
    /**
     * Berita per permintaan ke situs lama; satu halaman = satu langkah proses di panel. Sengaja kecil: tiap berita
     * membawa beberapa gambar yang diunduh dan dikompres (±3 detik per berita), dan gambar yang sudah hilang dijawab
     * lambat oleh situs lama (±7 detik per berita), jadi satu langkah harus tetap selesai jauh di bawah batas waktu
     * permintaan.
     */
    public const PER_HALAMAN = 3;

    /**
     * Rentang tanggal terpanjang, per tanggal kalender (1 Januari sampai 31 Desember boleh, sampai 1 Januari tahun
     * berikutnya tidak). Situs lama menerbitkan ±1.000 sampai 1.400 berita setahun (2025 dan 2026), jadi "Cek jumlah"
     * setahun penuh masih jauh di bawah MAKS_HALAMAN × PER_HALAMAN_CEK dan batas waktu permintaan.
     */
    public const MAKS_TAHUN = 1;

    public const BARU = 'baru';

    public const DIPERBARUI = 'diperbarui';

    public const DILEWATI = 'dilewati';

    /** Slug kategori WordPress yang berbeda nama di portal ini; selebihnya dicocokkan menurut slug yang sama. */
    public const PETA_KATEGORI = [
        'berita-kendari' => 'berita',
    ];

    /** Berita per permintaan saat menghitung (Cek jumlah); hanya kolom ringkas, tanpa isi. */
    private const PER_HALAMAN_CEK = 100;

    /** Pengaman bila situs lama mengabaikan parameter page: berhenti setelah sekian halaman. */
    private const MAKS_HALAMAN = 50;

    /** Kategori bawaan WordPress yang tidak dibawa. */
    private const KATEGORI_DIABAIKAN = ['uncategorized'];

    /** Kolom TEXT MySQL menampung 65.535 byte. */
    public const MAKS_ISI = 65535;

    /** Halaman berita situs lama yang diminta bersamaan saat membaca jumlah dibagikan dan dibaca. */
    private const KONKUREN_STATISTIK = 6;

    private ?string $domain = null;

    /** @var array<string, int>|null slug kategori lokal => id */
    private ?array $kategori = null;

    public function __construct(private ContentSanitizer $sanitizer, private MediaWordpress $media) {}

    /** Pakai alamat situs lama tertentu (bawaan: yang diatur di Pengaturan). */
    public function pakaiDomain(string $domain): self
    {
        $this->domain = SumberWordpress::normalisasi($domain);
        $this->media->pakaiDomain($this->domain);

        return $this;
    }

    public function domain(): string
    {
        return $this->domain ??= SumberWordpress::domain();
    }

    /** Pesan galat bila rentang tidak sah, null bila boleh. Tanggal dihitung per hari, ujung-ujungnya ikut. */
    public static function cekRentang(Carbon $dari, Carbon $sampai): ?string
    {
        $dari = $dari->copy()->startOfDay();
        $sampai = $sampai->copy()->startOfDay();

        if ($sampai->lt($dari)) {
            return 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        }

        if ($sampai->gt($dari->copy()->addYears(self::MAKS_TAHUN)->subDay())) {
            return 'Rentang tanggal maksimal '.self::MAKS_TAHUN.' tahun.';
        }

        return null;
    }

    /**
     * Satu halaman berita yang terbit dari $dari 00.00 sampai $sampai 23.59 (waktu situs lama), terlama dulu.
     *
     * @return array{berita: list<array<string, mixed>>, total: int, total_halaman: int}
     *
     * @throws RuntimeException pesan siap tampil bila situs lama tidak bisa dihubungi atau jawabannya tidak sah
     */
    public function ambilHalaman(Carbon $dari, Carbon $sampai, int $halaman = 1): array
    {
        $respons = $this->minta('/posts', $this->rentang($dari, $sampai) + [
            'per_page' => self::PER_HALAMAN,
            'page' => max(1, $halaman),
            '_embed' => 'wp:featuredmedia,wp:term',
        ]);

        if ($respons === null) {
            return ['berita' => [], 'total' => 0, 'total_halaman' => 0];
        }

        return [
            'berita' => array_values(array_filter($respons->json(), 'is_array')),
            'total' => (int) $respons->header('X-WP-Total'),
            'total_halaman' => (int) $respons->header('X-WP-TotalPages'),
        ];
    }

    /**
     * Hitung berita pada rentang tanpa menyimpan apa pun (tombol Cek jumlah dan berita:impor-wordpress --cek).
     * Hanya kolom ringkas yang diminta (100 berita per permintaan), jadi jauh lebih ringan daripada mengambil.
     *
     * Setiap berita masuk tepat satu golongan: sudah_ada (sudah pernah diambil), sampah (tanpa kategori dan tanpa
     * sampul), bentrok (alamatnya sudah dipakai berita lain), atau baru. kategori_baru = nama kategori lama yang
     * belum ada di portal dan akan ditambahkan.
     *
     * @return array{total: int, baru: int, sudah_ada: int, sampah: int, bentrok: int, kategori_baru: list<string>}
     *
     * @throws RuntimeException
     */
    public function periksa(Carbon $dari, Carbon $sampai): array
    {
        $semua = [];

        for ($halaman = 1; $halaman <= self::MAKS_HALAMAN; $halaman++) {
            $respons = $this->minta('/posts', $this->rentang($dari, $sampai) + [
                'per_page' => self::PER_HALAMAN_CEK,
                'page' => $halaman,
                '_fields' => 'id,slug,title,categories,featured_media',
            ]);

            $isi = $respons ? array_values(array_filter($respons->json(), 'is_array')) : [];
            array_push($semua, ...$isi);
            $totalHalaman = $respons ? (int) $respons->header('X-WP-TotalPages') : 0;

            if ($isi === [] || ($totalHalaman > 0 ? $halaman >= $totalHalaman : count($isi) < self::PER_HALAMAN_CEK)) {
                break;
            }
        }

        $semua = array_values(array_filter($semua, fn (array $wp) => (int) ($wp['id'] ?? 0) > 0));
        $sudahAda = Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)
            ->whereIn('source_id', array_map(fn (array $wp) => (int) $wp['id'], $semua))
            ->pluck('source_id')->flip();

        $hitung = ['total' => count($semua), 'baru' => 0, 'sudah_ada' => 0, 'sampah' => 0, 'bentrok' => 0];
        $calon = [];

        foreach ($semua as $wp) {
            match (true) {
                isset($sudahAda[(int) $wp['id']]) => $hitung['sudah_ada']++,
                $this->didugaSampah($wp) => $hitung['sampah']++,
                default => $calon[] = $wp,
            };
        }

        $slugCalon = array_map(fn (array $wp) => $this->slug($wp, $this->teks((string) data_get($wp, 'title.rendered', '')), (int) $wp['id']), $calon);
        $terpakai = Post::withDrafts()->whereIn('slug', $slugCalon)->pluck('slug')->flip();
        $idKategori = [];

        foreach ($calon as $i => $wp) {
            if (isset($terpakai[$slugCalon[$i]])) {
                $hitung['bentrok']++;

                continue;
            }

            $hitung['baru']++;
            array_push($idKategori, ...array_map('intval', (array) ($wp['categories'] ?? [])));
        }

        $idKategori = array_values(array_unique(array_filter($idKategori)));

        return $hitung + ['kategori_baru' => $this->kategoriBelumAda($idKategori)];
    }

    /**
     * Pos berformat video di antara ID pos WordPress ini, ditanyakan ke situs lama PER_HALAMAN_CEK sekaligus dengan
     * kolom ringkas saja (perintah berita:video-wordpress). Hasilnya bisa diberikan ke bacaHalamanLama() dengan opsi
     * perbarui dan tanpa lewati_sampah. Pos yang sudah tidak ada di situs lama tidak ada di hasil.
     *
     * @param  list<int>  $ids
     * @return list<array{id: int, link: string, format: string}>
     *
     * @throws RuntimeException
     */
    public function posVideo(array $ids): array
    {
        $hasil = [];

        foreach (array_chunk(array_values(array_unique(array_filter($ids))), self::PER_HALAMAN_CEK) as $kelompok) {
            $respons = $this->minta('/posts', [
                'include' => implode(',', $kelompok),
                'per_page' => self::PER_HALAMAN_CEK,
                '_fields' => 'id,link,format',
            ]);

            foreach ($respons?->json() ?? [] as $wp) {
                if (is_array($wp) && ($wp['format'] ?? null) === 'video' && (int) ($wp['id'] ?? 0) > 0) {
                    $hasil[] = ['id' => (int) $wp['id'], 'link' => (string) ($wp['link'] ?? ''), 'format' => 'video'];
                }
            }
        }

        return $hasil;
    }

    /**
     * Cek alamat situs lama: jumlah semua berita yang terbit di sana.
     *
     * @throws RuntimeException
     */
    public function cekKoneksi(): int
    {
        try {
            $respons = $this->http()->get(SumberWordpress::api($this->domain()).'/posts', ['per_page' => 1, '_fields' => 'id']);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak bisa terhubung ke '.SumberWordpress::host($this->domain()).'.', previous: $e);
        }

        if (! $respons->successful() || ! is_array($respons->json()) || ! $respons->hasHeader('X-WP-Total')) {
            throw new RuntimeException('Alamat ini tidak menjawab sebagai REST API WordPress (HTTP '.$respons->status().').');
        }

        return (int) $respons->header('X-WP-Total');
    }

    /**
     * Yang hanya ada di halaman berita situs lama, untuk berita satu halaman ambilHalaman() yang akan disimpan
     * simpan() dengan $opsi yang sama (berita yang akan dilewati tidak diminta): jumlah dibagikan dan dibaca
     * (statistik) serta video berita berformat video (video, alamat embed YouTube).
     *
     * REST API WordPress tidak menyediakan keduanya, jadi dibaca dari halaman berita (tema JNews: .jeg_share_count,
     * .jeg_views_count, dan .jeg_featured_video_wrapper) yang diminta KONKUREN_STATISTIK sekaligus. Hanya HTML yang
     * diambil: penghitung di situs lama berjalan lewat JavaScript, jadi permintaan ini tidak menambah jumlah dibacanya.
     * Hanya tautan di host situs lama yang diminta. Berita yang halamannya gagal dimuat tidak ada di hasil; pengambilan
     * berita tetap jalan. Angka atau video yang tidak ditemukan di halaman bernilai null.
     *
     * @param  list<array<string, mixed>>  $berita
     * @param  array{perbarui?: bool, lewati_sampah?: bool}  $opsi
     * @return array<int, array{statistik: array{views: int, shares: int}|null, video: string|null}> ID pos WordPress => isi halaman
     */
    public function bacaHalamanLama(array $berita, array $opsi = []): array
    {
        $host = SumberWordpress::host($this->domain());
        $tautan = [];

        foreach ($berita as $wp) {
            $id = (int) ($wp['id'] ?? 0);
            $url = $this->url($wp['link'] ?? null);

            if ($id > 0 && $url !== null && strcasecmp((string) parse_url($url, PHP_URL_HOST), $host) === 0
                && ! (($opsi['lewati_sampah'] ?? true) && $this->didugaSampah($wp))) {
                $tautan[$id] = $url;
            }
        }

        if (! ($opsi['perbarui'] ?? false) && $tautan !== []) {
            $sudahAda = Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)
                ->whereIn('source_id', array_keys($tautan))->pluck('source_id')->all();
            $tautan = array_diff_key($tautan, array_flip($sudahAda));
        }

        if ($tautan === []) {
            return [];
        }

        try {
            $jawaban = Http::pool(fn (Pool $pool) => array_map(
                fn (int $id) => $pool->as((string) $id)
                    ->withUserAgent('PortalBeritaKotaKendari/1.0')
                    ->accept('text/html')
                    ->connectTimeout(10)
                    ->timeout(20)
                    ->get($tautan[$id]),
                array_keys($tautan),
            ), self::KONKUREN_STATISTIK);
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        $hasil = [];

        foreach ($jawaban as $id => $respons) {
            if (! $respons instanceof Response || ! $respons->successful()) {
                continue;
            }

            $html = $respons->body();
            $hasil[(int) $id] = ['statistik' => self::statistikDariHalaman($html), 'video' => self::videoDariHalaman($html)];
        }

        return $hasil;
    }

    /**
     * Alamat embed YouTube video utama berita berformat video di halaman JNews (.jeg_featured_video_wrapper, diisi
     * dari alamat yang ditempel penulis di kotak "Video" WordPress). null bila berita tanpa video atau videonya
     * bukan dari YouTube.
     */
    public static function videoDariHalaman(string $html): ?string
    {
        if (! preg_match('/jeg_featured_video_wrapper["\'][^>]*>\s*<div\b([^>]*)>/i', $html, $wadah)
            || ! preg_match('/\sdata-src\s*=\s*(["\'])(.*?)\1/is', $wadah[1], $src)) {
            return null;
        }

        return self::alamatYoutube(html_entity_decode($src[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Alamat YouTube apa pun (watch?v=, youtu.be, live, shorts, embed, YouTube Studio) sebagai alamat embed seperti
     * buatan editor (resources/js/admin/editor/media.js): youtube-nocookie dengan rel=0, ditambah start bila alamatnya
     * menyebut detik mulai (t= atau start=). null bila bukan alamat video YouTube.
     */
    public static function alamatYoutube(string $url): ?string
    {
        $url = trim($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $jalur = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $id = match (true) {
            $host === 'youtu.be' => explode('/', ltrim($jalur, '/'))[0],
            (bool) preg_match('/^(?:[a-z]+\.)?youtube(?:-nocookie)?\.com$/', $host) => preg_match('#^/(?:embed|live|shorts|v|video)/([^/]+)#', $jalur, $cocok)
                ? $cocok[1]
                : (is_string($q['v'] ?? null) ? $q['v'] : ''),
            default => '',
        };

        if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return null;
        }

        $mulai = self::detik((string) ($q['start'] ?? $q['t'] ?? ''));

        return 'https://www.youtube-nocookie.com/embed/'.$id.'?'.($mulai > 0 ? 'start='.$mulai.'&' : '').'rel=0';
    }

    /**
     * Isi berita dengan video di awal, seperti video yang disisipkan lewat editor. Isi yang sudah memuat video itu
     * (mis. ditempel juga di isi oleh penulis di situs lama) dikembalikan apa adanya.
     */
    public function sisipkanVideo(string $isi, string $embed): string
    {
        if (! preg_match('#/embed/([A-Za-z0-9_-]{11})#', $embed, $cocok)
            || preg_match('/(?<![A-Za-z0-9_-])'.preg_quote($cocok[1], '/').'(?![A-Za-z0-9_-])/', $isi)) {
            return $isi;
        }

        $video = $this->sanitizer->sanitize('<div data-youtube-video data-rata="tengah"><iframe src="'.e($embed).'" width="640" height="360" '
            .'allowfullscreen="true" loading="lazy" title="Video YouTube"></iframe></div>');

        return trim($video."\n".$isi);
    }

    /** Detik dari "90", "90s", atau "1h2m3s". */
    private static function detik(string $nilai): int
    {
        if (ctype_digit($nilai)) {
            return (int) $nilai;
        }

        return preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/i', $nilai, $cocok) && $nilai !== ''
            ? (int) ($cocok[1] ?? 0) * 3600 + (int) ($cocok[2] ?? 0) * 60 + (int) ($cocok[3] ?? 0)
            : 0;
    }

    /**
     * Baca jumlah dibagikan dan dibaca dari HTML halaman berita JNews. null bila keduanya tidak ditemukan.
     *
     * @return array{views: int, shares: int}|null
     */
    public static function statistikDariHalaman(string $html): ?array
    {
        $baca = fn (string $kelas) => preg_match('/class="'.$kelas.'"[^>]*>\s*<div[^>]*class="counts"[^>]*>\s*([^<]*?)\s*<\/div>/i', $html, $cocok)
            ? self::angka($cocok[1])
            : null;

        $shares = $baca('jeg_share_count');
        $views = $baca('jeg_views_count');

        return $shares === null && $views === null ? null : ['views' => $views ?? 0, 'shares' => $shares ?? 0];
    }

    /**
     * Angka tampilan JNews ke bilangan: "887" => 887, "8.7k" => 8700, "1.2M" => 1200000. Angka di atas seribu
     * hanya ditampilkan dibulatkan, jadi hasilnya perkiraan. null bila bukan angka.
     */
    public static function angka(string $teks): ?int
    {
        $teks = trim(html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*([kmb])$/i', $teks, $cocok)) {
            $kali = ['k' => 1_000, 'm' => 1_000_000, 'b' => 1_000_000_000][strtolower($cocok[2])];

            return (int) round((float) str_replace(',', '.', $cocok[1]) * $kali);
        }

        if (preg_match('/^\d{1,3}(?:[.,]\d{3})*$|^\d+$/', $teks)) {
            return (int) preg_replace('/\D/', '', $teks);
        }

        return null;
    }

    /**
     * Simpan satu pos WordPress sebagai berita.
     *
     * Opsi: perbarui (timpa berita yang sudah pernah diambil dengan data terbaru; alamat dan penulis tetap),
     * lewati_sampah (lewati pos tanpa kategori dan tanpa sampul, pola pos sampah yang disusupkan ke situs lama).
     * Kategori lama yang belum ada di portal ditambahkan; namanya dikembalikan di kategori_baru.
     *
     * Sampul, gambar di isi, dan dokumen yang ditautkan diunduh ke portal ini (MediaWordpress::lokalkan); `media`
     * berisi jumlah yang tersimpan di portal (lokal), yang sudah tidak ada di situs lama (hilang), dan yang gagal
     * diunduh sehingga masih menaut ke situs lama (gagal). Gambar yang sudah pernah diunduh tidak diunduh lagi.
     *
     * $statistik (dari bacaHalamanLama()) mengisi jumlah dibaca dan dibagikan berita baru, sehingga tidak mulai dari
     * nol. Saat diperbarui, yang dipakai angka terbesar antara portal dan situs lama: hitungan di portal sejak diambil
     * tidak hilang. Tanpa $statistik, angkanya tidak diubah (berita baru: 0).
     *
     * $video (alamat embed YouTube dari bacaHalamanLama()) disisipkan di awal isi (sisipkanVideo()).
     *
     * @param  array<string, mixed>  $wp
     * @param  array{perbarui?: bool, lewati_sampah?: bool}  $opsi
     * @param  array{views: int, shares: int}|null  $statistik
     * @return array{status: string, judul: string, alasan: ?string, post_id: ?int, tautan: ?string, statistik: array{views: int, shares: int}|null, media: array{lokal: int, hilang: int, gagal: int, rincian: list<array{jenis: string, nama: string, url: string, sebab: string, sementara: bool}>}|null, kategori_baru: list<string>}
     */
    public function simpan(array $wp, User $penulis, array $opsi = [], ?array $statistik = null, ?string $video = null): array
    {
        $id = (int) ($wp['id'] ?? 0);
        $judul = $this->teks((string) data_get($wp, 'title.rendered', ''));
        $tautan = $this->url($wp['link'] ?? null);

        $hasil = fn (string $status, ?string $alasan = null, ?Post $post = null, array $kategoriBaru = [], ?array $media = null) => [
            'status' => $status,
            'judul' => $judul !== '' ? $judul : '(tanpa judul, ID '.$id.')',
            'alasan' => $alasan,
            'post_id' => $post?->id,
            'tautan' => $tautan,
            'statistik' => $status === self::DILEWATI ? null : $statistik,
            'media' => $media,
            'kategori_baru' => $kategoriBaru,
        ];

        if ($id <= 0 || $judul === '') {
            return $hasil(self::DILEWATI, 'Data dari situs lama tidak lengkap (tanpa ID atau judul).');
        }

        if (($opsi['lewati_sampah'] ?? true) && $this->didugaSampah($wp)) {
            return $hasil(self::DILEWATI, 'Tanpa kategori dan tanpa gambar sampul, diduga pos sampah.');
        }

        $post = Post::withDrafts()->fromSource(Post::SOURCE_WORDPRESS)->where('source_id', $id)->first();

        if ($post && ! ($opsi['perbarui'] ?? false)) {
            return $hasil(self::DILEWATI, 'Sudah pernah diambil.', $post);
        }

        $isi = $this->isi((string) data_get($wp, 'content.rendered', ''), $video);

        if ($isi === null) {
            return $hasil(self::DILEWATI, 'Isi berita terlalu panjang untuk disimpan.');
        }

        $baru = ! $post;
        $post ??= new Post([
            'user_id' => $penulis->id,
            'slug' => $this->slug($wp, $judul, $id),
            'source' => Post::SOURCE_WORDPRESS,
            'source_id' => $id,
        ]);

        if ($baru && Post::withDrafts()->where('slug', $post->slug)->exists()) {
            return $hasil(self::DILEWATI, "Alamat /{$post->slug} sudah dipakai berita lain di portal ini.");
        }

        // Diunduh paling akhir, setelah semua alasan melewati berita ini diperiksa.
        $media = $this->media->pakaiDomain($this->domain())->lokalkan($this->sampul($wp), $isi, $id);

        if (strlen($media['isi']) > self::MAKS_ISI) {
            return $hasil(self::DILEWATI, 'Isi berita terlalu panjang untuk disimpan.');
        }

        $kategoriBaru = [];
        $idKategori = $this->idKategori($this->kategoriWp($wp), $kategoriBaru);

        $post->fill([
            'title' => Str::limit($judul, 250, ''),
            'content' => $media['isi'],
            'image' => $media['sampul'],
            'pending_media' => $media['gagal'],
            'source_url' => $tautan,
            'created_at' => $this->tanggal($wp, 'date'),
        ])->forceFill(['updated_at' => $this->tanggal($wp, 'modified')]);

        if ($statistik !== null) {
            $post->forceFill([
                'views' => max($baru ? 0 : (int) $post->views, (int) $statistik['views']),
                'shares' => max($baru ? 0 : (int) $post->shares, (int) $statistik['shares']),
            ]);
        }

        try {
            DB::transaction(function () use ($post, $idKategori) {
                $post->save();
                $post->categories()->sync($idKategori);
            });
        } catch (UniqueConstraintViolationException) {
            return $hasil(self::DILEWATI, 'Sudah tersimpan oleh proses pengambilan lain.');
        }

        return $hasil($baru ? self::BARU : self::DIPERBARUI, null, $post, $kategoriBaru, Arr::only($media, ['lokal', 'hilang', 'gagal', 'rincian']));
    }

    /** Parameter rentang tanggal terbit; after dan before WordPress tidak inklusif. */
    private function rentang(Carbon $dari, Carbon $sampai): array
    {
        return [
            'after' => $dari->copy()->startOfDay()->subSecond()->format('Y-m-d\TH:i:s'),
            'before' => $sampai->copy()->addDay()->startOfDay()->format('Y-m-d\TH:i:s'),
            'orderby' => 'date',
            'order' => 'asc',
        ];
    }

    /**
     * GET ke REST API situs lama yang harus menjawab daftar JSON. null bila halaman melewati halaman terakhir
     * (mis. berita di situs lama berkurang saat proses berjalan).
     *
     * @throws RuntimeException pesan siap tampil
     */
    private function minta(string $jalur, array $query): ?Response
    {
        $api = SumberWordpress::api($this->domain());

        try {
            $respons = $this->http()->get($api.$jalur, $query);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak bisa terhubung ke '.SumberWordpress::host($this->domain()).'. Periksa alamat situs lama di Pengaturan, atau coba lagi nanti.', previous: $e);
        }

        if ($respons->status() === 400 && $respons->json('code') === 'rest_post_invalid_page_number') {
            return null;
        }

        if (! $respons->successful()) {
            throw new RuntimeException(match (true) {
                $respons->status() === 404 => "REST API WordPress tidak ditemukan di {$api}. Periksa alamat situs lama di Pengaturan.",
                in_array($respons->status(), [401, 403], true) => 'Situs lama menolak akses ke REST API (HTTP '.$respons->status().').',
                default => 'Situs lama menjawab dengan galat HTTP '.$respons->status().'. Coba lagi nanti.',
            });
        }

        if (! is_array($respons->json()) || ! array_is_list($respons->json())) {
            throw new RuntimeException("Jawaban {$api}{$jalur} bukan daftar dari REST API WordPress. Periksa alamat situs lama di Pengaturan.");
        }

        return $respons;
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()
            ->withUserAgent('PortalBeritaKotaKendari/1.0')
            ->connectTimeout(10)
            ->timeout(60)
            ->retry(2, 1000, fn ($e) => $e instanceof ConnectionException, throw: false);
    }

    /** Tanpa kategori dan tanpa gambar sampul: pola pos sampah (judi daring dan sejenisnya) di situs lama. */
    private function didugaSampah(array $wp): bool
    {
        return empty($wp['categories']) && $this->kategoriWp($wp) === [] && (int) ($wp['featured_media'] ?? 0) === 0;
    }

    /** @return list<array{slug: string, name: string}> */
    private function kategoriWp(array $wp): array
    {
        return collect(data_get($wp, '_embedded.wp:term', []))
            ->flatten(1)
            ->filter(fn ($term) => is_array($term) && ($term['taxonomy'] ?? null) === 'category')
            ->map(fn (array $term) => $this->istilah($term))
            ->filter()
            ->unique('slug')
            ->values()
            ->all();
    }

    /**
     * Kategori WordPress sebagai slug lokal (sesudah PETA_KATEGORI) dan nama; null bila diabaikan.
     *
     * @return array{slug: string, name: string}|null
     */
    private function istilah(array $term): ?array
    {
        $slug = Str::slug(rawurldecode((string) ($term['slug'] ?? '')));

        if ($slug === '' || in_array($slug, self::KATEGORI_DIABAIKAN, true)) {
            return null;
        }

        return [
            'slug' => self::PETA_KATEGORI[$slug] ?? $slug,
            'name' => Str::limit($this->teks((string) ($term['name'] ?? $slug)), 250, '') ?: $slug,
        ];
    }

    /**
     * ID kategori lokal untuk kategori lama; yang belum ada di portal ditambahkan.
     *
     * @param  list<array{slug: string, name: string}>  $terms
     * @param  list<string>  $dibuat  nama kategori yang baru ditambahkan pada panggilan ini
     * @return list<int>
     */
    private function idKategori(array $terms, array &$dibuat): array
    {
        $this->kategori ??= Category::query()->pluck('id', 'slug')->all();
        $ids = [];

        foreach ($terms as $term) {
            if (! isset($this->kategori[$term['slug']])) {
                $kategori = Category::firstOrCreate(['slug' => $term['slug']], ['name' => $term['name']]);
                $this->kategori[$term['slug']] = $kategori->id;

                if ($kategori->wasRecentlyCreated) {
                    $dibuat[] = $kategori->name;
                }
            }

            $ids[] = $this->kategori[$term['slug']];
        }

        return array_values(array_unique($ids));
    }

    /**
     * Nama kategori lama (menurut ID WordPress) yang belum ada di portal ini.
     *
     * @param  list<int>  $idWp
     * @return list<string>
     */
    private function kategoriBelumAda(array $idWp): array
    {
        if ($idWp === []) {
            return [];
        }

        $respons = $this->minta('/categories', [
            'include' => implode(',', array_slice($idWp, 0, 100)),
            'per_page' => 100,
            '_fields' => 'id,slug,name',
        ]);
        $lokal = Category::query()->pluck('slug')->flip();

        return collect($respons?->json() ?? [])
            ->filter(fn ($term) => is_array($term))
            ->map(fn (array $term) => $this->istilah($term))
            ->filter(fn (?array $term) => $term && ! isset($lokal[$term['slug']]))
            ->unique('slug')
            ->pluck('name')
            ->sort(fn (string $a, string $b) => strnatcasecmp($a, $b))
            ->values()
            ->all();
    }

    /**
     * Alamat sampul di situs lama, terbaik dulu: ukuran asli, lalu "large" (lebar ±1024px) sebagai cadangan bila
     * ukuran aslinya terlalu besar untuk diunduh. Kosong bila berita tanpa sampul.
     *
     * @return list<string>
     */
    private function sampul(array $wp): array
    {
        $media = data_get($wp, '_embedded.wp:featuredmedia.0');

        // Media yang tidak bisa dibaca publik muncul sebagai objek galat ({code, message}).
        if (! is_array($media) || isset($media['code'])) {
            return [];
        }

        return array_values(array_unique(array_filter([
            $this->url($media['source_url'] ?? null),
            $this->url(data_get($media, 'media_details.sizes.large.source_url')),
        ])));
    }

    private function isi(string $html, ?string $video = null): ?string
    {
        // Tautan dan gambar berawalan "/" mengarah ke situs lama, bukan ke portal ini.
        $html = preg_replace('#(\s(?:src|href)=["\'])/(?!/)#i', '$1'.$this->domain().'/', $html);

        $isi = $this->sanitizer->sanitize($html);

        if ($video !== null) {
            $isi = $this->sisipkanVideo($isi, $video);
        }

        if (strlen($isi) > self::MAKS_ISI) {
            // srcset dan sizes hanya daftar varian ukuran gambar; buang dulu sebelum menyerah.
            $isi = preg_replace('/\s(?:srcset|sizes)="[^"]*"/i', '', $isi);
        }

        return strlen($isi) > self::MAKS_ISI ? null : $isi;
    }

    /** Slug asli WordPress agar alamat berita lama tetap sama; dirapikan bila berisi karakter di luar pola rute. */
    private function slug(array $wp, string $judul, int $id): string
    {
        $slug = rawurldecode((string) ($wp['slug'] ?? ''));

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $slug)) {
            $slug = Str::slug($slug);
        }

        $slug = $slug !== '' ? $slug : (Str::slug($judul) ?: 'berita-'.$id);

        return rtrim(Str::limit($slug, 190, ''), '-');
    }

    /** Tanggal pos dalam zona waktu aplikasi; *_gmt dipakai bila ada agar zona waktu situs lama tidak menggeser jam. */
    private function tanggal(array $wp, string $kolom): Carbon
    {
        $gmt = $wp[$kolom.'_gmt'] ?? null;

        if (is_string($gmt) && $gmt !== '' && ! str_starts_with($gmt, '0000')) {
            return Carbon::parse($gmt, 'UTC')->setTimezone(config('app.timezone'));
        }

        return Carbon::parse((string) ($wp[$kolom] ?? $wp['date'] ?? 'now'), config('app.timezone'));
    }

    private function teks(string $html): string
    {
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    private function url(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);

        return strlen($url) <= 1000 && preg_match('#^https?://[^\s"\'<>]+$#i', $url) ? $url : null;
    }
}
