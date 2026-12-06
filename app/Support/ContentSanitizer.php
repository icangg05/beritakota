<?php

namespace App\Support;

use App\Support\Sanitizers\TextAlignStyleSanitizer;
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

        return trim($this->sanitizer()->sanitize($html));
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
                ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen', 'frameborder', 'allow', 'title'])
                ->allowAttribute('style', ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'])
                ->withAttributeSanitizer(new YoutubeIframeSanitizer)
                ->withAttributeSanitizer(new TextAlignStyleSanitizer)
                // Bawaan Symfony hanya 20.000 byte, terlalu kecil untuk artikel panjang.
                ->withMaxInputLength(2_000_000)
        );
    }
}
