<?php

namespace Mbdmt\FilamentTinymce\Infolists\Components;

use Closure;
use Filament\Infolists\Components\Entry;
use Mbdmt\FilamentTinymce\Support\EmbedSanitizer;
use Mbdmt\FilamentTinymce\Support\TinymceConfig;

/**
 * Displays TinyMCE HTML in an isolated iframe that loads the same content CSS as
 * the editor, so it looks like the editor without leaking styles into the panel.
 *
 *   TinymceEntry::make('content')->profile('default')
 *
 * Three modes:
 *   default            Embeds: the HTML is cleaned for display (no scripts, no event handlers,
 *                      iframes only from `entry.embed_hosts` such as YouTube / Vimeo), then the
 *                      players may run. <video> / <audio> always work.
 *   ->allowEmbeds(false)  Raw HTML, nothing can run (embedded players do not play).
 *   ->allowScripts()   Raw HTML and scripts run. Only when every editor is trusted.
 *
 * The stored content is never changed.
 */
class TinymceEntry extends Entry
{
    protected string $view = 'filament-tinymce::infolists.tinymce-entry';

    protected string | Closure $profile = 'default';

    protected array | string | Closure | null $contentCss = null;

    protected string | Closure | null $contentStyle = null;

    protected bool | Closure $shouldAllowScripts = false;

    protected bool | Closure | null $shouldAllowEmbeds = null;

    protected array | Closure | null $embedHosts = null;

    public function profile(string | Closure $profile): static
    {
        $this->profile = $profile;

        return $this;
    }

    public function simple(): static
    {
        return $this->profile('simple');
    }

    public function minimal(): static
    {
        return $this->profile('minimal');
    }

    public function full(): static
    {
        return $this->profile('full');
    }

    public function contentCss(array | string | Closure | null $css): static
    {
        $this->contentCss = $css;

        return $this;
    }

    public function contentStyle(string | Closure | null $css): static
    {
        $this->contentStyle = $css;

        return $this;
    }

    /**
     * Show the raw HTML and let every script in it run. Only enable this when every
     * editor of the content is trusted: scripts run with access to the admin panel's origin.
     * Not needed for YouTube / Vimeo, see allowEmbeds().
     */
    public function allowScripts(bool | Closure $condition = true): static
    {
        $this->shouldAllowScripts = $condition;

        return $this;
    }

    public function shouldAllowScripts(): bool
    {
        return (bool) $this->evaluate($this->shouldAllowScripts);
    }

    /**
     * Let embedded players (iframes from `entry.embed_hosts`) work. The HTML is cleaned
     * for display first, so the content itself cannot run scripts. On by default.
     */
    public function allowEmbeds(bool | Closure $condition = true): static
    {
        $this->shouldAllowEmbeds = $condition;

        return $this;
    }

    public function shouldAllowEmbeds(): bool
    {
        return (bool) ($this->evaluate($this->shouldAllowEmbeds) ?? TinymceConfig::config('entry.embeds', true));
    }

    /** @param  array<int, string>  $hosts  e.g. ['youtube.com', 'player.vimeo.com'] (subdomains included) */
    public function embedHosts(array | Closure | null $hosts): static
    {
        $this->embedHosts = $hosts;

        return $this;
    }

    /** @return array<int, string> */
    public function getEmbedHosts(): array
    {
        return array_values($this->evaluate($this->embedHosts) ?? TinymceConfig::config('entry.embed_hosts', []));
    }

    /** Can scripts run inside the display iframe (raw scripts, or the cleaned embeds mode)? */
    public function canRunScripts(): bool
    {
        return $this->shouldAllowScripts() || $this->shouldAllowEmbeds();
    }

    /** HTML placed in the display iframe. */
    public function getDisplayHtml(string $html): string
    {
        if ($html === '' || $this->shouldAllowScripts() || ! $this->shouldAllowEmbeds()) {
            return $html;
        }

        return EmbedSanitizer::sanitize($html, $this->getEmbedHosts());
    }

    /** @return array<int, string> */
    public function getContentCss(): array
    {
        $profile = TinymceConfig::profile((string) $this->evaluate($this->profile));
        $profile['content_css'] = $this->evaluate($this->contentCss) ?? ($profile['content_css'] ?? null);

        // Same as the editor: package base CSS + your content_css, or TinyMCE's default content CSS.
        return TinymceConfig::contentCssWithBase($profile, [$this->defaultContentCssUrl()]);
    }

    public function getContentStyle(): ?string
    {
        $profile = TinymceConfig::profile((string) $this->evaluate($this->profile));

        return $this->evaluate($this->contentStyle) ?? ($profile['content_style'] ?? null);
    }

    public function getSandbox(): string
    {
        return implode(' ', array_filter([
            'allow-same-origin', // lets the panel measure the content height
            'allow-popups',
            'allow-popups-to-escape-sandbox',
            $this->canRunScripts() ? 'allow-scripts' : null,
            $this->canRunScripts() ? 'allow-presentation' : null,
        ]));
    }

    protected function defaultContentCssUrl(): string
    {
        $script = TinymceConfig::scriptUrl();
        $base = str_contains($script, '/') ? substr($script, 0, strrpos($script, '/')) : '';

        return TinymceConfig::absoluteUrl($base . '/skins/content/default/content.min.css');
    }
}
