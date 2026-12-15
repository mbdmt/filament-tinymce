<?php

namespace Mbdmt\FilamentTinymce\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans HTML for display in TinymceEntry so embedded players can run while the
 * content itself cannot run scripts:
 *
 * - keeps safe elements, `class` and `style`, images from any host, <video>, <audio>
 * - removes <script>, event handlers (onclick...), javascript: URLs, forms, objects
 * - keeps <iframe> only from the allowed https hosts, with its own sandbox
 *
 * The stored content is not changed; this only affects what is displayed.
 */
class EmbedSanitizer
{
    public const IFRAME_SANDBOX = 'allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox';

    /** @param  array<int, string>  $iframeHosts */
    public static function sanitize(string $html, array $iframeHosts): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowAttribute('class', '*')
            ->allowAttribute('style', '*')
            ->allowAttribute('width', ['img', 'video', 'iframe', 'table', 'td', 'th'])
            ->allowAttribute('height', ['img', 'video', 'iframe'])
            ->allowElement('video', ['src', 'controls', 'poster', 'preload', 'muted', 'loop', 'playsinline'])
            ->allowElement('audio', ['src', 'controls', 'preload', 'muted', 'loop'])
            ->allowElement('source', ['src', 'type'])
            ->allowElement('iframe', ['src', 'title', 'allow', 'allowfullscreen', 'frameborder', 'referrerpolicy', 'loading'])
            ->forceAttribute('iframe', 'sandbox', self::IFRAME_SANDBOX)
            ->withAttributeSanitizer(new IframeHostSanitizer($iframeHosts))
            ->withMaxInputLength(500_000);

        $clean = (new HtmlSanitizer($config))->sanitize($html);

        // Iframes whose src was removed (host not allowed) would only leave an empty box.
        return (string) preg_replace('#<iframe\b(?![^>]*\ssrc=)[^>]*>\s*</iframe>#i', '', $clean);
    }
}
