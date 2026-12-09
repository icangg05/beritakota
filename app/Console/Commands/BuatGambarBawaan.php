<?php

namespace App\Console\Commands;

use App\Support\Gambar;
use App\Support\KompresGambar;
use GdImage;
use Illuminate\Console\Command;

/**
 * Membuat public/image/bawaan.webp, gambar pengganti saat sampul atau gambar berita kosong atau berkasnya hilang
 * (App\Support\Gambar::url). Ukurannya 1200×700, rasio 12:7 seperti potongan foto berita di portal. Sekaligus
 * membuat public/image/bawaan.jpg (1200×630), gambar pratinjau tautan (og:image) berita tanpa sampul dari lukisan
 * yang sama, dan public/image/situs.jpg (1200×630), gambar pratinjau tautan beranda dan halaman lain tanpa gambar
 * sendiri: lambang Pemerintah Kota Kendari (public/image/kota-kendari.png) di tengah latar biru tua.
 *
 * Isinya ilustrasi pagi di Teluk Kendari, digambar langsung dengan GD (tanpa berkas sumber): langit biru yang
 * menghangat di cakrawala, matahari terbit di antara kedua pilon Jembatan Teluk Kendari, perbukitan berlapis, laut
 * dengan pantulan cahaya, perahu layar, dan Tugu MTQ bersama rumah adat serta pohon kelapa di daratan depan. Bentuk
 * tugu dan jembatan mengikuti siluet latar situs yang lama (public/image/latar/kendari-kiri.svg dan kendari-kanan.svg;
 * berkasnya disimpan sebagai acuan bentuk ini, walau latar situs kini memakai kendari-kota-{kiri,kanan}.webp).
 *
 * Semua koordinat memakai bidang acuan 1200×700. Gambar dilukis beberapa kali lebih besar (HALUS) lalu diperkecil
 * supaya tepi bentuknya halus. Yang penting berada di tengah, jadi tetap utuh saat dipotong persegi di daftar admin.
 */
class BuatGambarBawaan extends Command
{
    protected $signature = 'app:gambar-bawaan
        {--lebar=1200 : Lebar gambar (px); tinggi mengikuti rasio 12:7}
        {--kualitas=82 : Kualitas WebP 1-100}';

    protected $description = 'Buat gambar bawaan (public/image/bawaan.webp dan bawaan.jpg) untuk gambar berita yang tidak ada, serta gambar pratinjau tautan situs (situs.jpg)';

    private const LEBAR = 1200;

    private const TINGGI = 700;

    /** Tinggi lambang di gambar pratinjau tautan situs (px dari 630): tetap utuh bila dipotong persegi di tengah. */
    private const TINGGI_LAMBANG = 440;

    /** Garis air: batas perbukitan dan laut. */
    private const CAKRAWALA = 470;

    /** Titik pusat matahari, tepat di antara kedua pilon jembatan. */
    private const MATAHARI = [780, 345];

    private const NAVY = '#173454';

    private const JEMBATAN = '#2a5a94';

    private GdImage $kanvas;

    /** Piksel kanvas per satuan bidang acuan. */
    private float $k = 1;

    /** Geser dan skala bentuk yang sedang digambar (lihat pindah()). */
    private float $ox = 0;

    private float $oy = 0;

    private float $s = 1;

