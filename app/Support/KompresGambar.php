<?php

namespace App\Support;

use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;

/**
 * Kompres gambar unggahan ke WebP (diadaptasi dari kdi-kendarikota/app/Support/KompresGambar.php).
 * Pengaturan dari admin (App\Support\PengaturanUnggah::kompres(), bawaan config('app.upload.kompres_gambar')).
 * Dipakai sampul berita dan gambar di editor
 * (App\Livewire\Admin\Posts\Form), gambar berita yang diambil dari situs lama (App\Support\MediaWordpress),
 * serta versi kecil untuk tampilan (App\Support\Gambar::kecil).
 *
 * Hanya JPEG/PNG/WebP yang dikonversi. Bila GD di server tidak bisa menulis WebP, atau hasil WebP malah
 * lebih besar dari aslinya, pemanggil menyimpan berkas asli (tidak pernah gagal karena kompres).
 */
final class KompresGambar
{
    private const MIME = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Simpan unggahan sebagai WebP terkompres di "$direktori/$nama". Null bila bukan gambar yang bisa
     * dikompres, kompres dimatikan, GD tanpa WebP, atau hasilnya tidak lebih kecil.
     */
    public static function simpanWebp(UploadedFile $file, Filesystem $disk, string $direktori, string $nama): ?string
    {
        $webp = self::kompres($file->get(), $file->getMimeType());

        if ($webp === null) {
            return null;
        }

        $path = trim($direktori.'/'.$nama, '/');

        return $disk->put($path, $webp) ? $path : null;
    }

    /**
     * Data gambar mentah menjadi WebP terkompres menurut pengaturan admin (dipakai simpanWebp() dan gambar berita
     * hasil impor, App\Support\MediaWordpress). Null bila bukan JPEG/PNG/WebP, kompres dimatikan, GD tanpa WebP,
     * atau hasilnya tidak lebih kecil; pemanggil lalu menyimpan data aslinya.
     */
    public static function kompres(string $data, ?string $mime): ?string
    {
        $atur = PengaturanUnggah::kompres();

        if (! $atur['aktif'] || ! self::didukung() || ! in_array($mime, self::MIME, true)) {
            return null;
        }

        $webp = self::keWebp($data, (int) $atur['lebar_maks'], (int) $atur['kualitas']);

        // Gambar yang sudah hemat bisa malah membengkak setelah di-encode ulang.
        return $webp === null || strlen($webp) >= strlen($data) ? null : $webp;
    }

    /** GD di server mampu menulis WebP? (Docker: ekstensi gd di Dockerfile.) */
    public static function didukung(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatefromstring');
    }

    /** Null kalau GD tidak bisa membaca datanya (rusak, GIF animasi, format tanpa dukungan, dsb.). */
    public static function keWebp(string $data, int $lebarMaks, int $kualitas): ?string
    {
        if (! self::didukung()) {
            return null;
        }

        $info = @getimagesizefromstring($data);
        $gambar = $info === false ? false : @imagecreatefromstring($data);

        if ($gambar === false) {
            return null;
        }

        imagepalettetotruecolor($gambar);

        if ($info[2] === IMAGETYPE_JPEG) {
            $gambar = self::luruskan($gambar, $data);
        }

        if (imagesx($gambar) > $lebarMaks) {
            $gambar = self::perkecil($gambar, $lebarMaks);
        }

        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);
        ob_start();
        imagewebp($gambar, null, $kualitas);

        return ob_get_clean() ?: null;
    }

    // Bukan imagescale(): pada PNG berpalet (setelah imagepalettetotruecolor) ia membuang alfa, sehingga bagian
    // transparan menjadi hitam. Disalin ke kanvas yang transparan sejak awal.
    private static function perkecil(GdImage $gambar, int $lebar): GdImage
    {
        $tinggi = max(1, (int) round(imagesy($gambar) * $lebar / imagesx($gambar)));
        $baru = imagecreatetruecolor($lebar, $tinggi);
        imagealphablending($baru, false);
        imagesavealpha($baru, true);
        imagefilledrectangle($baru, 0, 0, $lebar - 1, $tinggi - 1, imagecolorallocatealpha($baru, 0, 0, 0, 127));
        imagecopyresampled($baru, $gambar, 0, 0, 0, 0, $lebar, $tinggi, imagesx($gambar), imagesy($gambar));

        return $baru;
    }

    // Foto ponsel disimpan miring dengan tag EXIF Orientation. WebP tidak membawa EXIF itu, jadi pikselnya
    // harus diputar dulu atau hasilnya tampil miring.
    private static function luruskan(GdImage $gambar, string $data): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $gambar;
        }

        $aliran = fopen('php://memory', 'r+');
        fwrite($aliran, $data);
        rewind($aliran);
        $exif = @exif_read_data($aliran) ?: [];
        fclose($aliran);

        // Orientasi cermin (2, 4, 5, 7) diabaikan, hampir tidak pernah keluar dari kamera.
        return match ($exif['Orientation'] ?? 1) {
            3 => imagerotate($gambar, 180, 0),
            6 => imagerotate($gambar, -90, 0),
            8 => imagerotate($gambar, 90, 0),
            default => $gambar,
        };
    }
}
