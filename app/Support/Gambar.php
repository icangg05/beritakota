<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Gambar siap tampil (diadaptasi dari kdi-kendarikota/app/Support/Gambar.php).
 *
 * url() memeriksa berkas fisiknya lewat App\Support\Berkas dan memakai gambar bawaan (BAWAAN, WebP) bila nilainya
 * kosong atau berkasnya tidak ada. URL situs lain (mis. gambar berita hasil impor yang belum berhasil disalin dari
 * situs lama) dipakai apa adanya; bila ternyata gagal dimuat, peramban menukarnya ke gambar bawaan
 * (resources/js/gambar-bawaan.js).
 *
 * kecil() membuat versi kecil WebP sekali saat pertama diminta lalu menyimpannya di storage/app/public/thumb/{lebar}/…,
 * dan membuatnya ulang bila berkas aslinya lebih baru. Bila berkas asli tidak ada: null. Bila GD tanpa WebP, berkas
 * tidak terbaca, atau thumbnail gagal disimpan: URL berkas asli.
 */
final class Gambar
{
    /** Gambar bawaan di folder public/: WebP 1200×700 (rasio 12:7 foto berita), dibuat php artisan app:gambar-bawaan. */
    public const BAWAAN = 'image/bawaan.webp';

    /**
     * Versi JPEG 1200×630 gambar bawaan untuk pratinjau tautan (og:image) dan data terstruktur, karena sebagian
     * aplikasi pesan belum membaca WebP. Dibuat bersama BAWAAN oleh php artisan app:gambar-bawaan.
     */
    public const BAGIKAN = 'image/bawaan.jpg';

    /**
     * Gambar pratinjau tautan (og:image) halaman yang tidak punya gambar sendiri (beranda, kategori, pencarian):
     * lambang Pemerintah Kota Kendari (LAMBANG) di tengah latar biru tua, JPEG seukuran BAGIKAN. Dibuat oleh
     * php artisan app:gambar-bawaan.
     */
    public const SITUS = 'image/situs.jpg';

    /** Berkas sumber lambang Pemerintah Kota Kendari untuk SITUS. */
    public const LAMBANG = 'image/kota-kendari.png';

    public const BAGIKAN_LEBAR = 1200;

    public const BAGIKAN_TINGGI = 630;

    public static function bawaan(): string
    {
        return asset(self::BAWAAN);
    }

    public static function bagikan(): string
    {
        return asset(self::BAGIKAN);
    }

    public static function situs(): string
    {
        return asset(self::SITUS);
    }

    /** Nilai tidak kosong dan berkasnya benar-benar ada di server (lihat Berkas::path() untuk bentuk nilainya). */
    public static function ada(?string $path): bool
    {
        return Berkas::ada($path);
    }

    /**
     * URL gambar untuk ditampilkan. Berkas di disk public dengan $lebar memakai versi kecil WebP; berkas lokal
     * lain memakai URL-nya; URL situs lain apa adanya; kosong atau berkas hilang: gambar bawaan.
     */
    public static function url(?string $nilai, ?int $lebar = null): string
    {
        $nilai = trim((string) $nilai);

        if (Berkas::jarakJauh($nilai)) {
            return $nilai;
        }

        if (! Berkas::ada($nilai)) {
            return self::bawaan();
        }

        return match (true) {
            preg_match('#^(https?:)?//#i', $nilai) === 1 => $nilai,
            str_starts_with($nilai, '/') => asset(ltrim($nilai, '/')),
            $lebar !== null => self::kecil($nilai, $lebar) ?? self::bawaan(),
            default => asset('storage/'.$nilai),
        };
    }

    /**
     * Ganti gambar lokal yang berkasnya hilang di isi berita dengan gambar bawaan. srcset dan sizes ikut dibuang
     * agar peramban tidak memilih varian yang juga hilang. Gambar dari situs lain tidak disentuh.
     */
    public static function perbaikiIsi(string $html): string
    {
        if (stripos($html, '<img') === false) {
            return $html;
        }

        return preg_replace_callback('/<img\b[^>]*>/i', function (array $cocok) {
            $tag = $cocok[0];

            if (! preg_match('/\ssrc\s*=\s*(["\'])(.*?)\1/is', $tag, $src)) {
                return $tag;
            }

            $nilai = html_entity_decode($src[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (preg_match('#^(data|blob):#i', $nilai) || Berkas::jarakJauh($nilai) || Berkas::ada($nilai)) {
                return $tag;
            }

            $tag = (string) preg_replace('/\s(?:srcset|sizes)\s*=\s*(["\']).*?\1/is', '', $tag);

            return str_replace($src[0], ' src="'.e(self::bawaan()).'"', $tag);
        }, $html) ?? $html;
    }

    public static function kecil(?string $path, int $lebar = 480): ?string
    {
        if (! self::ada($path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $asli = asset('storage/'.$path);
        $target = self::pathKecil($path, $lebar);

        try {
            if ($disk->exists($target) && $disk->lastModified($target) >= $disk->lastModified($path)) {
                return asset('storage/'.$target);
            }

            $webp = KompresGambar::keWebp($disk->get($path), $lebar, PengaturanUnggah::kompres()['kualitas']);

            // Gagal dikompres atau disimpan (disk public tidak melempar galat, put() hanya false): pakai gambar asli
            // agar tetap tampil, bukan tautan thumbnail yang kosong.
            if ($webp === null || ! $disk->put($target, $webp)) {
                return $asli;
            }

            return asset('storage/'.$target);
        } catch (\Throwable $e) {
            report($e);

            return $asli;
        }
    }

    /** Hapus semua versi kecil sebuah gambar (dipanggil saat sampul diganti atau berita dihapus). */
    public static function hapusKecil(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $disk = Storage::disk('public');

        foreach ($disk->directories('thumb') as $folder) {
            $disk->delete(self::pathKecil($path, (int) basename($folder)));
        }
    }

    private static function pathKecil(string $path, int $lebar): string
    {
        return "thumb/{$lebar}/".preg_replace('/\.[^.\/]+$/', '', ltrim($path, '/')).'.webp';
    }
}
