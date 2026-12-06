<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Versi kecil (WebP) gambar di disk public untuk tampilan ringan (diadaptasi dari kdi-kendarikota/app/Support/Gambar.php).
 *
 * kecil() membuat thumbnail sekali saat pertama diminta lalu menyimpannya di storage/app/public/thumb/{lebar}/…,
 * dan membuatnya ulang bila berkas aslinya lebih baru. Bila berkas asli tidak ada: null (pemanggil memakai gambar
 * bawaan). Bila GD tanpa WebP, berkas tidak terbaca, atau thumbnail gagal disimpan: URL berkas asli.
 */
final class Gambar
{
    /** @var array<string, bool> hasil cek keberadaan berkas per permintaan */
    private static array $ada = [];

    /** Nilai tidak kosong dan berkasnya benar-benar ada di disk public. */
    public static function ada(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        return self::$ada[$path] ??= (bool) rescue(fn () => Storage::disk('public')->exists($path), false, false);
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
