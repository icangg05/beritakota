<?php

namespace App\Support;

use App\Models\Post;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;
use RuntimeException;
use Throwable;

/**
 * Menyalin gambar dan berkas berita hasil impor dari situs lama (WordPress) ke portal ini, agar berita tidak lagi
 * bergantung pada situs lama: sampul, gambar di isi berita (<img>), serta tautan ke gambar dan dokumen (<a href>).
 * Dipakai App\Support\ImporWordpress saat berita diambil, serta tombol "Unduh gambar" di Berita > Ambil dari sistem
 * lama dan perintah berita:unduh-media untuk berita yang diambil sebelumnya atau yang unduhannya gagal.
 *
 * Gambar dikompres ke WebP dengan pengaturan unggahan admin (App\Support\KompresGambar), sama seperti gambar yang
 * diunggah di editor, lalu disimpan di disk public: images/impor/{tahun}/{bulan}/…; dokumen disimpan apa adanya di
 * berkas/impor/…. Nama berkas diturunkan dari alamat aslinya, sehingga mengulang pengambilan memakai berkas yang
 * sudah ada tanpa mengunduh lagi (juga setelah berkasnya hilang dari situs lama).
 *
 * Tiga kemungkinan per gambar atau berkas:
 * - LOKAL: tersimpan di portal ini; alamatnya di berita diganti.
 * - HILANG: situs lama menjawab 404/410, berkasnya sudah tidak ada. Sampul dikosongkan (tampil gambar bawaan) dan
 *   gambar di isi dibuang, supaya pembaca tidak memuat gambar mati dari situs lama; tautan ke berkas yang hilang
 *   dilepas dan teksnya tetap.
 * - GAGAL: belum bisa diunduh (situs lama galat atau lambat, ukuran melewati batas, jenis tidak didukung). Alamat
 *   lamanya dibiarkan dan beritanya ditandai (posts.pending_media) untuk dicoba lagi. Sebabnya ikut dikembalikan
 *   (`rincian`) agar pengelola tahu berkas mana yang gagal dan apakah mencoba lagi bisa berhasil.
 *
 * Berita lama menulis alamat gambarnya dengan alamat situs itu sebelum pindah (SumberWordpress::alias(), mis.
 * www.kendarikota.go.id/berita/wp-content/…), sedangkan berkasnya kini hanya ada di alamat sekarang. Alamat seperti
 * itu, dan gambar yang srcset-nya menunjuk situs lama, diperlakukan sebagai milik situs lama dan diunduh dari
 * alamat sekarang.
 *
 * Situs lama pernah disusupi, jadi unduhan dibatasi: hanya dari host situs lama (pengalihan ke host lain ditolak),
 * ukuran dibatasi batas unggah gambar dan berkas di Pengaturan (sama dengan unggahan di editor), gambar harus
 * dikenali GD dan sebisanya di-encode ulang, dan dokumen hanya jenis yang diizinkan yang dicek dari isi berkasnya,
 * bukan dari ekstensinya.
 */
final class MediaWordpress
{
    public const LOKAL = 'lokal';

    public const HILANG = 'hilang';

    public const GAGAL = 'gagal';

    public const FOLDER_GAMBAR = 'images/impor';

    public const FOLDER_BERKAS = 'berkas/impor';

    /** Unduhan bersamaan; sekaligus jumlah gambar terbanyak yang ditahan di memori. */
    private const KONKUREN = 8;

    /** Batas waktu satu unduhan (detik). Dokumen bisa puluhan MB, jadi diberi waktu lebih lama. */
    private const WAKTU_GAMBAR = 60;

    private const WAKTU_BERKAS = 300;

    /** Gambar di atas ini tidak dibuka GD (±4 byte per piksel di memori); dicoba varian yang lebih kecil. */
    private const MAKS_PIKSEL = 30_000_000;

    /** Kolom TEXT MySQL (posts.content) menampung 65.535 byte. */
    private const MAKS_ISI = 65535;

