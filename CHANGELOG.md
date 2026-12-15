# Changelog

All notable changes to this project are documented in this file.

## [0.1.1] - 2026-12-15

### Added
- `filament-tinymce-templates` publish tag: copies only the example templates, not the editor / entry views.

### Documentation
- Templates: your own templates are ordinary Blade views anywhere in the app; how to customise the bundled examples.
- Sanchaya: what happens when an older version is installed (`composer require ... -W`), and a security note on restricting upload types and checking extensions.

## [0.1.0] - 2026-12-15

### Added
- `TinymceEditor` form field for TinyMCE 8 (loaded from jsDelivr or a self-hosted URL).
- Image uploads through Filament file attachments (Livewire temporary uploads).
- Optional `dp0/filament-sanchaya` media library picker in the image / media dialogs. Supports 1.1.3 or later 1.x versions.
- `TinymceEntry` infolist entry rendering HTML in a sandboxed iframe; by default the HTML is cleaned for display so embedded players (YouTube / Vimeo, `entry.embed_hosts`) work while the content cannot run scripts.
- Toolbar profiles: `minimal`, `simple`, `default`, `full` (quickbars insert toolbar off by default).
- Base content CSS loaded inside the editor and entry: images never overflow, tables keep borders, captions styled (`defaults.base_content_css`).
- Bundled TinyMCE plugins: `mediaratio`, `newline`, `custom_iframe`, `customtemplate` (`custom_iframe` responsive sizes use the `.ratio` wrapper; `mediaratio` clears inline sizing when applying a ratio).
- Optional server-side HTML sanitizing (`sanitizeHtml()`, `sanitizeHtmlUsing()`).
- English and Traditional Chinese translations.