    public function handle(): int
    {
        if (! KompresGambar::didukung()) {
            $this->error('GD dengan dukungan WebP dibutuhkan.');

            return self::FAILURE;
        }

        $lebar = max(240, (int) $this->option('lebar'));
        $tinggi = (int) round($lebar * self::TINGGI / self::LEBAR);
        $halus = $lebar > 1600 ? 2 : 3;

        $this->k = $lebar * $halus / self::LEBAR;
        $this->kanvas = imagecreatetruecolor($lebar * $halus, $tinggi * $halus);
        imagealphablending($this->kanvas, true);

        $this->langit();
        $this->bukit();
        $this->laut();
        $this->jembatan();
        $this->perahu();
        $this->daratan();
        $this->tugu();
        $this->burung();

        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagecopyresampled($hasil, $this->kanvas, 0, 0, 0, 0, $lebar, $tinggi, $lebar * $halus, $tinggi * $halus);

        $tujuan = public_path(Gambar::BAWAAN);
        $berhasil = imagewebp($hasil, $tujuan, max(1, min(100, (int) $this->option('kualitas'))));

        if (! $berhasil) {
            $this->error("Gagal menulis {$tujuan}.");

            return self::FAILURE;
        }

        $this->info(sprintf('Dibuat %s (%d×%d, %s KB).', Gambar::BAWAAN, $lebar, $tinggi, number_format(filesize($tujuan) / 1024, 1, ',', '.')));

        if ($this->bagikan($lebar * $halus, $tinggi * $halus) !== self::SUCCESS) {
            return self::FAILURE;
        }

        return $this->situs();
    }

    /**
     * Versi JPEG 1200×630 untuk pratinjau tautan (Gambar::BAGIKAN): potongan tengah lukisan yang sama, selalu
     * seukuran itu berapa pun --lebar.
     */
    private function bagikan(int $lebarKanvas, int $tinggiKanvas): int
    {
        $potong = (int) round($lebarKanvas * Gambar::BAGIKAN_TINGGI / Gambar::BAGIKAN_LEBAR);
        $hasil = imagecreatetruecolor(Gambar::BAGIKAN_LEBAR, Gambar::BAGIKAN_TINGGI);
        imagecopyresampled(
            $hasil, $this->kanvas, 0, 0, 0, intdiv($tinggiKanvas - $potong, 2),
            Gambar::BAGIKAN_LEBAR, Gambar::BAGIKAN_TINGGI, $lebarKanvas, $potong,
        );

        return $this->tulisJpeg($hasil, Gambar::BAGIKAN, 86);
    }

