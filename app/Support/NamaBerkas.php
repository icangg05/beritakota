<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Nama berkas unggahan, sama seperti kdi-kendarikota: nama asli yang dirapikan + "_" + unix timestamp penuh,
 * mis. "Wali Kota Resmikan Taman_1764400000.webp" (gambar dikompres ke WebP), dan foldernya per tahun dan bulan.
 */
final class NamaBerkas
{
    /**
     * Folder unggahan bulan ini di bawah $dasar: "images" menjadi "images/2026/03". Unggahan dari panel (sampul,
     * gambar isi, lampiran) dikelompokkan menurut waktu unggahnya di zona waktu aplikasi, supaya satu folder tidak
     * menampung ribuan berkas. Berkas hasil impor sudah dikelompokkan dengan cara yang sama menurut tahun dan bulan
     * berkas aslinya di situs lama (App\Support\MediaWordpress). Berkas lama di luar folder bulanan tetap terbaca.
     */
    public static function folder(string $dasar): string
    {
        return trim($dasar, '/').'/'.now()->format('Y/m');
    }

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
