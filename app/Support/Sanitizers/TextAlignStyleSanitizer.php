<?php

namespace App\Support\Sanitizers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Atribut style hanya boleh berisi perataan teks (dari tombol rata kiri/tengah/kanan).
 */
final class TextAlignStyleSanitizer implements AttributeSanitizerInterface
{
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
        return preg_match('/text-align\s*:\s*(left|center|right|justify)/i', $value, $match)
            ? 'text-align: '.strtolower($match[1])
            : null;
    }
}
