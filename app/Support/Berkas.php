<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Cek keberadaan fisik berkas (gambar maupun dokumen) di server ini. Dipakai App\Support\Gambar untuk memilih
 * gambar bawaan bila berkasnya hilang; tersedia juga lewat helper berkas_ada().
 *
 * Nilai yang dikenali:
 * - path di disk public, seperti yang disimpan di database: "images/sampul.webp"
 * - path URL berawalan "/": "/storage/images/sampul.webp" (disk public) atau "/image/logo.png" (folder public/)
 * - URL penuh situs ini (host APP_URL atau host permintaan): "https://portal.go.id/storage/images/sampul.webp"
 *
 * URL ke situs lain (mis. gambar berita hasil impor yang belum berhasil disalin dari situs lama) bukan berkas di server ini:
 * jarakJauh() true, path() null, ada() false. Keberadaannya tidak bisa dicek tanpa permintaan HTTP.
 */
final class Berkas
{
    /** Berkas lokal benar-benar ada di disk. */
    public static function ada(?string $nilai): bool
    {
        $path = self::path($nilai);

        return $path !== null && is_file($path);
    }

    /** URL ke situs lain (http://, https://, atau //host/...). */
    public static function jarakJauh(?string $nilai): bool
    {
        return is_string($nilai) && self::url($nilai) && self::pathSitusIni(trim($nilai)) === null;
    }

    /** Path di disk server untuk nilai lokal; null bila kosong, URL situs lain, atau mencoba keluar folder. */
    public static function path(?string $nilai): ?string
    {
        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        $nilai = trim($nilai);

        if (self::url($nilai)) {
            $nilai = self::pathSitusIni($nilai);

            if ($nilai === null) {
                return null;
            }
        }

        $nilai = rawurldecode((string) preg_replace('/[?#].*$/', '', $nilai));
        $relatif = ltrim($nilai, '/');

        if ($relatif === '' || str_contains($relatif, "\0") || in_array('..', explode('/', str_replace('\\', '/', $relatif)), true)) {
            return null;
        }

        return match (true) {
            str_starts_with($relatif, 'storage/') => Storage::disk('public')->path(substr($relatif, strlen('storage/'))),
            str_starts_with($nilai, '/') => public_path($relatif),
            default => Storage::disk('public')->path($relatif),
        };
    }

    private static function url(string $nilai): bool
    {
        return preg_match('#^(https?:)?//#i', $nilai) === 1;
    }

    /** Path URL (berawalan "/") bila URL menunjuk situs ini, null bila situs lain. */
    private static function pathSitusIni(string $url): ?string
    {
        $bagian = parse_url(str_starts_with($url, '//') ? 'http:'.$url : $url);
        $host = strtolower((string) ($bagian['host'] ?? ''));
        $appUrl = (string) config('app.url');
        $milikSendiri = array_map('strtolower', array_filter([parse_url($appUrl, PHP_URL_HOST), request()->getHost()]));

        if ($host === '' || ! in_array($host, $milikSendiri, true)) {
            return null;
        }

        $path = (string) ($bagian['path'] ?? '/');

        // APP_URL di subfolder (https://contoh.go.id/portal): buang awalannya.
        $dasar = rtrim((string) parse_url($appUrl, PHP_URL_PATH), '/');

        return $dasar !== '' && str_starts_with($path, $dasar.'/') ? substr($path, strlen($dasar)) : $path;
    }
}
