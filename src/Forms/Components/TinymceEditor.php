<?php

namespace Mbdmt\FilamentTinymce\Forms\Components;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Concerns\CanBeReadOnly;
use Filament\Forms\Components\Concerns\HasFileAttachments;
use Filament\Forms\Components\Field;
use Illuminate\Support\Str;
use Mbdmt\FilamentTinymce\Integrations\SanchayaMediaLibrary;
use Mbdmt\FilamentTinymce\Support\TinymceConfig;

/**
 * TinyMCE 8 rich text editor field.
 *
 *   TinymceEditor::make('content')
 *       ->profile('default')                  // or ->simple(), ->minimal(), ->full()
 *       ->fileAttachmentsDisk('s3')           // image uploads (Filament file attachments)
 *       ->fileAttachmentsDirectory('posts')
 *       ->mediaDirectory('posts')             // Sanchaya media library folder (optional)
 *       ->minHeight(500)
 *       ->columnSpanFull();
 */
class TinymceEditor extends Field
{
    use CanBeReadOnly;
    use HasFileAttachments {
        HasFileAttachments::getFileAttachmentUrl as protected getBaseFileAttachmentUrl;
    }

    protected string $view = 'filament-tinymce::forms.tinymce-editor';

    protected string | Closure $profile = 'default';

    protected array | string | Closure | null $plugins = null;

    protected array | string | Closure | null $toolbar = null;

    protected bool | string | Closure | null $menubar = null;

    protected int | Closure | null $minHeight = null;

    protected int | Closure | null $maxHeight = null;

    protected string | Closure | null $toolbarMode = null;

    protected bool | Closure | null $isToolbarSticky = null;

    protected int | Closure | null $toolbarStickyOffset = null;

    protected string | Closure | null $language = null;

    protected array | string | Closure | null $contentCss = null;

    protected string | Closure | null $contentStyle = null;

    protected array | Closure $options = [];

    protected bool | Closure $hasMediaLibrary = true;

    protected string | Closure | null $mediaDirectory = null;

    protected string | Closure | null $mediaDisk = null;

    protected bool | Closure $shouldSanitizeHtml = false;

    protected ?Closure $sanitizeHtmlUsing = null;

