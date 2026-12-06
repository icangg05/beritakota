<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Nama berkas unggahan, sama seperti kdi-kendarikota: nama asli yang dirapikan + "_" + unix timestamp penuh,
 * mis. "Wali Kota Resmikan Taman_1764400000.webp" (gambar dikompres ke WebP).
 */
final class NamaBerkas
{
    /**
     * Bila $disk diberikan dan nama itu sudah ada di $folder (berkas bernama sama diunggah pada detik yang sama),
     * timestamp dinaikkan satu detik sampai namanya bebas, supaya berkas lama tidak tertimpa.
     */
    public static function dariAsli(string $namaAsli, ?string $ekstensi, ?Filesystem $disk = null, ?string $folder = null): string
    {
        // Hanya huruf, angka, spasi, titik, strip, garis bawah; tanpa titik/spasi di ujung (bukan berkas tersembunyi).
        $dasar = Str::of(pathinfo($namaAsli, PATHINFO_FILENAME))
            ->replaceMatches('/[^\pL\pN._ -]+/u', '')
            ->squish()
            ->limit(120, '')
            ->trim(' .')
            ->toString() ?: 'berkas';
        $akhiran = $ekstensi ? '.'.strtolower($ekstensi) : '';
        $waktu = now()->timestamp;

        while ($disk?->exists(trim($folder.'/'.$dasar.'_'.$waktu.$akhiran, '/'))) {
            $waktu++;
        }

        return $dasar.'_'.$waktu.$akhiran;
    }
}
