<?php

namespace Mbdmt\FilamentTinymce\Support;

use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use Mbdmt\FilamentTinymce\FilamentTinymceServiceProvider;

/**
 * Builds TinyMCE options from the package config, shared by the editor field and the entry.
 */
class TinymceConfig
{
    /** Plugins shipped with this package: TinyMCE plugin name => asset id. */
    public const BUNDLED_PLUGINS = [
        'newline' => 'tinymce-plugin-newline',
        'mediaratio' => 'tinymce-plugin-mediaratio',
        'custom_iframe' => 'tinymce-plugin-custom-iframe',
        'customtemplate' => 'tinymce-plugin-customtemplate',
    ];

    /** Asset id of the package's base content CSS (resources/css/content.css). */
    public const BASE_CONTENT_CSS = 'tinymce-content';

    public static function config(string $key, mixed $default = null): mixed
    {
        return config("filament-tinymce.{$key}", $default);
    }

    /**
     * Profile settings merged over the defaults.
     *
     * @return array<string, mixed>
     */
    public static function profile(string $name): array
    {
        $profiles = static::config('profiles', []);

        if (! array_key_exists($name, $profiles)) {
            throw new InvalidArgumentException(sprintf(
                'TinyMCE profile [%s] is not defined. Available: %s.',
                $name,
                implode(', ', array_keys($profiles)) ?: '(none)',
            ));
        }

        return array_merge(static::config('defaults', []), $profiles[$name] ?? []);
    }

    public static function scriptUrl(): string
    {
        return (string) static::config('tinymce.url');
    }

    /** @return array<int, string> Absolute stylesheet URLs, or [] for TinyMCE's default. */
    public static function contentCss(array $profile): array
    {
        $css = $profile['content_css'] ?? null;

        return collect(Arr::wrap($css))
            ->filter(fn ($url) => is_string($url) && filled($url))
            ->map(fn (string $url) => static::absoluteUrl($url))
            ->values()
            ->all();
    }

    /**
     * Full stylesheet list for the content: the package's base CSS first (so yours wins),
     * then your content_css, or $default when you have none.
     *
     * @param  array<int, string>  $default  e.g. ['default'] for the editor, or TinyMCE's default CSS URL for the entry
     * @return array<int, string>
     */
    public static function contentCssWithBase(array $profile, array $default): array
    {
        $css = static::contentCss($profile) ?: $default;

        if ($profile['base_content_css'] ?? true) {
            array_unshift($css, FilamentAsset::getStyleHref(self::BASE_CONTENT_CSS, FilamentTinymceServiceProvider::PACKAGE));
        }

        return array_values(array_unique($css));
    }

    /** @return array<string, string> TinyMCE `external_plugins` for the bundled plugins. */
    public static function externalPlugins(): array
    {
        return collect(self::BUNDLED_PLUGINS)
            ->map(fn (string $assetId) => FilamentAsset::getScriptSrc($assetId, FilamentTinymceServiceProvider::PACKAGE))
            ->all();
    }

    /**
     * Resolve the TinyMCE language for a locale.
     *
     * @return array{code: string, url: ?string}|null null = English (built in).
     */
    public static function language(?string $locale = null): ?array
    {
        $locale ??= static::config('language') ?: app()->getLocale();

        if (blank($locale) || in_array($locale, ['en', 'en_US', 'en-US'], true)) {
            return null;
        }

        $languages = static::config('languages', []);
        $language = $languages[$locale] ?? $languages[str_replace('-', '_', $locale)] ?? null;

        if (is_string($language)) {
            // Shorthand: 'fr' => 'https://.../fr.js'
            return ['code' => $locale, 'url' => static::absoluteUrl($language)];
        }

        if (is_array($language) && filled($language['code'] ?? null)) {
            return [
                'code' => $language['code'],
                'url' => filled($language['url'] ?? null) ? static::absoluteUrl($language['url']) : null,
            ];
        }

        return null;
    }

    /**
     * Templates for the customtemplate plugin, with Blade views rendered to HTML.
     *
     * @return array<int, array{title: string, description: string, content?: string, url?: string}>
     */
    public static function templates(): array
    {
        return collect(static::config('templates', []))
            ->filter(fn ($template) => is_array($template) && filled($template['title'] ?? null))
            ->map(function (array $template): array {
                $item = [
                    'title' => (string) $template['title'],
                    'description' => (string) ($template['description'] ?? ''),
                ];

                if (filled($template['view'] ?? null)) {
                    $item['content'] = View::make($template['view'])->render();
                } elseif (array_key_exists('content', $template)) {
                    $item['content'] = (string) $template['content'];
                } elseif (filled($template['url'] ?? null)) {
                    $item['url'] = static::absoluteUrl($template['url']);
                }

                return $item;
            })
            ->values()
            ->all();
    }

    public static function absoluteUrl(string $url): string
    {
        return str_starts_with($url, '/') && ! str_starts_with($url, '//') ? url($url) : $url;
    }
}