    /**
     * Gambar pratinjau tautan situs (Gambar::SITUS), seukuran bagikan(): lambang Pemerintah Kota Kendari
     * (Gambar::LAMBANG) di tengah latar biru tua situs. Satu-satunya keluaran yang memakai berkas sumber.
     */
    private function situs(): int
    {
        $sumber = public_path(Gambar::LAMBANG);
        $lambang = is_file($sumber) ? @imagecreatefrompng($sumber) : false;

        if (! $lambang) {
            $this->error("Lambang {$sumber} tidak terbaca.");

            return self::FAILURE;
        }

        $hasil = imagecreatetruecolor(Gambar::BAGIKAN_LEBAR, Gambar::BAGIKAN_TINGGI);
        [$r, $g, $b] = sscanf(self::NAVY, '#%02x%02x%02x');
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, $r, $g, $b));

        $tinggi = self::TINGGI_LAMBANG;
        $lebar = (int) round(imagesx($lambang) * $tinggi / imagesy($lambang));
        imagecopyresampled(
            $hasil, $lambang, intdiv(Gambar::BAGIKAN_LEBAR - $lebar, 2), intdiv(Gambar::BAGIKAN_TINGGI - $tinggi, 2), 0, 0,
            $lebar, $tinggi, imagesx($lambang), imagesy($lambang),
        );

        return $this->tulisJpeg($hasil, Gambar::SITUS, 90);
    }

    /** Simpan gambar pratinjau tautan sebagai JPEG progresif di folder public dan laporkan ukurannya. */
    private function tulisJpeg(GdImage $gambar, string $berkas, int $kualitas): int
    {
        imageinterlace($gambar, true);

        $tujuan = public_path($berkas);

        if (! imagejpeg($gambar, $tujuan, $kualitas)) {
            $this->error("Gagal menulis {$tujuan}.");

            return self::FAILURE;
        }

        $this->info(sprintf('Dibuat %s (%d×%d, %s KB).', $berkas, imagesx($gambar), imagesy($gambar), number_format(filesize($tujuan) / 1024, 1, ',', '.')));

        return self::SUCCESS;
    }

    /** Langit, pijar dan cakram matahari, lalu awan. */
    private function langit(): void
    {
        $this->gradien(0, self::CAKRAWALA, [[0, '#2f72b9'], [0.5, '#7ab5e8'], [0.82, '#cfe6f7'], [1, '#ffeecb']]);

        [$mx, $my] = self::MATAHARI;

        // Pijar: cakram bening bertumpuk yang makin pekat ke arah matahari, sehingga tepinya larut ke langit. Lingkar
        // luar putih (kuning di atas biru tampak kehijauan), baru menghangat di dekat matahari.
        for ($r = 330; $r > 62; $r -= 3) {
            $dekat = (330 - $r) / 268;

            $this->elips($mx, $my, $r, $r, $this->warna($dekat < 0.55 ? '#ffffff' : '#ffeebc', 0.003 + 0.024 * $dekat ** 1.5));
        }

        $this->elips($mx, $my, 62, 62, $this->warna('#fff3c9', 0.9));
        $this->elips($mx, $my, 54, 54, $this->warna('#fffdf5'));

        $this->awan(150, 150, 1.15, '#ffffff');
        $this->awan(1015, 112, 1.0, '#f4faff');
        $this->awan(575, 172, 0.6, '#e9f4fd');
        $this->awan(62, 270, 0.5, '#dcedfb');
    }

    /** Segumpal awan pipih: alas lonjong dan tiga gumpalan di atasnya. Warna pekat agar tumpukannya tidak berbekas. */
    private function awan(float $x, float $y, float $skala, string $hex): void
    {
        $warna = $this->warna($hex);

        foreach ([[0, 10, 96, 13], [-44, 0, 36, 20], [-4, -12, 44, 30], [44, -2, 38, 22]] as [$dx, $dy, $rx, $ry]) {
            $this->elips($x + $dx * $skala, $y + $dy * $skala, $rx * $skala, $ry * $skala, $warna);
        }
    }

    /** Dua lapis perbukitan jauh (makin jauh makin pucat), lalu dua tanjung tempat jembatan berpijak. */
    private function bukit(): void
    {
        $dasar = self::CAKRAWALA + 4;

        $this->punggung(fn (float $x) => 428 + 15 * sin($x / 150 + 0.4) + 8 * sin($x / 58 + 1.3), $dasar, '#b6d2ec');
        $this->punggung(fn (float $x) => 449 + 12 * sin($x / 190 + 2.6) + 6 * sin($x / 73 + 0.2), $dasar, '#8fb7df');

        $tanjung = $this->warna('#5a8ec6');

        $this->poligon([
            ...$this->kurva([[425, $dasar], [480, 462], [520, 426], [572, 425]]),
            ...$this->kurva([[572, 425], [622, 424], [650, 452], [682, $dasar]]),
        ], $tanjung);

        $this->poligon([
            ...$this->kurva([[898, $dasar], [940, 452], [985, 428], [1040, 426]]),
            ...$this->kurva([[1040, 426], [1100, 424], [1150, 404], [1200, 398]]),
            [1200, $dasar],
        ], $tanjung);
    }

    /** Laut, garis cahaya di cakrawala, pantulan matahari yang melebar ke bawah, dan riak. */
    private function laut(): void
    {
        $this->gradien(self::CAKRAWALA, self::TINGGI, [[0, '#b3d6f3'], [0.3, '#6ba6de'], [1, '#1f5d9f']]);
        $this->kotak(0, self::CAKRAWALA, self::LEBAR, 2, $this->warna('#eef7fe', 0.75));

        [$mx] = self::MATAHARI;

        for ($i = 0; $i < 23; $i++) {
            $lebar = (16 + $i * 5.4) * (0.72 + 0.28 * sin($i * 1.7));

            $this->elips($mx + 13 * sin($i * 2.3), 477 + $i * 9.6, $lebar, 2.3, $this->warna('#fff1c9', 0.88 - $i * 0.028));
        }

        $riak = $this->warna('#ffffff', 0.34);

        foreach ([
            [120, 490, 70], [250, 506, 60], [470, 493, 60], [590, 507, 50], [880, 506, 60], [1080, 498, 70],
            [640, 590, 60], [960, 562, 80], [1110, 602, 70], [700, 642, 80], [900, 656, 70], [1040, 682, 80],
        ] as [$x, $y, $panjang]) {
            $this->kotak($x, $y, $panjang, 2, $riak);
        }
    }

    /**
     * Jembatan Teluk Kendari, koordinat dari kendari-kanan.svg: kabel, gelagar melengkung, pilar, dan dua pilon
     * berbentuk H. Kedua ujungnya disambung jalan pendek sampai ke punggung tanjung.
     */
    private function jembatan(): void
    {
        $warna = $this->warna(self::JEMBATAN);
        $kabel = $this->warna(self::JEMBATAN, 0.8);

        $this->pindah(609.5, self::CAKRAWALA - 0.62 * 830, 0.62);

        $ujungKabel = [
            157 => [[42, 768.7], [65, 756], [87, 746.1], [108, 738.2], [129, 731.6]],
            163 => [[278, 709.9], [255, 710.9], [233, 712.5], [212, 714.8], [191, 717.9]],
            387 => [[272, 710.1], [295, 709.6], [317, 710], [338, 710.9], [359, 712.5]],
            393 => [[508, 743.5], [485, 736.2], [463, 730.2], [442, 725.2], [421, 721]],
        ];

        foreach ($ujungKabel as $x => $ujung) {
            foreach ($ujung as $i => [$tx, $ty]) {
                $this->garis($x, 430 + $i * 10, $tx, $ty, 2, $kabel);
            }
        }

        $this->poligon([
            ...$this->kurva([[40, 770], [150, 700], [380, 682], [560, 764]]),
            ...$this->kurva([[560, 775], [380, 695], [150, 713], [40, 781]]),
        ], $warna);

        foreach ([[87, 753], [467, 740], [512, 754]] as [$x, $y]) {
            $this->kotak($x, $y, 6, 830 - $y, $warna);
        }

        foreach ([[145, 735.8], [375, 728]] as [$x, $balok]) {
            $this->kotak($x, 380, 9, 450, $warna);
            $this->kotak($x + 21, 380, 9, 450, $warna);
            $this->kotak($x, 392, 30, 10, $warna);
            $this->kotak($x, $balok, 30, 8, $warna);
            $this->kotak($x - 11, 814, 52, 16, $warna);
        }

        $this->pindah();
        $this->poligon([[634.3, 432.8], [572, 425.5], [572, 431], [634.3, 439.6]], $warna);
        $this->poligon([[956.7, 429.1], [1040, 426], [1040, 431.5], [956.7, 435.9]], $warna);
    }

    /** Perahu layar kecil di kanan, dengan bayangannya di air. */
    private function perahu(): void
    {
        $this->pindah(1035, 548);

        $navy = $this->warna(self::NAVY);

        $this->poligon([[-2, -50], [-2, -5], [27, -5]], $this->warna('#fffdf5'));
        $this->poligon([[-7, -42], [-7, -5], [-25, -5]], $this->warna('#eaf3fc'));
        $this->kotak(-5.2, -54, 2.4, 54, $navy);
        $this->poligon([[-36, -2], [36, -2], [25, 9], [-25, 9]], $navy);

        foreach ([[-24, 14, 50], [-15, 20, 34], [-8, 26, 18]] as [$x, $y, $panjang]) {
            $this->kotak($x, $y, $panjang, 2, $this->warna(self::NAVY, 0.3));
        }

        $this->pindah();
    }

    /**
     * Daratan depan di kiri bawah, tempat tugu, rumah adat, dan pohon kelapa berdiri: buih dan pasir pantai di
     * tepinya (bentuk yang sama digeser ke arah laut), lalu lapis tanah yang lebih gelap di sudut terdekat.
     */
    private function daratan(): void
    {
        $tepi = [
            [0, self::TINGGI],
            ...$this->kurva([[0, 545], [160, 548], [330, 548], [470, 562]]),
            ...$this->kurva([[470, 562], [540, 570], [600, 640], [640, self::TINGGI]]),
        ];

        foreach ([[13, -6, '#ffffff', 0.4], [7, -3.5, '#f3deb0', 1], [0, 0, '#214b7c', 1]] as [$x, $y, $hex, $kepekatan]) {
            $this->pindah($x, $y);
            $this->poligon($tepi, $this->warna($hex, $kepekatan));
        }

        $this->pindah();
        $this->poligon([[0, self::TINGGI], ...$this->kurva([[0, 612], [150, 598], [300, 640], [430, self::TINGGI]])], $this->warna('#1a3f6b'));
    }

    /**
     * Tugu MTQ (Menara Persatuan), bangunan beratap kubah, rumah adat bertanduk, dan pohon kelapa; koordinat dari
     * kendari-kiri.svg. Tiga sela mendatar di badan tugu dibiarkan tembus ke langit di belakangnya.
     */
    private function tugu(): void
    {
        $this->pindah(330 - 0.7 * 470, 560 - 0.7 * 819, 0.7);

        $navy = $this->warna(self::NAVY);
        $sela = array_map(fn (array $s) => $this->salin(...$s), [[426, 268, 88, 7], [400, 470, 140, 7], [412, 244, 116, 3]]);

        // Pohon kelapa kiri dan kanan.
        foreach ([[130, 120, 734, 128], [600, 610, 738, 602]] as [$kaki, $pucuk, $y, $lengkung]) {
            $this->sapuan($this->kurva([[$kaki, 824], [$kaki, 812], [$lengkung, 773], [$pucuk, $y]]), 5, $navy);

            foreach ([[-17, -8, -34, 14], [-13, -8, -26, 26], [15, -8, 30, 12], [12, -8, 24, 26], [-3, -9.6, -6, -16], [7, -7.2, 14, -12], [-10, -3.6, -20, -6]] as [$cx, $cy, $ex, $ey]) {
                $this->sapuan($this->kurva([[$pucuk, $y], [$pucuk + $cx, $y + $cy], [$pucuk + $ex, $y + $ey]]), 3.5, $navy);
            }
        }

        // Bangunan beratap kubah dengan dua sirip di sisinya.
        $this->kotak(160, 800, 140, 20, $navy);
        $this->kotak(178, 772, 104, 28, $navy);
        $this->kotak(228.5, 716, 3, 16, $navy);
        $this->poligon([
            ...$this->kurva([[200, 772], [200, 744], [216, 734], [230, 730]]),
            ...$this->kurva([[230, 730], [244, 734], [260, 744], [260, 772]]),
        ], $navy);
        $this->poligon([[164, 800], ...$this->kurva([[164, 690], [174, 712], [178, 750], [178, 800]])], $navy);
        $this->poligon([[296, 800], ...$this->kurva([[296, 690], [286, 712], [282, 750], [282, 800]])], $navy);

        // Rumah adat kecil dengan tanduk silang di bubungan.
        $this->kotak(318, 795, 38, 11.6, $navy);

        foreach ([318.5, 329.5, 341.5, 352.5] as $x) {
            $this->kotak($x, 806, 3, 14, $navy);
        }

        $this->poligon([[309, 796], [337, 774.9], [365, 796]], $navy);
        $this->poligon([[335, 778.9], [325, 760.9], [329, 759.9], [339, 773.9]], $navy);
        $this->poligon([[339, 778.9], [349, 760.9], [345, 759.9], [335, 773.9]], $navy);

        // Tugu: puncak, anjungan, badan, bola, tiga kaki, dan undakan.
        $this->poligon([[469, 150], [471, 150], [475, 200], [465, 200]], $navy);
        $this->kotak(462, 198, 16, 12, $navy);
        $this->poligon([
            ...$this->kurva([[450, 211], [462, 206], [478, 206], [490, 211]]),
            ...$this->kurva([[490, 211], [510, 218], [526, 226], [533, 236]]),
            ...$this->kurva([[533, 248], [526, 254], [518, 257], [514, 258]]),
            ...$this->kurva([[426, 258], [422, 257], [414, 254], [407, 248]]),
            ...$this->kurva([[407, 236], [414, 226], [430, 218], [450, 211]]),
        ], $navy);
        $this->poligon([[425, 256], [515, 256], [498, 300], [442, 300]], $navy);
        $this->poligon([[443, 298], [497, 298], [502, 446], [438, 446]], $navy);
        $this->poligon([[362, 794], [374, 468], [422, 550], [394, 794]], $navy);
        $this->poligon([[578, 794], [566, 468], [518, 550], [546, 794]], $navy);
        $this->poligon([[463, 794], [467, 470], [473, 470], [477, 794]], $navy);
        $this->elips(470, 497, 66, 66, $navy);
        $this->kotak(413, 564, 114, 11, $navy);
        $this->poligon([[441, 574], [499, 574], [503, 794], [437, 794]], $navy);
        $this->kotak(378, 794, 184, 9, $navy);
        $this->kotak(364, 802, 212, 9, $navy);
        $this->kotak(350, 810, 240, 9, $navy);

        array_map(fn (array $s) => $this->tempel(...$s), $sela);

        $this->pindah();
    }

    /** Beberapa burung kecil di langit, kiri matahari. */
    private function burung(): void
    {
        $navy = $this->warna(self::NAVY);

        foreach ([[600, 250, 1.0], [634, 231, 0.8], [565, 273, 0.72], [512, 236, 0.6]] as [$x, $y, $skala]) {
            $this->pindah($x, $y, $skala);
            $this->sapuan($this->kurva([[-10, 1], [-6, -6], [0, 0]]), 1.9, $navy);
            $this->sapuan($this->kurva([[0, 0], [6, -6], [10, 1]]), 1.9, $navy);
        }

        $this->pindah();
    }

    /** Atur geser dan skala untuk bentuk berikutnya; tanpa argumen kembali ke bidang acuan. */
    private function pindah(float $x = 0, float $y = 0, float $skala = 1): void
    {
        [$this->ox, $this->oy, $this->s] = [$x, $y, $skala];
    }

    /** Titik bidang acuan (setelah geser dan skala) menjadi piksel kanvas. */
    private function titik(float $x, float $y): array
    {
        return [(int) round(($this->ox + $this->s * $x) * $this->k), (int) round(($this->oy + $this->s * $y) * $this->k)];
    }

    /** Warna dari "#rrggbb" dengan kepekatan 0-1 (alpha GD: 0 pekat, 127 bening). */
    private function warna(string $hex, float $kepekatan = 1): int
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return imagecolorallocatealpha($this->kanvas, $r, $g, $b, (int) round(127 * (1 - max(0, min(1, $kepekatan)))));
    }

    /** Gradien tegak selebar gambar dari $y1 ke $y2; $henti berisi [posisi 0-1, "#rrggbb"] berurutan. */
    private function gradien(float $y1, float $y2, array $henti): void
    {
        $atas = (int) round($y1 * $this->k);
        $bawah = (int) round($y2 * $this->k);
        $warna = array_map(fn (array $h) => [$h[0], sscanf($h[1], '#%02x%02x%02x')], $henti);

        for ($y = $atas; $y < $bawah; $y++) {
            $t = ($y - $atas) / max(1, $bawah - $atas - 1);
            $i = 0;

            while ($i < count($warna) - 2 && $t > $warna[$i + 1][0]) {
                $i++;
            }

            [[$p, $a], [$q, $z]] = [$warna[$i], $warna[$i + 1]];
            $u = max(0, min(1, ($t - $p) / max(1e-6, $q - $p)));
            [$r, $g, $b] = array_map(fn (int $dari, int $ke) => (int) round($dari + ($ke - $dari) * $u), $a, $z);

            imageline($this->kanvas, 0, $y, imagesx($this->kanvas) - 1, $y, imagecolorallocate($this->kanvas, $r, $g, $b));
        }
    }

    /** Punggung bukit selebar gambar: tepi atasnya mengikuti $tinggi(x), bagian bawahnya rata di $dasar. */
    private function punggung(callable $tinggi, float $dasar, string $hex): void
    {
        $titik = [[0, $dasar]];

        for ($x = 0; $x <= self::LEBAR; $x += 8) {
            $titik[] = [$x, $tinggi($x)];
        }

        $titik[] = [self::LEBAR, $dasar];

        $this->poligon($titik, $this->warna($hex));
    }

    /** Titik-titik di sepanjang kurva Bézier kuadrat (3 titik kendali) atau kubik (4 titik kendali). */
    private function kurva(array $p, int $ruas = 24): array
    {
        $titik = [];

        for ($i = 0; $i <= $ruas; $i++) {
            $t = $i / $ruas;
            $u = 1 - $t;
            $bobot = count($p) === 3
                ? [$u * $u, 2 * $u * $t, $t * $t]
                : [$u ** 3, 3 * $u * $u * $t, 3 * $u * $t * $t, $t ** 3];

            $titik[] = [
                array_sum(array_map(fn (array $q, float $w) => $q[0] * $w, $p, $bobot)),
                array_sum(array_map(fn (array $q, float $w) => $q[1] * $w, $p, $bobot)),
            ];
        }

        return $titik;
    }

    private function poligon(array $titik, int $warna): void
    {
        $rata = [];

        foreach ($titik as [$x, $y]) {
            array_push($rata, ...$this->titik($x, $y));
        }

        imagefilledpolygon($this->kanvas, $rata, $warna);
    }

    private function kotak(float $x, float $y, float $lebar, float $tinggi, int $warna): void
    {
        [$x1, $y1] = $this->titik($x, $y);
        [$x2, $y2] = $this->titik($x + $lebar, $y + $tinggi);

        imagefilledrectangle($this->kanvas, $x1, $y1, max($x1, $x2 - 1), max($y1, $y2 - 1), $warna);
    }

    private function elips(float $x, float $y, float $rx, float $ry, int $warna): void
    {
        [$px, $py] = $this->titik($x, $y);
        $skala = 2 * $this->s * $this->k;

        imagefilledellipse($this->kanvas, $px, $py, max(1, (int) round($rx * $skala)), max(1, (int) round($ry * $skala)), $warna);
    }

    private function garis(float $x1, float $y1, float $x2, float $y2, float $tebal, int $warna): void
    {
        [$ax, $ay] = $this->titik($x1, $y1);
        [$bx, $by] = $this->titik($x2, $y2);

        imagesetthickness($this->kanvas, max(1, (int) round($tebal * $this->s * $this->k)));
        imageline($this->kanvas, $ax, $ay, $bx, $by, $warna);
        imagesetthickness($this->kanvas, 1);
    }

    /** Sapuan kuas berujung bulat di sepanjang titik-titik: cap lingkaran rapat. Pakai warna pekat. */
    private function sapuan(array $titik, float $tebal, int $warna): void
    {
        $r = $tebal / 2;

        for ($i = 1, $n = count($titik); $i < $n; $i++) {
            [[$ax, $ay], [$bx, $by]] = [$titik[$i - 1], $titik[$i]];
            $langkah = max(1, (int) ceil(hypot($bx - $ax, $by - $ay) / max(0.2, $r / 2)));

            for ($j = 0; $j <= $langkah; $j++) {
                $this->elips($ax + ($bx - $ax) * $j / $langkah, $ay + ($by - $ay) * $j / $langkah, $r, $r, $warna);
            }
        }
    }

    /** Salin sepetak kanvas (koordinat bidang acuan) untuk ditempel lagi nanti. */
    private function salin(float $x, float $y, float $lebar, float $tinggi): array
    {
        [$x1, $y1] = $this->titik($x, $y);
        [$x2, $y2] = $this->titik($x + $lebar, $y + $tinggi);
        $petak = imagecreatetruecolor(max(1, $x2 - $x1), max(1, $y2 - $y1));

        imagecopy($petak, $this->kanvas, 0, 0, $x1, $y1, imagesx($petak), imagesy($petak));

        return [$petak, $x1, $y1];
    }

    private function tempel(GdImage $petak, int $x, int $y): void
    {
        imagecopy($this->kanvas, $petak, $x, $y, 0, 0, imagesx($petak), imagesy($petak));
    }
}
