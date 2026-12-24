<?php

use App\Support\Berkas;
use App\Support\Gambar;

if (! function_exists('berkas_ada')) {
    /**
     * Berkas (gambar maupun dokumen) benar-benar ada di server ini. Menerima path disk public ("images/a.webp"),
     * path URL ("/storage/images/a.webp", "/image/logo.png"), atau URL penuh situs ini. URL situs lain: false.
     */
    function berkas_ada(?string $path): bool
    {
        return Berkas::ada($path);
    }
}

if (! function_exists('gambar_url')) {
    /**
     * URL gambar siap tampil: gambar bawaan WebP bila kosong atau berkasnya tidak ada; dengan $lebar, berkas di disk
     * public memakai versi kecil WebP. URL situs lain dipakai apa adanya.
     */
    function gambar_url(?string $path, ?int $lebar = null): string
    {
        return Gambar::url($path, $lebar);
    }
}

if (! function_exists('gambar_bawaan')) {
    /** URL gambar bawaan (public/image/bawaan.webp). */
    function gambar_bawaan(): string
    {
        return Gambar::bawaan();
    }
}

if (! function_exists('teks_bagikan')) {
    /**
     * Teks bagikan semua tombol share (X, WhatsApp, Telegram, tombol Bagikan di menu bawah HP): "Judul | Baca
     * selengkapnya: alamat". $tebal membungkus judul dengan bintang supaya tebal di WhatsApp. Formatnya sama dengan
     * tema WordPress situs lama (kb_teks_bagikan), supaya tautan yang dibagikan dari kedua situs terlihat sama.
     */
    function teks_bagikan(string $judul, string $alamat, bool $tebal = false): string
    {
        $judul = trim($judul);

        return ($tebal ? '*'.$judul.'*' : $judul).' | Baca selengkapnya: '.$alamat;
    }
}

if (! function_exists('format_views')) {
    function format_views($number)
    {
        return $number >= 1000 ? round($number / 1000, 1).'k' : $number;
    }
}

if (! function_exists('insert_after_paragraph')) {
    /**
     * Sisipkan HTML setelah paragraf ke-$n di tingkat teratas isi berita.
     * Mengembalikan null bila paragrafnya kurang, posisinya ada di dalam blok lain
     * (kutipan, daftar, tabel, gambar), atau tidak ada isi lagi sesudahnya.
     */
    function insert_after_paragraph(string $html, string $insert, int $n = 2): ?string
    {
        $offset = 0;

        for ($i = 0; $i < $n; $i++) {
            $pos = stripos($html, '</p>', $offset);

            if ($pos === false) {
                return null;
            }

            $offset = $pos + 4;
        }

        $before = substr($html, 0, $offset);
        $lower = strtolower($before);

        foreach (['blockquote', 'ul', 'ol', 'table', 'figure', 'div'] as $tag) {
            if (preg_match_all('/<'.$tag.'[\s>]/', $lower) !== substr_count($lower, '</'.$tag.'>')) {
                return null;
            }
        }

        $after = substr($html, $offset);

        if (trim(strip_tags($after)) === '') {
            return null;
        }

        return $before.$insert.$after;
    }
}