    protected function setUp(): void
    {
        parent::setUp();

        $uploads = TinymceConfig::config('uploads', []);

        $this->fileAttachmentsDisk($uploads['disk'] ?? null);
        $this->fileAttachmentsDirectory($uploads['directory'] ?? null);
        $this->fileAttachmentsVisibility($uploads['visibility'] ?? null);
        $this->fileAttachmentsMaxSize($uploads['max_size'] ?? 4096);
        $this->fileAttachmentsAcceptedFileTypes($uploads['accepted_file_types'] ?? ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

        $this->registerActions([
            fn (TinymceEditor $component): ?Action => $component->hasMediaLibrary()
                ? SanchayaMediaLibrary::makeAction($component)
                : null,
        ]);
    }

    /* ---------------------------------------------------------------------
     | Profile and toolbar
     * ------------------------------------------------------------------- */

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

    public function getProfile(): string
    {
        return (string) $this->evaluate($this->profile);
    }

    /** Override the profile's plugins. */
    public function plugins(array | string | Closure | null $plugins): static
    {
        $this->plugins = $plugins;

        return $this;
    }

    /** Override the profile's toolbar. */
    public function toolbar(array | string | Closure | null $toolbar): static
    {
        $this->toolbar = $toolbar;

        return $this;
    }

    /** true / false, or a list of menus such as 'file edit insert format table'. */
    public function menubar(bool | string | Closure | null $menubar = true): static
    {
        $this->menubar = $menubar;

        return $this;
    }

    public function showMenuBar(bool | Closure $condition = true): static
    {
        return $this->menubar($condition);
    }

    public function minHeight(int | Closure | null $height): static
    {
        $this->minHeight = $height;

        return $this;
    }

    public function maxHeight(int | Closure | null $height): static
    {
        $this->maxHeight = $height;

        return $this;
    }

    /** sliding, floating or wrap */
    public function toolbarMode(string | Closure | null $mode): static
    {
        $this->toolbarMode = $mode;

        return $this;
    }

    public function toolbarSticky(bool | Closure $condition = true, int | Closure | null $offset = null): static
    {
        $this->isToolbarSticky = $condition;
        $this->toolbarStickyOffset = $offset;

        return $this;
    }

    /** Laravel locale such as 'zh_TW' (see `languages` in the config). Defaults to the app locale. */
    public function language(string | Closure | null $language): static
    {
        $this->language = $language;

        return $this;
    }

    /** Stylesheets for the editor content, e.g. your site's CSS. */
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

    /** Raw TinyMCE options, merged last. */
    public function options(array | Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    /* ---------------------------------------------------------------------
     | Media library (dp0/filament-sanchaya)
     * ------------------------------------------------------------------- */

    public function mediaLibrary(bool | Closure $condition = true): static
    {
        $this->hasMediaLibrary = $condition;

        return $this;
    }

    public function hasMediaLibrary(): bool
    {
        return $this->evaluate($this->hasMediaLibrary) && SanchayaMediaLibrary::isAvailable();
    }

    /** Only show and upload into this Sanchaya directory. */
    public function mediaDirectory(string | Closure | null $directory): static
    {
        $this->mediaDirectory = $directory;

        return $this;
    }

    public function getMediaDirectory(): ?string
    {
        return $this->evaluate($this->mediaDirectory);
    }

    /** Sanchaya disk to pick from (the picker only accepts files from one disk). */
    public function mediaDisk(string | Closure | null $disk): static
    {
        $this->mediaDisk = $disk;

        return $this;
    }

    public function getMediaDisk(): ?string
    {
        return $this->evaluate($this->mediaDisk);
    }

    /* ---------------------------------------------------------------------
     | HTML sanitizing
     * ------------------------------------------------------------------- */

    /**
     * Sanitize the HTML on the server when the form is saved (Filament's sanitizer:
     * keeps safe elements, `class` and `style`; removes scripts, event handlers and iframes).
     */
    public function sanitizeHtml(bool | Closure $condition = true): static
    {
        $this->shouldSanitizeHtml = $condition;

        return $this;
    }

    /** Sanitize with your own callback: fn (string $html): string */
    public function sanitizeHtmlUsing(?Closure $callback): static
    {
        $this->sanitizeHtmlUsing = $callback;
        $this->shouldSanitizeHtml = $callback !== null;

        return $this;
    }

    public function getStateToDehydrate(mixed $state): array
    {
        $dehydrated = parent::getStateToDehydrate($state);

        if (! $this->evaluate($this->shouldSanitizeHtml)) {
            return $dehydrated;
        }

        $html = $dehydrated[$this->getStatePath()] ?? null;

        if (is_string($html) && $html !== '') {
            $dehydrated[$this->getStatePath()] = $this->sanitizeHtmlUsing
                ? (string) $this->evaluate($this->sanitizeHtmlUsing, ['html' => $html, 'state' => $html])
                : Str::sanitizeHtml($html);
        }

        return $dehydrated;
    }

    /* ---------------------------------------------------------------------
     | Uploads
     * ------------------------------------------------------------------- */

    public function hasFileAttachmentsByDefault(): bool
    {
        return (bool) TinymceConfig::config('uploads.enabled', true);
    }

    /** Returns null instead of failing when nothing was saved (e.g. uploads disabled). */
    public function getFileAttachmentUrl(mixed $file): ?string
    {
        if (blank($file) || ! is_string($file)) {
            return null;
        }

        return $this->getBaseFileAttachmentUrl($file);
    }

    /* ---------------------------------------------------------------------
     | Output for the view
     * ------------------------------------------------------------------- */

    /** @return array<string, mixed> */
    public function getTinymceOptions(): array
    {
        $profile = TinymceConfig::profile($this->getProfile());

        $plugins = $this->evaluate($this->plugins) ?? ($profile['plugins'] ?? '');
        $toolbar = $this->evaluate($this->toolbar) ?? ($profile['toolbar'] ?? false);
        $maxHeight = $this->evaluate($this->maxHeight) ?? ($profile['max_height'] ?? null);

        $profile['content_css'] = $this->evaluate($this->contentCss) ?? ($profile['content_css'] ?? null);
        // Package base CSS + your content_css, or TinyMCE's 'default' content CSS when you have none.
        $contentCss = TinymceConfig::contentCssWithBase($profile, ['default']);
        $contentStyle = $this->evaluate($this->contentStyle) ?? ($profile['content_style'] ?? null);

        $options = [
            'license_key' => TinymceConfig::config('tinymce.license_key', 'gpl'),
            'promotion' => false,
            'plugins' => is_array($plugins) ? implode(' ', $plugins) : $plugins,
            'toolbar' => $toolbar,
            'menubar' => $this->evaluate($this->menubar) ?? ($profile['menubar'] ?? false),
            'min_height' => $this->evaluate($this->minHeight) ?? ($profile['min_height'] ?? 400),
            'toolbar_mode' => $this->evaluate($this->toolbarMode) ?? ($profile['toolbar_mode'] ?? 'sliding'),
            'toolbar_sticky' => $this->evaluate($this->isToolbarSticky) ?? ($profile['toolbar_sticky'] ?? true),
            'toolbar_sticky_offset' => $this->evaluate($this->toolbarStickyOffset) ?? ($profile['toolbar_sticky_offset'] ?? 64),
            'sandbox_iframes' => (bool) ($profile['sandbox_iframes'] ?? true),
            'external_plugins' => TinymceConfig::externalPlugins(),

            // Root-relative URLs for files on this site (/storage/...); other hosts stay absolute.
            'convert_urls' => true,
            'relative_urls' => false,
            'remove_script_host' => true,
            'document_base_url' => url('/') . '/',
        ];

        if ($maxHeight) {
            $options['max_height'] = $maxHeight;
        }

        if ($contentCss !== []) {
            $options['content_css'] = $contentCss;
        }

        if (filled($contentStyle)) {
            $options['content_style'] = $contentStyle;
        }

        if ($language = TinymceConfig::language($this->evaluate($this->language))) {
            $options['language'] = $language['code'];

            if ($language['url']) {
                $options['language_url'] = $language['url'];
            }
        }

        if (str_contains((string) $options['plugins'], 'customtemplate')) {
            $options['customtemplate_templates'] = TinymceConfig::templates();
        }

        return array_replace(
            $options,
            $profile['options'] ?? [],
            $this->evaluate($this->options) ?? [],
        );
    }

    /** @return array<string, mixed> Settings used by the Alpine component. */
    public function getUploadSettings(): array
    {
        return [
            'enabled' => $this->hasFileAttachments() && ! $this->isDisabled(),
            'maxSize' => $this->getFileAttachmentsMaxSize(), // KB
            'acceptedFileTypes' => $this->getFileAttachmentsAcceptedFileTypes() ?? [],
        ];
    }
}
