# Filament TinyMCE

A **TinyMCE 8** rich text editor field and infolist entry for **Filament 5**.

- Image uploads through Filament's own file attachments (Livewire uploads, protected by your panel's auth)
- Optional [Sanchaya](https://github.com/dp-0/filament-sanchaya) media library picker inside the image dialog
- `TinymceEntry` shows the HTML in an isolated iframe with the same CSS as the editor
- Toolbar profiles, English and Traditional Chinese translations
- Extra TinyMCE plugins: responsive video ratio, new line between blocks, quick iframe, HTML templates
- Optional server-side HTML sanitizing

[繁體中文說明](https://github.com/mbdmt/filament-tinymce/blob/main/README.zh-TW.md)

> TinyMCE is not bundled. By default it is loaded from jsDelivr; you can self-host it.
> TinyMCE is GPL-2.0-or-later or commercial — see [Licensing](https://github.com/mbdmt/filament-tinymce#licensing).

## Installation

```bash
composer require mbdmt/filament-tinymce
php artisan filament:assets
```

Optionally publish the config:

```bash
php artisan vendor:publish --tag=filament-tinymce-config
```

## Usage

```php
use Mbdmt\FilamentTinymce\Forms\Components\TinymceEditor;

TinymceEditor::make('content')
    ->required()
    ->columnSpanFull();
```

### Profiles

Profiles are defined in `config/filament-tinymce.php` (`minimal`, `simple`, `default`, `full`) and you can add your own.

```php
TinymceEditor::make('content')->profile('full');
TinymceEditor::make('excerpt')->minimal();

TinymceEditor::make('content')
    ->plugins('link lists table')               // override the profile
    ->toolbar('bold italic | bullist | link table')
    ->menubar(true)
    ->minHeight(500)
    ->maxHeight(900)
    ->toolbarSticky(true, offset: 64)
    ->contentCss(['/css/site.css'])             // your site's styles inside the editor
    ->options(['branding' => false]);           // any raw TinyMCE option
```

### Image uploads

Uploads use Filament's file attachments, the same mechanism as Filament's `RichEditor`:

```php
TinymceEditor::make('content')
    ->fileAttachmentsDisk('s3')
    ->fileAttachmentsDirectory('posts')
    ->fileAttachmentsVisibility('public')
    ->fileAttachmentsMaxSize(4096)                       // KB
    ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']);

TinymceEditor::make('content')->fileAttachments(false);  // disable uploads
```

Defaults come from `uploads` in the config: JPEG / PNG / GIF / WebP (no SVG), 4 MB, `tinymce/` on your default disk. Files are stored with random names.

### Media library (optional)

If [`dp0/filament-sanchaya`](https://github.com/dp-0/filament-sanchaya) (1.1.3 or later 1.x) is installed, TinyMCE's image and media dialogs get a browse button that opens the Sanchaya media library. Nothing to configure.

```php
TinymceEditor::make('content')
    ->mediaDirectory('posts')   // only show / upload into this Sanchaya directory
    ->mediaDisk('s3')           // Sanchaya's picker only accepts files from one disk
    ->mediaLibrary(false);      // turn it off for this field
```

Use your own picker subclass with `media_library.picker` in the config.

**Version requirement.** If an older Sanchaya is already installed, Composer refuses to install this package and reports a conflict with `dp0/filament-sanchaya`. Let Composer upgrade Sanchaya in the same step:

```bash
composer require mbdmt/filament-tinymce -W
```

**Security note.** Sanchaya accepts every file type unless you list them, and it stores files under the extension the uploader gave. On a disk served from your own domain (e.g. `public`), an uploaded `.html` or `.svg` file can run scripts as your site. Restrict the accepted types in `config/filament-sanchaya.php`:

```php
'file' => [
    // ...
    'accepted_file_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'],
],
```

Sanchaya checks the file's real content against this list but does not check that the extension matches it (a PNG named `x.html` passes). For full protection, also reject files whose extension does not match their MIME type, for example in a `creating` listener on your Sanchaya file model using `Symfony\Component\Mime\MimeTypes::getDefault()->getExtensions($mimeType)`.

### Infolist entry

```php
use Mbdmt\FilamentTinymce\Infolists\Components\TinymceEntry;

TinymceEntry::make('content')->profile('default');
```

The HTML is rendered in an iframe that loads the same content CSS as the editor, so it looks the same and your panel styles are not affected. The iframe resizes to fit its content.

By default embedded videos play, but the content itself cannot run scripts: before display the HTML is cleaned (scripts, event handlers and `javascript:` URLs removed; iframes kept only from `entry.embed_hosts` — YouTube, youtube-nocookie and Vimeo by default). `<video>` and `<audio>` always work. The stored content is not changed.

```php
TinymceEntry::make('content')->embedHosts(['youtube.com', 'player.vimeo.com', 'www.facebook.com']);
TinymceEntry::make('content')->allowEmbeds(false);   // raw HTML, nothing runs (embedded players do not play)
TinymceEntry::make('content')->allowScripts();       // raw HTML with scripts — only if every editor is trusted
```

### Sanitizing HTML

TinyMCE filters HTML in the browser, but a request can bypass the browser. To sanitize on the server when the form is saved:

```php
TinymceEditor::make('content')->sanitizeHtml();   // Filament's sanitizer: removes scripts, event handlers and iframes

TinymceEditor::make('content')->sanitizeHtmlUsing(fn (string $html): string => Purifier::clean($html));
```

Always escape or sanitize the HTML again where you output it on your site.

## Bundled TinyMCE plugins

Loaded automatically; add them to a profile's `plugins` and `toolbar`.

| Plugin | Toolbar item | What it does |
|---|---|---|
| `mediaratio` | `mediaratio` + context toolbar | Click a video to set a responsive ratio (16:9, 4:3, 1:1, 21:9 or none) using Bootstrap's `<div class="ratio ratio-16x9">`. Never nests wrappers, switching only changes the class, empty wrappers are removed, every change is one undo step. Options: `mediaratio_ratios`, `mediaratio_default` (e.g. `'16x9'` to wrap new videos). |
| `newline` | `newline` | Insert an empty paragraph above / below the current block when the caret is stuck between blocks. Alt+Enter / Alt+Shift+Enter. |
| `custom_iframe` | `custom_iframe` | Quick iframe dialog; YouTube links become embed URLs. Only http(s) URLs are accepted. Responsive sizes use the same `.ratio` wrapper as `mediaratio`, so the ratio can be changed later. |
| `customtemplate` | `customtemplate` | Insert HTML templates from the `templates` config with a live preview. |

On your site, `mediaratio` needs Bootstrap 5 or this CSS:

```css
.ratio { position: relative; width: 100%; }
.ratio::before { display: block; padding-top: var(--bs-aspect-ratio); content: ""; }
.ratio > * { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
.ratio-1x1 { --bs-aspect-ratio: 100%; } .ratio-4x3 { --bs-aspect-ratio: 75%; }
.ratio-16x9 { --bs-aspect-ratio: 56.25%; } .ratio-21x9 { --bs-aspect-ratio: 42.857143%; }
```

### Templates

Templates appear in the `customtemplate` toolbar button (part of the `full` profile). Each one needs a `title` and one of `view`, `content` or `url`:

```php
// config/filament-tinymce.php
'templates' => [
    ['title' => 'Promo', 'description' => 'Image left, text right', 'view' => 'tinymce-templates.promo'],
    ['title' => 'Notice', 'content' => '<div class="alert alert-info">…</div>'],
    ['title' => 'From a URL', 'url' => '/templates/promo.html'],
],
```

**Your own templates need no publishing.** A template is an ordinary Blade view, so put it anywhere in your app and reference it by name. The entry above uses `resources/views/tinymce-templates/promo.blade.php`:

```blade
<div class="row">
    <div class="col-md-6"><img src="https://placehold.co/600x400" class="img-fluid" alt=""></div>
    <div class="col-md-6"><h3>Title</h3><p>Text</p></div>
</div>
```

**Bundled examples.** `filament-tinymce::templates.image-text`, `.feature-cards` and `.quote` can be listed as they are. They use Bootstrap 5 classes; add Bootstrap to `content_css` to preview them. To change them, publish only the templates:

```bash
php artisan vendor:publish --tag=filament-tinymce-templates
```

They are copied to `resources/views/vendor/filament-tinymce/templates/` and replace the bundled ones under the same names.

> Avoid `--tag=filament-tinymce-views` unless you really need to change the editor itself: it also copies the editor and entry views, and published copies no longer receive fixes from package updates.

## Self-hosting TinyMCE

```bash
npm install tinymce@8
cp -r node_modules/tinymce public/vendor/tinymce
```

```dotenv
FILAMENT_TINYMCE_URL=/vendor/tinymce/tinymce.min.js
```

Language packs are loaded from jsDelivr (`tinymce-i18n`); change `languages` in the config to self-host them too.

## Language

The editor follows `app()->getLocale()`. `zh_TW`, `zh_CN` and `ja` are mapped in the config; add more under `languages`. Package messages are translated in `resources/lang` (English, Traditional Chinese); publish them with `--tag=filament-tinymce-translations`.

## Security notes

- Uploads go through Livewire temporary uploads and Filament's validation; there is no separate upload route.
- SVG is not accepted by default (it can contain scripts).
- `TinymceEntry` cleans the HTML before display (no scripts or event handlers; iframes only from `entry.embed_hosts`), so embedded videos play but the content cannot run scripts. `->allowScripts()` shows raw HTML and is for trusted editors only.
- TinyMCE's `sandbox_iframes` is on by default.
- Use `->sanitizeHtml()` and escape output on your site for untrusted editors.

## Testing

```bash
composer install
composer test
```

## Licensing

This package is MIT licensed. It does not include TinyMCE. TinyMCE is licensed by Tiny Technologies, Inc. under GPL-2.0-or-later or a commercial license; the default `license_key` is `'gpl'` — make sure your use complies. TinyMCE is a trademark of Tiny Technologies, Inc.; this package is not affiliated with or endorsed by Tiny Technologies.

Credits and third-party notices: [THIRD-PARTY-NOTICES.md](https://github.com/mbdmt/filament-tinymce/blob/main/THIRD-PARTY-NOTICES.md). The profile idea was inspired by [amidesfahani/filament-tinyeditor](https://github.com/amidesfahani/filament-tinyeditor).