    /** Jenis gambar yang disimpan, dikenali dari isinya => ekstensi bila disimpan tanpa dikompres. */
    private const JENIS_GAMBAR = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
    ];

    private const EKSTENSI_GAMBAR = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const TANDA_ZIP = "PK\x03\x04";

    private const TANDA_OLE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    /** Dokumen yang ikut disalin: ekstensi => byte pembuka berkasnya. */
    private const TANDA_BERKAS = [
        'pdf' => '%PDF-',
        'doc' => self::TANDA_OLE,
        'xls' => self::TANDA_OLE,
        'ppt' => self::TANDA_OLE,
        'docx' => self::TANDA_ZIP,
        'xlsx' => self::TANDA_ZIP,
        'pptx' => self::TANDA_ZIP,
    ];

    /** Jawaban 404/410: berkas tidak ada di situs lama. */
    private const TAK_ADA = 'tak_ada';

    /** Terunduh tetapi tidak bisa dipakai (terlalu besar, bukan jenis yang diizinkan): coba alamat berikutnya. */
    private const TAK_TERPAKAI = 'tak_terpakai';

    private const PESAN_ALIH = 'Dialihkan ke luar situs lama.';

    private ?string $domain = null;

    /** @var list<array{0: string, 1: bool}>|null lihat awalan() */
    private ?array $awalan = null;

    /** Pakai alamat situs lama tertentu (bawaan: yang diatur di Pengaturan). */
    public function pakaiDomain(string $domain): self
    {
        $this->domain = SumberWordpress::normalisasi($domain);
        $this->awalan = null;

        return $this;
    }

    public function domain(): string
    {
        return $this->domain ??= SumberWordpress::domain();
    }

    /**
     * Salin sampul dan semua gambar serta berkas di $isi yang masih di situs lama, lalu kembalikan sampul dan isi
     * dengan alamat barunya.
     *
     * $sampul = alamat sampul di situs lama, terbaik dulu (ukuran asli, lalu varian yang lebih kecil); kosong bila
     * berita tanpa sampul. Sampul disimpan per berita ($id ikut di nama berkasnya), karena berkas sampul dihapus
     * saat sampul diganti atau beritanya dihapus (App\Observers\PostObserver) dan tidak boleh ikut menghapus
     * gambar berita lain.
     *
     * Hasil `sampul`: path di disk public (LOKAL), null (HILANG atau tanpa sampul), atau alamat lamanya (GAGAL,
     * atau sampul yang bukan di situs lama). `lokal`, `hilang`, dan `gagal` = jumlah gambar dan berkas menurut
     * keadaannya; `gagal` adalah nilai untuk posts.pending_media. `rincian` = yang gagal satu per satu: jenisnya
     * (sampul, gambar, berkas), nama berkas dan alamatnya di situs lama, sebabnya sebagai kalimat untuk pengelola,
     * dan `sementara` (true bila mencoba lagi nanti bisa berhasil; false bila perlu tindakan, mis. berkas melewati
     * batas ukuran).
     *
     * @param  list<string>  $sampul
     * @return array{sampul: ?string, isi: string, lokal: int, hilang: int, gagal: int, rincian: list<array{jenis: string, nama: string, url: string, sebab: string, sementara: bool}>}
     */
    public function lokalkan(array $sampul, string $isi, int $id): array
    {
        $sampul = array_values(array_unique(array_filter($sampul, fn ($url) => is_string($url) && $url !== '')));
        $kandidatSampul = array_values(array_unique(array_filter(array_map(fn (string $url) => $this->normal($url), $sampul))));

        $butir = [];
        $kunciSampul = $kandidatSampul === []
            ? null
            : $this->tambah($butir, 'gambar', $kandidatSampul, $this->dasar($kandidatSampul[0], self::FOLDER_GAMBAR)."-s{$id}");
        [$src, $href] = $this->kumpulkan($isi, $butir);

        $this->unduh($butir);

        $hitung = array_count_values(array_column($butir, 'status'));

        return [
            'sampul' => match (true) {
                $kunciSampul === null => $sampul === [] ? null : end($sampul),
                $butir[$kunciSampul]['status'] === self::LOKAL => $butir[$kunciSampul]['path'],
                $butir[$kunciSampul]['status'] === self::HILANG => null,
                default => end($sampul),
            },
            'isi' => $this->tulisUlang($isi, $src, $href, $butir),
            'lokal' => $hitung[self::LOKAL] ?? 0,
            'hilang' => $hitung[self::HILANG] ?? 0,
            'gagal' => $hitung[self::GAGAL] ?? 0,
            'rincian' => $this->rincian($butir, $kunciSampul),
        ];
    }

    /**
     * lokalkan() untuk berita yang sudah tersimpan (diambil sebelum gambar ikut diunduh, atau unduhannya gagal):
     * sampul, isi, dan pending_media diperbarui tanpa menyentuh updated_at, karena ini perbaikan alamat, bukan
     * suntingan. Sampul yang tersimpan berupa varian "large"; ukuran aslinya dicoba dulu.
     *
     * @return array{sampul: ?string, isi: string, lokal: int, hilang: int, gagal: int, rincian: list<array{jenis: string, nama: string, url: string, sebab: string, sementara: bool}>}
     */
    public function lokalkanBerita(Post $post): array
    {
        $sampul = $this->milikSitusLama($post->image)
            ? array_values(array_unique([self::tanpaUkuran($post->image), $post->image]))
            : [];

        $hasil = $this->lokalkan($sampul, (string) $post->content, (int) ($post->source_id ?: $post->id));

        if ($sampul !== []) {
            $post->image = $hasil['sampul'];
        }

        // Alamat lokal lebih pendek dari alamat lama, jadi isi hanya memendek; dijaga bila ternyata tidak.
        if (strlen($hasil['isi']) <= self::MAKS_ISI) {
            $post->content = $hasil['isi'];
        }

        $post->pending_media = $hasil['gagal'];

        if ($post->isDirty()) {
            $post->timestamps = false;
            $post->saveQuietly();
        }

        return $hasil;
    }

    /** URL http(s) (atau //host/…) yang menunjuk situs lama, termasuk lewat alamat lamanya (lihat normal()). */
    public function milikSitusLama(?string $url): bool
    {
        return $this->normal($url) !== null;
    }

    /**
     * $url ditulis dengan alamat situs lama yang sekarang, atau null bila bukan milik situs lama. Milik situs lama:
     * alamat di host situs lama, atau di salah satu alamat lamanya asalkan menunjuk wp-content. Syarat wp-content
     * itu penting karena alamat lamanya kini dipakai situs lain (portal utama kota) yang tautannya tidak boleh
     * ikut disentuh. http dan https, dengan atau tanpa "www.", dianggap sama.
     */
    private function normal(?string $url): ?string
    {
        if (! is_string($url) || ! preg_match('#^(https?:)?//#i', $url = trim($url))) {
            return null;
        }

        $tanpaSkema = (string) preg_replace('#^(https?:)?//(www\.)?#i', '', $url);

        foreach ($this->awalan() as [$awalan, $hanyaUnggahan]) {
            if (stripos($tanpaSkema, $awalan.'/') !== 0) {
                continue;
            }

            $sisa = substr($tanpaSkema, strlen($awalan));

            if (! $hanyaUnggahan || stripos($sisa, '/wp-content/') === 0) {
                return $this->domain().$sisa;
            }
        }

        return null;
    }

    /**
     * Awalan alamat (tanpa skema dan "www.") yang dikenali sebagai situs lama: alamat sekarang, lalu alamat-alamat
     * lamanya dari yang terpanjang (kendarikota.go.id/berita sebelum kendarikota.go.id). Nilai kedua: hanya berlaku
     * untuk wp-content.
     *
     * @return list<array{0: string, 1: bool}>
     */
    private function awalan(): array
    {
        if ($this->awalan !== null) {
            return $this->awalan;
        }

        $polos = fn (string $alamat) => (string) preg_replace('#^https?://(www\.)?#i', '', $alamat);
        $utama = $polos($this->domain());
        $alias = array_values(array_filter(array_unique(array_map($polos, SumberWordpress::alias())), fn (string $a) => $a !== '' && strcasecmp($a, $utama) !== 0));
        usort($alias, fn (string $a, string $b) => strlen($b) <=> strlen($a));

        return $this->awalan = $utama === '' ? [] : [[$utama, false], ...array_map(fn (string $a) => [$a, true], $alias)];
    }

    /**
     * Daftar gambar dan berkas di isi berita yang masih di situs lama, ditambahkan ke $butir.
     *
     * @param  array<string, array<string, mixed>>  $butir
     * @return array{0: array<string, string>, 1: array<string, string>} nilai src => kunci butir, nilai href => kunci butir
     */
    private function kumpulkan(string $isi, array &$butir): array
    {
        $src = $href = [];

        if (stripos($isi, '<img') !== false && preg_match_all('/<img\b[^>]*>/i', $isi, $tag)) {
            foreach ($tag[0] as $img) {
                $nilai = self::atribut($img, 'src');

                if ($nilai === null || isset($src[$nilai])) {
                    continue;
                }

                $kandidat = $this->kandidatGambar($nilai, self::atribut($img, 'srcset'));

                if ($kandidat !== []) {
                    $src[$nilai] = $this->tambah($butir, 'gambar', $kandidat, $this->dasar($kandidat[0], self::FOLDER_GAMBAR));
                }
            }
        }

        if (stripos($isi, '<a') === false) {
            return [$src, $href];
        }

        // Tautan "klik untuk memperbesar" yang membungkus gambar dan menunjuk gambar yang sama (nama berkasnya sama,
        // apa pun ukuran dan alamatnya) memakai berkas gambar itu juga, bukan unduhan lain.
        preg_match_all('#(<a\b[^>]*>)\s*(<img\b[^>]*>)\s*</a>#i', $isi, $bungkus, PREG_SET_ORDER);

        foreach ($bungkus as [, $a, $img]) {
            $nilai = self::atribut($a, 'href');
            $asal = self::atribut($img, 'src') ?? '';

            if ($nilai !== null && isset($src[$asal]) && in_array(self::ekstensi($nilai), self::EKSTENSI_GAMBAR, true)
                && self::namaInti($nilai) === self::namaInti($asal)) {
                $href[$nilai] = $src[$asal];
            }
        }

        preg_match_all('/<a\b[^>]*>/i', $isi, $tag);

        foreach ($tag[0] as $a) {
            $nilai = self::atribut($a, 'href');
            $url = $nilai === null || isset($href[$nilai]) ? null : $this->normal($nilai);

            if ($url === null) {
                continue;
            }

            $ekstensi = self::ekstensi($url);

            if (in_array($ekstensi, self::EKSTENSI_GAMBAR, true)) {
                $href[$nilai] = $this->tambah($butir, 'gambar', [$url], $this->dasar($url, self::FOLDER_GAMBAR));
            } elseif (isset(self::TANDA_BERKAS[$ekstensi])) {
                $href[$nilai] = $this->tambah($butir, 'berkas', [$url], $this->dasar($url, self::FOLDER_BERKAS).'.'.$ekstensi, $ekstensi);
            }
        }

        return [$src, $href];
    }

    /**
     * Alamat yang dicoba untuk satu gambar di isi, terbaik dulu; kosong bila gambarnya bukan milik situs lama.
     * WordPress menulis varian kecil di src (mis. foto-1024x683.jpg) dan daftar semua ukurannya di srcset: yang
     * terlebar di srcset dicoba dulu. Tanpa srcset, ukuran aslinya ditebak dengan membuang akhiran ukuran; src tetap
     * dicoba bila alamat pertama tidak ada.
     *
     * Gambar yang src-nya di alamat lain tetapi srcset-nya menunjuk situs lama juga milik situs lama (src berita
     * lama ditulis dengan alamat situs itu sebelum pindah).
     *
     * @return list<string>
     */
    private function kandidatGambar(string $src, ?string $srcset): array
    {
        $asal = $this->normal($src);
        $terlebar = null;
        $lebar = 0;

        if ($srcset !== null && preg_match_all('/(\S+)\s+(\d+)w\s*(?:,|$)/', $srcset, $cocok, PREG_SET_ORDER)) {
            foreach ($cocok as [, $url, $w]) {
                if ((int) $w > $lebar && ($url = $this->normal($url)) !== null) {
                    $terlebar = $url;
                    $lebar = (int) $w;
                }
            }
        }

        if ($asal === null && $terlebar === null) {
            return [];
        }

        return array_values(array_unique(array_filter([$terlebar ?? self::tanpaUkuran($asal), $asal])));
    }

    /**
     * Daftarkan satu gambar atau berkas; yang berkas tujuannya sama (dipakai lebih dari sekali) hanya diunduh sekali.
     *
     * @param  array<string, array<string, mixed>>  $butir
     * @param  list<string>  $kandidat
     * @param  string  $dasar  gambar: path tujuan tanpa ekstensi (ekstensinya mengikuti hasil kompres); berkas: path tujuan
     */
    private function tambah(array &$butir, string $jenis, array $kandidat, string $dasar, ?string $ekstensi = null): string
    {
        $butir[$dasar] ??= [
            'jenis' => $jenis,
            'kandidat' => $kandidat,
            'dasar' => $dasar,
            'ekstensi' => $ekstensi,
            'status' => null,
            'path' => null,
            'gagal' => null,
        ];

        return $dasar;
    }

    /**
     * Path tujuan tanpa ekstensi untuk berkas di $url: wp-content/uploads/2026/11/foto-1024x683.jpg menjadi
     * {$folder}/2026/11/foto-3fa9c1d2. Delapan heksadesimal di ujungnya berasal dari path aslinya, supaya dua berkas
     * yang namanya menjadi sama setelah dirapikan (atau hanya beda ekstensi) tidak saling menimpa.
     */
    private function dasar(string $url, string $folder): string
    {
        $path = rawurldecode((string) parse_url(str_starts_with($url, '//') ? 'https:'.$url : $url, PHP_URL_PATH));
        $relatif = preg_match('#/wp-content/uploads/(.+)$#i', $path, $cocok) ? $cocok[1] : 'lain/'.basename($path);

        $folderAsal = array_filter(
            array_map(fn (string $bagian) => trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $bagian), '-'), explode('/', dirname($relatif))),
            fn (string $bagian) => $bagian !== '',
        );

        $nama = trim(substr(trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', self::namaInti($url)), '-._'), 0, 80), '-._');

        return implode('/', [$folder, ...(array_slice($folderAsal, 0, 4) ?: ['lain']), ($nama !== '' ? $nama : 'berkas').'-'.substr(sha1($path), 0, 8)]);
    }

    /**
     * Unduh semua butir yang belum ada di portal ini dan catat keadaannya (status, path, dan sebab bila gagal).
     *
     * @param  array<string, array<string, mixed>>  $butir
     */
    private function unduh(array &$butir): void
    {
        $disk = Storage::disk('public');
        $antre = []; // kunci butir => indeks kandidat yang dicoba berikutnya
        $semuaTakAda = [];

        foreach ($butir as $kunci => $satu) {
            if (($path = $this->sudahAda($disk, $satu)) !== null) {
                $butir[$kunci]['status'] = self::LOKAL;
                $butir[$kunci]['path'] = $path;
            } else {
                $antre[$kunci] = 0;
                $semuaTakAda[$kunci] = true;
            }
        }

        while ($antre !== []) {
            // Per kelompok, supaya paling banyak KONKUREN gambar yang ditahan di memori.
            $permintaan = [];

            foreach (array_slice($antre, 0, self::KONKUREN, true) as $kunci => $i) {
                $permintaan[$kunci] = [
                    'url' => $butir[$kunci]['kandidat'][$i],
                    'batas' => $this->batas($butir[$kunci]['jenis']),
                    // Dokumen dialirkan ke berkas sementara, tidak ditahan di memori: ukurannya bisa puluhan MB.
                    'wadah' => $butir[$kunci]['jenis'] === 'berkas' ? (tempnam(sys_get_temp_dir(), 'impor-') ?: null) : null,
                    'indeks' => $i,
                ];
            }

            try {
                $jawaban = $this->minta($permintaan);

                foreach ($permintaan as $kunci => $minta) {
                    [$putusan, $path, $sebab] = $this->terima($disk, $butir[$kunci], $jawaban[$kunci] ?? null, $minta['wadah']);
                    unset($jawaban[$kunci]);

                    if ($putusan === self::TAK_ADA || $putusan === self::TAK_TERPAKAI) {
                        $semuaTakAda[$kunci] = $semuaTakAda[$kunci] && $putusan === self::TAK_ADA;

                        // Sebab yang dilaporkan: alamat pertama yang ada tetapi tidak terpakai (mis. ukuran aslinya
                        // melewati batas), bukan 404 dari varian yang dicoba sesudahnya.
                        if ($putusan === self::TAK_TERPAKAI) {
                            $butir[$kunci]['gagal'] ??= ['url' => $minta['url']] + $sebab;
                        }

                        if (isset($butir[$kunci]['kandidat'][$minta['indeks'] + 1])) {
                            $antre[$kunci] = $minta['indeks'] + 1;

                            continue;
                        }

                        $putusan = $semuaTakAda[$kunci] ? self::HILANG : self::GAGAL;
                    } elseif ($putusan === self::GAGAL) {
                        $butir[$kunci]['gagal'] = ['url' => $minta['url']] + $sebab;
                    }

                    $butir[$kunci]['status'] = $putusan;
                    $butir[$kunci]['path'] = $path;
                    unset($antre[$kunci]);

                    if ($putusan === self::GAGAL) {
                        Log::warning('Gambar atau berkas situs lama gagal diunduh.', array_filter([
                            'url' => $butir[$kunci]['gagal']['url'],
                            'sebab' => $butir[$kunci]['gagal']['teks'],
                            'galat' => $butir[$kunci]['gagal']['galat'] ?? null,
                        ]));
                    }
                }
            } finally {
                foreach ($permintaan as $minta) {
                    if ($minta['wadah'] !== null) {
                        @unlink($minta['wadah']);
                    }
                }
            }
        }
    }

    /**
     * Yang gagal diunduh beserta sebabnya, untuk ditampilkan ke pengelola (lihat lokalkan()).
     *
     * @param  array<string, array<string, mixed>>  $butir
     * @return list<array{jenis: string, nama: string, url: string, sebab: string, sementara: bool}>
     */
    private function rincian(array $butir, ?string $kunciSampul): array
    {
        $rincian = [];

        foreach ($butir as $kunci => $satu) {
            if ($satu['status'] !== self::GAGAL) {
                continue;
            }

            $url = $satu['gagal']['url'] ?? $satu['kandidat'][0];

            $rincian[] = [
                'jenis' => $kunci === $kunciSampul ? 'sampul' : $satu['jenis'],
                'nama' => basename(rawurldecode((string) parse_url($url, PHP_URL_PATH))),
                'url' => $url,
                'sebab' => $satu['gagal']['teks'] ?? 'Belum bisa diunduh.',
                'sementara' => $satu['gagal']['sementara'] ?? true,
            ];
        }

        return $rincian;
    }

    /** Path berkas yang sudah tersimpan dari pengambilan sebelumnya, atau null. */
    private function sudahAda(Filesystem $disk, array $satu): ?string
    {
        if ($satu['jenis'] === 'berkas') {
            return $disk->exists($satu['dasar']) ? $satu['dasar'] : null;
        }

        foreach (['webp', ...array_values(self::JENIS_GAMBAR)] as $ekstensi) {
            if ($disk->exists($satu['dasar'].'.'.$ekstensi)) {
                return $satu['dasar'].'.'.$ekstensi;
            }
        }

        return null;
    }

    /**
     * GET bersamaan ke situs lama. Yang gagal terhubung muncul sebagai exception, bukan Response.
     *
     * @param  array<string, array{url: string, batas: int, wadah: ?string}>  $permintaan  kunci butir => alamat,
     *                                                                                     ukuran terbesar (byte), dan berkas sementara penampung isinya (null: ditahan di memori)
     * @return array<string, mixed> kunci butir => Response atau exception
     */
    private function minta(array $permintaan): array
    {
        $host = SumberWordpress::host($this->domain());
        $alih = [
            'max' => 3,
            'on_redirect' => static function (RequestInterface $permintaan, ResponseInterface $jawaban, UriInterface $tujuan) use ($host) {
                if (strcasecmp($tujuan->getHost(), $host) !== 0) {
                    throw new RequestException(self::PESAN_ALIH, $permintaan);
                }
            },
        ];

        // Berkas yang ukurannya (Content-Length) melewati batas dihentikan sebelum isinya diunduh; jawabannya lalu
        // sampai sebagai 200 tanpa isi (lihat terima()).
        $tolakBesar = static fn (int $batas) => static function (ResponseInterface $jawaban) use ($batas) {
            if ((int) $jawaban->getHeaderLine('Content-Length') > $batas) {
                throw new RuntimeException('Berkas melewati batas ukuran unduhan.');
            }
        };

        try {
            return Http::pool(function (Pool $pool) use ($permintaan, $alih, $tolakBesar) {
                foreach ($permintaan as $kunci => $minta) {
                    $kirim = $pool->as($kunci)
                        ->withUserAgent('PortalBeritaKotaKendari/1.0')
                        ->connectTimeout(10)
                        ->timeout($minta['wadah'] === null ? self::WAKTU_GAMBAR : self::WAKTU_BERKAS)
                        ->withOptions(['allow_redirects' => $alih, 'on_headers' => $tolakBesar($minta['batas'])]);

                    if ($minta['wadah'] !== null) {
                        $kirim->sink($minta['wadah']);
                    }

                    $kirim->get($minta['url']);
                }
            }, self::KONKUREN);
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    /**
     * Periksa satu jawaban dan simpan berkasnya. $wadah = berkas sementara yang menampung isinya (dokumen), atau
     * null bila isinya ada di jawaban.
     *
     * @return array{0: string, 1: ?string, 2: ?array{teks: string, sementara: bool, galat?: string}} [LOKAL, path, null],
     *                                                                                                atau [TAK_ADA|TAK_TERPAKAI|GAGAL, null, sebab]
     */
    private function terima(Filesystem $disk, array $satu, mixed $jawaban, ?string $wadah): array
    {
        if (! $jawaban instanceof Response) {
            return [self::GAGAL, null, self::sebabGalat($jawaban)];
        }

        $kode = $jawaban->status();

        if (in_array($kode, [404, 410], true)) {
            return [self::TAK_ADA, null, self::sebab("Sudah tidak ada di situs lama (HTTP {$kode}).", false)];
        }

        if (! $jawaban->successful()) {
            return [self::GAGAL, null, self::sebab(match (true) {
                $kode >= 500 => "Situs lama sedang galat (HTTP {$kode}).",
                $kode === 429 => 'Situs lama membatasi jumlah permintaan (HTTP 429).',
                default => "Situs lama menolak permintaan (HTTP {$kode}).",
            })];
        }

        $batas = $this->batas($satu['jenis']);
        $dinyatakan = $jawaban->header('Content-Length');

        // Ditolak on_headers karena melewati batas: jawabannya 200 tanpa isi, ukurannya terbaca dari header.
        if ((int) $dinyatakan > $batas) {
            return [self::TAK_TERPAKAI, null, self::terlaluBesar($satu['jenis'], (int) $dinyatakan, $batas)];
        }

        if ($wadah !== null) {
            // Aliran jawabannya ditutup dulu supaya seluruh isinya sudah tertulis ke berkas sementara.
            $jawaban->toPsrResponse()->getBody()->close();
            clearstatcache(true, $wadah);
            $data = null;
            $ukuran = (int) @filesize($wadah);
        } else {
            $data = $jawaban->body();
            $ukuran = strlen($data);
        }

        if ($ukuran === 0) {
            return [self::TAK_TERPAKAI, null, self::sebab('Situs lama mengirim berkas kosong.')];
        }

        if ($ukuran > $batas) {
            return [self::TAK_TERPAKAI, null, self::terlaluBesar($satu['jenis'], $ukuran, $batas)];
        }

        // Unduhan yang terputus di tengah jalan tetap sampai sebagai jawaban 200 dengan isi terpotong.
        if ($dinyatakan !== '' && (int) $dinyatakan !== $ukuran) {
            return [self::GAGAL, null, self::sebab('Unduhan terputus sebelum selesai.')];
        }

        return $satu['jenis'] === 'gambar'
            ? $this->simpanGambar($disk, (string) $data, $satu['dasar'])
            : $this->simpanBerkas($disk, $satu, $wadah, $data);
    }

    /**
     * Simpan gambar: WebP terkompres bila bisa (aturan sama dengan unggahan di editor), kalau tidak data aslinya.
     * Tidak terpakai bila bukan gambar JPEG/PNG/WebP/GIF atau terlalu besar untuk dibuka.
     *
     * @return array{0: string, 1: ?string, 2: ?array} lihat terima()
     */
    private function simpanGambar(Filesystem $disk, string $data, string $dasar): array
    {
        $info = @getimagesizefromstring($data);
        $ekstensi = $info === false ? null : (self::JENIS_GAMBAR[$info[2]] ?? null);

        if ($ekstensi === null) {
            return [self::TAK_TERPAKAI, null, self::sebab('Isinya bukan gambar JPEG, PNG, WebP, atau GIF.', false)];
        }

        if ($info[0] * $info[1] > self::MAKS_PIKSEL) {
            return [self::TAK_TERPAKAI, null, self::sebab("Dimensinya terlalu besar untuk diproses ({$info[0]} × {$info[1]} piksel).", false)];
        }

        $webp = KompresGambar::kompres($data, $info['mime']);
        $path = $dasar.'.'.($webp !== null ? 'webp' : $ekstensi);

        return $disk->put($path, $webp ?? $data) ? [self::LOKAL, $path, null] : [self::GAGAL, null, self::sebabTulis()];
    }

    /**
     * Simpan dokumen apa adanya setelah isinya dicek sesuai jenisnya.
     *
     * @return array{0: string, 1: ?string, 2: ?array} lihat terima()
     */
    private function simpanBerkas(Filesystem $disk, array $satu, ?string $wadah, ?string $data): array
    {
        $tanda = self::TANDA_BERKAS[$satu['ekstensi']];
        $pembuka = $wadah !== null ? (string) @file_get_contents($wadah, false, null, 0, 1024) : substr((string) $data, 0, 1024);

        // PDF boleh diawali beberapa byte lain sebelum tandanya.
        if (! ($satu['ekstensi'] === 'pdf' ? str_contains($pembuka, $tanda) : str_starts_with($pembuka, $tanda))) {
            return [self::TAK_TERPAKAI, null, self::sebab("Isinya tidak sesuai jenis berkasnya (.{$satu['ekstensi']}).", false)];
        }

        if ($wadah === null) {
            $tersimpan = $disk->put($satu['dasar'], (string) $data);
        } else {
            $aliran = @fopen($wadah, 'rb');

            try {
                $tersimpan = $aliran !== false && $disk->put($satu['dasar'], $aliran);
            } finally {
                if (is_resource($aliran)) {
                    fclose($aliran);
                }
            }
        }

        return $tersimpan ? [self::LOKAL, $satu['dasar'], null] : [self::GAGAL, null, self::sebabTulis()];
    }

    /** Ukuran terbesar (byte) yang diunduh: batas unggah gambar dan berkas di Pengaturan. */
    private function batas(string $jenis): int
    {
        return ($jenis === 'gambar' ? PengaturanUnggah::gambarMb() : PengaturanUnggah::berkasMb()) * 1024 * 1024;
    }

    /**
     * Sebab gagal untuk pengelola: kalimatnya, dan apakah mencoba lagi nanti bisa berhasil ($sementara) atau perlu
     * tindakan dulu (menaikkan batas unggah, mengganti berkasnya).
     *
     * @return array{teks: string, sementara: bool}
     */
    private static function sebab(string $teks, bool $sementara = true): array
    {
        return ['teks' => $teks, 'sementara' => $sementara];
    }

    /** @return array{teks: string, sementara: bool} */
    private static function terlaluBesar(string $jenis, int $ukuran, int $batas): array
    {
        $mb = fn (float $nilai) => rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',');
        $batasMb = $batas / 1048576;

        return self::sebab(sprintf(
            'Ukurannya %s MB, melewati batas unggah %s di Pengaturan (%s MB).',
            // Berkas yang hanya sedikit di atas batas tidak boleh tertulis sama dengan batasnya.
            $mb(max(round($ukuran / 1048576, 1), $batasMb + 0.1)),
            $jenis === 'gambar' ? 'gambar' : 'berkas',
            $mb($batasMb),
        ), false);
    }

    /** @return array{teks: string, sementara: bool} */
    private static function sebabTulis(): array
    {
        return self::sebab('Tidak bisa disimpan di penyimpanan portal ini.');
    }

    /**
     * Sebab untuk permintaan yang tidak menghasilkan jawaban (gagal terhubung, kehabisan waktu, dialihkan keluar).
     *
     * @return array{teks: string, sementara: bool, galat?: string}
     */
    private static function sebabGalat(mixed $galat): array
    {
        if (! $galat instanceof Throwable) {
            return self::sebab('Situs lama tidak bisa dihubungi.');
        }

        $pesan = '';

        for ($e = $galat; $e !== null; $e = $e->getPrevious()) {
            $pesan .= ' '.$e->getMessage();
        }

        return match (true) {
            str_contains($pesan, self::PESAN_ALIH) => self::sebab('Alamatnya dialihkan ke luar situs lama, jadi tidak diunduh.', false),
            (bool) preg_match('/timed out|cURL error 28\b/i', $pesan) => self::sebab('Situs lama terlalu lama menjawab.'),
            default => self::sebab('Situs lama tidak bisa dihubungi.'),
        } + ['galat' => $galat->getMessage()];
    }

    /**
     * Ganti alamat di isi berita menurut keadaan tiap butir.
     *
     * @param  array<string, string>  $src
     * @param  array<string, string>  $href
     * @param  array<string, array<string, mixed>>  $butir
     */
    private function tulisUlang(string $isi, array $src, array $href, array $butir): string
    {
        if ($src === [] && $href === []) {
            return $isi;
        }

        $status = fn (?string $kunci) => $kunci === null ? null : $butir[$kunci]['status'];
        $kunciGambar = fn (string $img) => $src[self::atribut($img, 'src') ?? ''] ?? null;
        $dibuang = false;

        // Gambar yang hilang dibuang bersama <figure> dan keterangannya, kecuali ada gambar lain di dalamnya.
        $isi = preg_replace_callback('#<figure\b[^>]*>(?:(?!</?figure\b).)*?</figure>#is', function (array $cocok) use ($status, $kunciGambar, &$dibuang) {
            if (! preg_match_all('/<img\b[^>]*>/i', $cocok[0], $img)) {
                return $cocok[0];
            }

            foreach ($img[0] as $tag) {
                if ($status($kunciGambar($tag)) !== self::HILANG) {
                    return $cocok[0];
                }
            }

            $dibuang = true;

            return '';
        }, $isi) ?? $isi;

        $isi = preg_replace_callback('/<img\b[^>]*>/i', function (array $cocok) use ($status, $kunciGambar, $butir, &$dibuang) {
            $kunci = $kunciGambar($cocok[0]);

            if ($status($kunci) === self::HILANG) {
                $dibuang = true;

                return '';
            }

            if ($status($kunci) !== self::LOKAL) {
                return $cocok[0];
            }

            // srcset dan sizes menunjuk varian di situs lama; bila dibiarkan, peramban tetap memuat dari sana.
            $tag = preg_replace('/\s(?:srcset|sizes)\s*=\s*(["\']).*?\1/is', '', $cocok[0]) ?? $cocok[0];

            return self::gantiAtribut($tag, 'src', '/storage/'.$butir[$kunci]['path']);
        }, $isi) ?? $isi;

        $isi = preg_replace_callback('#(<a\b[^>]*>)(.*?)</a>#is', function (array $cocok) use ($status, $href, $butir) {
            $kunci = $href[self::atribut($cocok[1], 'href') ?? ''] ?? null;

            return match ($status($kunci)) {
                self::LOKAL => self::gantiAtribut($cocok[1], 'href', '/storage/'.$butir[$kunci]['path']).$cocok[2].'</a>',
                self::HILANG => $cocok[2],
                default => $cocok[0],
            };
        }, $isi) ?? $isi;

        if (! $dibuang) {
            return $isi;
        }

        // Bungkus yang kosong setelah gambarnya dibuang, termasuk kerangka galeri WordPress (<ul><li><figure>).
        do {
            $sebelum = $isi;
            $isi = preg_replace([
                '#<a\b[^>]*>\s*</a>#i',
                '#<figure\b[^>]*>\s*</figure>#i',
                '#<li\b[^>]*>\s*</li>#i',
                '#<(ul|ol|p)\b[^>]*>\s*</\1>#i',
            ], '', $isi) ?? $isi;
        } while ($isi !== $sebelum);

        return trim($isi);
    }

    /** Nilai atribut pada satu tag HTML (sudah di-decode), atau null bila tidak ada. */
    private static function atribut(string $tag, string $nama): ?string
    {
        return preg_match('/\s'.$nama.'\s*=\s*(["\'])(.*?)\1/is', $tag, $cocok)
            ? trim(html_entity_decode($cocok[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            : null;
    }

    private static function gantiAtribut(string $tag, string $nama, string $nilai): string
    {
        return preg_replace_callback(
            '/(\s'.$nama.'\s*=\s*)(["\']).*?\2/is',
            fn (array $cocok) => $cocok[1].'"'.e($nilai).'"',
            $tag,
            1,
        ) ?? $tag;
    }

    private static function ekstensi(string $url): string
    {
        return strtolower(pathinfo((string) parse_url(str_starts_with($url, '//') ? 'https:'.$url : $url, PHP_URL_PATH), PATHINFO_EXTENSION));
    }

    /** Nama berkas tanpa ekstensi dan tanpa akhiran ukuran WordPress: foto-1024x683.jpg dan foto.jpg sama-sama "foto". */
    private static function namaInti(string $url): string
    {
        $nama = pathinfo(rawurldecode((string) parse_url(str_starts_with($url, '//') ? 'https:'.$url : $url, PHP_URL_PATH)), PATHINFO_FILENAME);

        return (string) preg_replace('/(?:-scaled|-\d{2,5}x\d{2,5})+$/', '', $nama);
    }

    /** foto-1024x683.jpg menjadi foto.jpg: tebakan alamat ukuran asli dari alamat varian WordPress. */
    private static function tanpaUkuran(string $url): string
    {
        return preg_replace('/-\d{2,5}x\d{2,5}(?=\.[A-Za-z0-9]{2,5}(?:[?#]|$))/', '', $url) ?? $url;
    }
}
