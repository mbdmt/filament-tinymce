<?php

namespace Mbdmt\FilamentTinymce\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps <iframe src> only for https URLs on the allowed hosts (e.g. YouTube, Vimeo).
 * Images and other media are not affected.
 */
class IframeHostSanitizer implements AttributeSanitizerInterface
{
    /** @param  array<int, string>  $hosts  'youtube.com' also allows its subdomains (www.youtube.com) */
    public function __construct(
        private array $hosts,
    ) {}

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
        $parts = parse_url(trim($value));

        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || blank($parts['host'] ?? null)) {
            return null;
        }

        $host = strtolower($parts['host']);

        foreach ($this->hosts as $allowed) {
            $allowed = strtolower(trim($allowed));

            if ($allowed !== '' && ($host === $allowed || str_ends_with($host, '.' . $allowed))) {
                return $value;
            }
        }

        return null;
    }
}
