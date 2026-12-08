<?php

namespace App\Support\Sanitizers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Atribut data media dari editor (resources/js/admin/editor/media.js): perataan gambar dan video (data-rata) serta
 * jumlah kolom galeri (data-kolom). Nilai di luar daftar dibuang, sehingga CSS portal tidak bisa disetir isi berita.
 */
final class MediaAttributeSanitizer implements AttributeSanitizerInterface
{
    public const RATA = ['kiri', 'tengah', 'kanan'];

    public const KOLOM_MAKS = 6;

    public function getSupportedElements(): ?array
    {
        return ['figure', 'div'];
    }

    public function getSupportedAttributes(): ?array
    {
        return ['data-rata', 'data-kolom'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'data-rata') {
            return in_array($value, self::RATA, true) ? $value : null;
        }

        return ctype_digit($value) && (int) $value >= 1 && (int) $value <= self::KOLOM_MAKS ? (string) (int) $value : null;
    }
}
