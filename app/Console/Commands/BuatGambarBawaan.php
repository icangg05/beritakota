<?php

namespace App\Console\Commands;

use App\Support\Gambar;
use App\Support\KompresGambar;
use Illuminate\Console\Command;

/**
 * Membuat public/image/bawaan.webp, gambar pengganti saat sampul atau gambar berita kosong atau berkasnya hilang
 * (App\Support\Gambar::url). Ukurannya 1200×700, rasio 12:7 seperti potongan foto berita di portal: gradien langit
 * yang sama dengan latar situs (#eef3f8 ke #d2deea) dan lambang Kota Kendari yang dipudarkan di tengah.
 */
class BuatGambarBawaan extends Command
{
    protected $signature = 'app:gambar-bawaan
        {--lebar=1200 : Lebar gambar (px); tinggi mengikuti rasio 12:7}
        {--kualitas=82 : Kualitas WebP 1-100}';

    protected $description = 'Buat gambar bawaan WebP (public/image/bawaan.webp) untuk gambar berita yang tidak ada';

    private const ATAS = [0xEE, 0xF3, 0xF8];

    private const BAWAH = [0xD2, 0xDE, 0xEA];

    /** Kepekatan lambang (0-1). */
    private const KEPEKATAN = 0.55;

    public function handle(): int
    {
        if (! KompresGambar::didukung() || ! function_exists('imagecreatefrompng')) {
            $this->error('GD dengan dukungan WebP dan PNG dibutuhkan.');

            return self::FAILURE;
        }

        $lebar = max(240, (int) $this->option('lebar'));
        $tinggi = (int) round($lebar * 7 / 12);
        $kanvas = imagecreatetruecolor($lebar, $tinggi);

        // Gradien tegak dari ATAS ke BAWAH.
        for ($y = 0; $y < $tinggi; $y++) {
            $t = $y / max(1, $tinggi - 1);
            [$r, $g, $b] = array_map(fn ($a, $z) => (int) round($a + ($z - $a) * $t), self::ATAS, self::BAWAH);
            imageline($kanvas, 0, $y, $lebar - 1, $y, imagecolorallocate($kanvas, $r, $g, $b));
        }

        $lambang = imagecreatefrompng(public_path('image/kota-kendari.png'));
        $tinggiLambang = (int) round($tinggi * 0.4);
        $lebarLambang = (int) round(imagesx($lambang) * $tinggiLambang / imagesy($lambang));
        $kecil = imagecreatetruecolor($lebarLambang, $tinggiLambang);
        imagealphablending($kecil, false);
        imagesavealpha($kecil, true);
        imagefill($kecil, 0, 0, imagecolorallocatealpha($kecil, 0, 0, 0, 127));
        imagecopyresampled($kecil, $lambang, 0, 0, 0, 0, $lebarLambang, $tinggiLambang, imagesx($lambang), imagesy($lambang));
        $this->pudarkan($kecil);

        imagealphablending($kanvas, true);
        imagecopy($kanvas, $kecil, intdiv($lebar - $lebarLambang, 2), intdiv($tinggi - $tinggiLambang, 2), 0, 0, $lebarLambang, $tinggiLambang);

        $tujuan = public_path(Gambar::BAWAAN);
        $berhasil = imagewebp($kanvas, $tujuan, max(1, min(100, (int) $this->option('kualitas'))));

        if (! $berhasil) {
            $this->error("Gagal menulis {$tujuan}.");

            return self::FAILURE;
        }

        $this->info(sprintf('Dibuat %s (%d×%d, %s KB).', Gambar::BAWAAN, $lebar, $tinggi, number_format(filesize($tujuan) / 1024, 1, ',', '.')));

        return self::SUCCESS;
    }

    /** Kurangi kepekatan setiap piksel (alpha GD: 0 pekat, 127 bening). */
    private function pudarkan(\GdImage $gambar): void
    {
        for ($x = 0, $w = imagesx($gambar); $x < $w; $x++) {
            for ($y = 0, $h = imagesy($gambar); $y < $h; $y++) {
                $warna = imagecolorat($gambar, $x, $y);
                $alpha = ($warna >> 24) & 0x7F;
                $baru = (int) round(127 - (127 - $alpha) * self::KEPEKATAN);
                imagesetpixel($gambar, $x, $y, ($warna & 0xFFFFFF) | ($baru << 24));
            }
        }
    }
}
