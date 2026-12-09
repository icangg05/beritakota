<?php

namespace App\Support;

/**
 * Dua banner situs publik dan tempat tampilnya, masing-masing satu saja:
 * - banner panjang (LEBAR): di atas judul halaman detail berita;
 * - banner samping (SAMPING): kotak paling atas di kolom samping beranda, halaman kategori, dan detail berita.
 *
 * Di sini juga saran bentuk gambarnya. Yang disarankan adalah rasio (lebar banding tinggi), bukan ukuran piksel:
 * gambar berukuran berapa pun diterima dan dikecilkan mengikuti lebar tempatnya. Form admin hanya memberi catatan
 * bila bentuk gambar jauh dari sarannya (catatan()), tanpa menolaknya.
 *
 * Letak persisnya ada di resources/views/frontend/{home,category,post}.blade.php (komponen <x-banner>), dan
 * denahnya untuk panel di resources/views/components/admin/denah.blade.php.
 */
final class TempatBanner
{
    public const LEBAR = 'lebar';

    public const SAMPING = 'samping';

    /**
     * halaman: halaman tempat banner tampil (kunci HALAMAN) dan letaknya di sana.
     * rasio: bentuk yang disarankan, lebar banding tinggi. contoh: satu ukuran piksel berasio itu, sekitar dua kali
     * ukuran tampilnya supaya tajam di layar berkerapatan tinggi.
     * wajar: batas lebar dibagi tinggi; di luar itu form memberi catatan (banner terlalu tinggi atau terlalu pipih).
     * lebar_tampil: lebar terbesar banner di situs dalam piksel, batas lebar pratinjau di form.
     * hp: hal yang sama untuk gambar pengganti di layar HP (hanya banner panjang).
     *
     * @var array<string, array{label: string, ket: string, halaman: array<string, string>, rasio: array{int, int}, contoh: array{int, int}, wajar: array{float, float}, lebar_tampil: int, hp: ?array{rasio: array{int, int}, contoh: array{int, int}, wajar: array{float, float}, lebar_tampil: int}}>
     */
    public const JENIS = [
        self::LEBAR => [
            'label' => 'Banner panjang',
            'ket' => 'Membentang di atas judul pada halaman detail berita.',
            'halaman' => [
                'berita' => 'Di atas judul berita',
            ],
            'rasio' => [8, 1],
            'contoh' => [1440, 180],
            'wajar' => [4.0, 12.0],
            'lebar_tampil' => 728,
            'hp' => ['rasio' => [16, 5], 'contoh' => [640, 200], 'wajar' => [2.0, 7.0], 'lebar_tampil' => 320],
        ],
        self::SAMPING => [
            'label' => 'Banner samping',
            'ket' => 'Kotak paling atas di kolom samping beranda, halaman kategori, dan detail berita.',
            'halaman' => [
                'beranda' => 'Di atas kotak Terbaru',
                'kategori' => 'Di atas kotak Terpopuler',
                'berita' => 'Di atas kotak Terbaru',
            ],
            'rasio' => [6, 5],
            'contoh' => [720, 600],
            'wajar' => [0.75, 2.0],
            'lebar_tampil' => 360,
            'hp' => null,
        ],
    ];

    /** @var array<string, string> Nama halaman untuk panel. */
    public const HALAMAN = [
        'beranda' => 'Beranda',
        'kategori' => 'Kategori',
        'berita' => 'Detail berita',
    ];

    /** Apakah banner jenis itu punya tempat di halaman itu. */
    public static function ada(string $jenis, string $halaman): bool
    {
        return isset(self::JENIS[$jenis]['halaman'][$halaman]);
    }

    /** Rasio yang disarankan, "8 : 1". */
    public static function rasio(string $jenis, bool $hp = false): string
    {
        [$lebar, $tinggi] = self::aturan($jenis, $hp)['rasio'];

        return "{$lebar} : {$tinggi}";
    }

    /** Contoh ukuran berasio itu, "1440 × 180 px". */
    public static function contoh(string $jenis, bool $hp = false): string
    {
        [$lebar, $tinggi] = self::aturan($jenis, $hp)['contoh'];

        return "{$lebar} × {$tinggi} px";
    }

    /** Lebar terbesar banner di situs dalam piksel. */
    public static function lebarTampil(string $jenis, bool $hp = false): int
    {
        return self::aturan($jenis, $hp)['lebar_tampil'];
    }

    /**
     * Catatan bila gambar berukuran $lebar × $tinggi berbentuk jauh dari rasio yang disarankan, atau null bila
     * bentuknya wajar. Hanya pemberitahuan: gambarnya tetap boleh dipakai, ukuran pikselnya bebas.
     */
    public static function catatan(string $jenis, int $lebar, int $tinggi, bool $hp = false): ?string
    {
        if ($lebar < 1 || $tinggi < 1) {
            return null;
        }

        $aturan = self::aturan($jenis, $hp);
        $rasio = $lebar / $tinggi;
        $saran = self::rasio($jenis, $hp);

        if ($rasio < $aturan['wajar'][0]) {
            return "Gambar ini jauh lebih tinggi daripada rasio yang disarankan ({$saran}), jadi banner akan memakan banyak tempat di halaman.";
        }

        if ($rasio > $aturan['wajar'][1]) {
            return "Gambar ini jauh lebih pipih daripada rasio yang disarankan ({$saran}), jadi tulisannya akan tampil kecil.";
        }

        return null;
    }

    /** @return array{rasio: array{int, int}, contoh: array{int, int}, wajar: array{float, float}, lebar_tampil: int} */
    private static function aturan(string $jenis, bool $hp): array
    {
        $aturan = self::JENIS[$jenis] ?? self::JENIS[self::LEBAR];

        return $hp && $aturan['hp'] ? $aturan['hp'] : $aturan;
    }
}
