<?php

return [

    /*
    |--------------------------------------------------------------------------
    | TinyMCE source
    |--------------------------------------------------------------------------
    |
    | TinyMCE is not bundled with this package. By default it is loaded from
    | jsDelivr. To self-host, copy TinyMCE to your public directory (for example
    | `npm i tinymce` and copy `node_modules/tinymce` to `public/vendor/tinymce`)
    | and point the URL to it, e.g. '/vendor/tinymce/tinymce.min.js'.
    |
    | TinyMCE is GPL-2.0-or-later or commercial. Use 'gpl' as the license key for
    | the open-source edition, or your commercial key.
    |
    */

    'tinymce' => [
        'url' => env('FILAMENT_TINYMCE_URL', 'https://cdn.jsdelivr.net/npm/tinymce@8.9.2/tinymce.min.js'),
        'license_key' => env('FILAMENT_TINYMCE_LICENSE_KEY', 'gpl'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Language
    |--------------------------------------------------------------------------
    |
    | `language` = null follows app()->getLocale(). English needs no language pack.
    | `languages` maps a Laravel locale to a TinyMCE language code and pack URL.
    |
    */

    'language' => null,

    'languages' => [
        'zh_TW' => [
            'code' => 'zh-TW',
            'url' => 'https://cdn.jsdelivr.net/npm/tinymce-i18n@26.12.7/langs8/zh-TW.js',
        ],
        'zh_CN' => [
            'code' => 'zh-CN',
            'url' => 'https://cdn.jsdelivr.net/npm/tinymce-i18n@26.12.7/langs8/zh-CN.js',
        ],
        'ja' => [
            'code' => 'ja',
            'url' => 'https://cdn.jsdelivr.net/npm/tinymce-i18n@26.12.7/langs8/ja.js',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Image uploads
    |--------------------------------------------------------------------------
    |
    | Uploads use Filament's file attachments (Livewire temporary uploads), so
    | they are protected by your panel's authentication. Each field can override
    | these with ->fileAttachmentsDisk(), ->fileAttachmentsDirectory(), etc.
    |
    | `disk` = null uses Filament's default filesystem disk.
    |
    */

    'uploads' => [
        'enabled' => true,
        'disk' => null,
        'directory' => 'tinymce',
        'visibility' => 'public',
        'max_size' => 4096, // KB
        'accepted_file_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Media library (optional)
    |--------------------------------------------------------------------------
    |
    | When dp0/filament-sanchaya is installed, the image dialog gets a "browse"
    | button that opens the Sanchaya media library. `picker` lets you use your
    | own subclass of SanchayaPicker.
    |
    */

    'media_library' => [
        'enabled' => true,
        'picker' => 'DP0\\Sanchaya\\Forms\\Components\\SanchayaPicker',
    ],

    /*
    |--------------------------------------------------------------------------
    | TinymceEntry (infolist)
    |--------------------------------------------------------------------------
    |
    | `embeds` = true: the HTML is cleaned for display (no scripts, no event
    | handlers, iframes only from `embed_hosts`) and embedded players can run.
    | false: raw HTML, nothing can run. Per entry: ->allowEmbeds(), ->embedHosts(),
    | or ->allowScripts() for raw HTML with scripts (trusted editors only).
    |
    | A host also allows its subdomains ('youtube.com' covers www.youtube.com).
    |
    */

    'entry' => [
        'embeds' => true,
        'embed_hosts' => [
            'youtube.com',
            'youtube-nocookie.com',
            'player.vimeo.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Editor defaults
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'min_height' => 400,
        'max_height' => null,
        'menubar' => false,
        'toolbar_mode' => 'sliding', // sliding | floating | wrap
        'toolbar_sticky' => true,
        'toolbar_sticky_offset' => 64,

        // Adds a sandbox attribute to iframes inside the content (TinyMCE default).
        // Common video hosts are excluded so embeds keep working.
        'sandbox_iframes' => true,

        // Stylesheets used inside the editor and by TinymceEntry, e.g. your site's CSS.
        // null = TinyMCE's default content CSS.
        'content_css' => null,

        // Small base stylesheet loaded before content_css: images never overflow, tables keep
        // borders, image captions are styled (see resources/css/content.css).
        'base_content_css' => true,
        'content_style' => null,

        // Extra raw TinyMCE options merged into every editor.
        'options' => [
            // quickbars: no floating "insert image / table" bar on empty lines.
            // The selection toolbar (bold, link...) stays. Set to e.g. 'quickimage quicktable' to enable.
            'quickbars_insert_toolbar' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Profiles
    |--------------------------------------------------------------------------
    |
    | Select with ->profile('name') or the ->simple(), ->minimal(), ->full()
    | shortcuts. Any key here overrides `defaults`.
    |
    | Plugins bundled with this package (loaded automatically):
    |   newline        Insert an empty paragraph above / below the current block
    |   mediaratio     Responsive aspect ratio for embedded videos (Bootstrap .ratio)
    |   custom_iframe  Quick iframe / YouTube embed dialog
    |   customtemplate Insert HTML templates (see `templates` below)
    |
    */

    'profiles' => [

        'minimal' => [
            'plugins' => 'autolink link lists',
            'toolbar' => 'bold italic underline | bullist numlist | link | removeformat',
        ],

        'simple' => [
            'plugins' => 'autolink link lists quickbars wordcount',
            'toolbar' => 'undo redo | blocks | bold italic underline strikethrough | bullist numlist | link | removeformat',
        ],

        'default' => [
            'plugins' => 'advlist anchor autolink charmap code fullscreen image link lists media mediaratio newline preview quickbars searchreplace table visualblocks wordcount',
            'toolbar' => 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media table | newline | removeformat code fullscreen',
        ],

        'full' => [
            'menubar' => 'file edit view insert format tools table help',
            'plugins' => 'accordion advlist anchor autolink charmap code codesample custom_iframe customtemplate directionality emoticons fullscreen help image insertdatetime link lists media mediaratio newline nonbreaking pagebreak preview quickbars searchreplace table visualblocks visualchars wordcount',
            'toolbar' => 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media custom_iframe table customtemplate | accordion codesample emoticons charmap | ltr rtl | newline | removeformat code preview fullscreen',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Templates (customtemplate plugin)
    |--------------------------------------------------------------------------
    |
    | Each template needs a `title` and one of: `view` (a Blade view rendered on
    | the server), `content` (raw HTML) or `url`. The bundled example views use
    | Bootstrap 5 classes; add Bootstrap to `content_css` to preview them, e.g.
    | 'content_css' => ['https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'].
    |
    */

    'templates' => [
        // [
        //     'title' => 'Image and text',
        //     'description' => 'Image on the left, text on the right',
        //     'view' => 'filament-tinymce::templates.image-text',
        // ],
        // [
        //     'title' => 'Feature cards',
        //     'description' => 'Three feature cards',
        //     'view' => 'filament-tinymce::templates.feature-cards',
        // ],
        // [
        //     'title' => 'Quote',
        //     'description' => 'Highlighted quote block',
        //     'view' => 'filament-tinymce::templates.quote',
        // ],
    ],

];
