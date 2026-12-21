<?php

namespace App\Support;

/**
 * Video YouTube yang membuka isi berita, untuk ditampilkan di tempat sampul (resources/views/frontend/post.blade.php)
 * supaya halaman tidak menampilkan sampul lalu video berturut-turut. Berita berformat video dari situs lama selalu
 * diawali videonya (App\Support\ImporWordpress::sisipkanVideo), begitu juga berita yang videonya ditaruh paling atas
 * di editor.
 *
 * Hanya video selebar kolom (rata tengah tanpa lebar sendiri). Video yang dikecilkan atau diapungkan di sisi teks
 * dibiarkan di isi, karena letaknya memang diatur penulis.
 */
final class VideoUtama
{
    /**
     * @return array{id: string, putar: string, isi: string}|null id video, alamat embed yang langsung diputar, dan isi
     *                                                            tanpa video itu; null bila isi tidak diawali video
     */
    public static function dariIsi(string $html): ?array
    {
        if (! preg_match('#^\s*<div\s+data-youtube-video(?:="")?(?:\s+data-rata="tengah")?\s*>\s*<iframe\b([^>]*)>\s*</iframe>\s*</div>#i', $html, $cocok)
            || ! preg_match('/\ssrc\s*=\s*"([^"]*)"/i', $cocok[1], $src)) {
            return null;
        }

        $alamat = html_entity_decode($src[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Sama dengan yang lolos App\Support\Sanitizers\YoutubeIframeSanitizer.
        if (! preg_match('#^https://(?:www\.)?youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})(?:\?[A-Za-z0-9_=&;.-]*)?$#', $alamat, $id)) {
            return null;
        }

        return [
            'id' => $id[1],
            'putar' => $alamat.(str_contains($alamat, '?') ? '&' : '?').'autoplay=1',
            'isi' => ltrim(substr($html, strlen($cocok[0]))),
        ];
    }

    /**
     * Gambar muka video di YouTube. hqdefault (480 × 360, video 16 : 9 diberi pita hitam atas-bawah) selalu ada;
     * sddefault (640 × 480, berpita juga) dan maxresdefault (1280 × 720) tidak selalu, dan yang tidak ada dijawab
     * YouTube dengan gambar abu-abu 120 × 90.
     */
    public static function gambar(string $id, string $ukuran = 'hqdefault'): string
    {
        return 'https://i.ytimg.com/vi/'.$id.'/'.$ukuran.'.jpg';
    }

    public static function tautan(string $id): string
    {
        return 'https://www.youtube.com/watch?v='.$id;
    }
}
