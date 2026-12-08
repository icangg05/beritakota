<?php

namespace App\Support\Sanitizers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Atribut style hanya boleh berisi dua hal yang ditulis editor: perataan teks pada paragraf dan judul (tombol rata
 * kiri/tengah/kanan), serta lebar dalam persen pada wadah gambar dan video (figure, div). Deklarasi lain dibuang.
 */
final class InlineStyleSanitizer implements AttributeSanitizerInterface
{
    /** Wadah media dari editor: <figure> gambar dan <div data-youtube-video>. */
    private const WADAH = ['figure', 'div'];

    public const LEBAR_MIN = 10;

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if (in_array($element, self::WADAH, true)) {
            return preg_match('/(?:^|;)\s*width\s*:\s*(\d{1,3})(?:\.\d+)?\s*%/i', $value, $match)
                && (int) $match[1] >= self::LEBAR_MIN && (int) $match[1] <= 100
                    ? 'width: '.(int) $match[1].'%'
                    : null;
        }

        return preg_match('/text-align\s*:\s*(left|center|right|justify)/i', $value, $match)
            ? 'text-align: '.strtolower($match[1])
            : null;
    }
}
