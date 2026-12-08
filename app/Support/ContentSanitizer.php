<?php

namespace App\Support;

use App\Support\Sanitizers\InlineStyleSanitizer;
use App\Support\Sanitizers\MediaAttributeSanitizer;
use App\Support\Sanitizers\YoutubeIframeSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Membersihkan HTML isi berita dari editor sebelum disimpan, supaya akun
 * penulis tidak bisa menyisipkan script ke halaman publik (XSS).
 */
class ContentSanitizer
{
    private ?HtmlSanitizer $sanitizer = null;

    public function sanitize(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        return self::pangkasTepi($this->sanitizer()->sanitize($html));
    }

    /**
     * Buang baris kosong di awal dan akhir isi: paragraf, judul, atau div tanpa isi (termasuk yang hanya berisi
     * spasi, &nbsp;, atau <br>) dan <br> lepas. Berita jadi tidak dibuka atau ditutup ruang kosong, baik dari Enter
     * berlebih, tempelan dari Word, maupun paragraf kosong yang selalu ditambahkan editor sesudah gambar, video,
     * atau tabel di ujung isi. Baris kosong di tengah isi dibiarkan.
     */
    public static function pangkasTepi(string $html): string
    {
        $kosong = '(?:<(p|h[1-6]|div)\b[^>]*>(?:\s|&nbsp;|\x{00A0}|<br\s*/?>)*</\1>|<br\s*/?>|&nbsp;|\x{00A0})';

        // Paling banyak 50 baris sekali jalan lalu diulang: deretan ribuan baris kosong melampaui batas tumpukan PCRE.
        do {
            $sebelum = $html;
            $html = trim($html);
            $html = preg_replace('~^(?:'.$kosong.'\s*){1,50}~iu', '', $html) ?? $html;
            $html = preg_replace('~(?:'.$kosong.'\s*){1,50}$~iu', '', $html) ?? $html;
        } while ($html !== $sebelum);

        return $html;
    }

    private function sanitizer(): HtmlSanitizer
    {
        return $this->sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowRelativeLinks()
                ->allowMediaSchemes(['http', 'https'])
                ->allowRelativeMedias()
                ->allowAttribute('target', 'a')
                ->allowAttribute('rel', 'a')
                ->allowAttribute('data-youtube-video', 'div')
                ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen', 'frameborder', 'allow', 'title', 'loading'])
                // Media dari editor: perataan dan lebar gambar/video, galeri kisi dan jumlah kolomnya.
                ->allowAttribute('data-rata', ['figure', 'div'])
                ->allowAttribute('data-galeri', 'figure')
                ->allowAttribute('data-kolom', 'figure')
                ->allowAttribute('style', ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'figure', 'div'])
                ->withAttributeSanitizer(new YoutubeIframeSanitizer)
                ->withAttributeSanitizer(new InlineStyleSanitizer)
                ->withAttributeSanitizer(new MediaAttributeSanitizer)
                // Bawaan Symfony hanya 20.000 byte, terlalu kecil untuk artikel panjang.
                ->withMaxInputLength(2_000_000)
        );
    }
}
