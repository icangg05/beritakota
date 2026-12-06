<?php

namespace App\Support\Sanitizers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Iframe hanya boleh memuat video embed YouTube.
 */
final class YoutubeIframeSanitizer implements AttributeSanitizerInterface
{
    public function getSupportedElements(): ?array
    {
        return ['iframe'];
    }

    public function getSupportedAttributes(): ?array
    {
        return ['src'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return preg_match('#^https://(www\.)?youtube(-nocookie)?\.com/embed/[A-Za-z0-9_-]+([?][A-Za-z0-9_=&;.-]*)?$#', $value)
            ? $value
            : null;
    }
}
