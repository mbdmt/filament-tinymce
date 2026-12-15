@php
    $html = $entry->getDisplayHtml((string) ($getState() ?? '')); // cleaned unless ->allowScripts() / ->allowEmbeds(false)
    $contentStyle = $entry->getContentStyle();

    // Same environment as the TinyMCE editing area: content CSS + body.mce-content-body
    $document = '<!DOCTYPE html><html><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<base href="' . e(url('/') . '/') . '" target="_blank">' // relative URLs resolve to this site; links open in a new tab
        . collect($entry->getContentCss())->map(fn (string $css): string => '<link rel="stylesheet" href="' . e($css) . '">')->implode('')
        . ($contentStyle ? '<style>' . $contentStyle . '</style>' : '')
        . '<style>html,body{overflow:hidden}</style>' // the iframe grows with its content; spacing comes from the base content CSS
        . '</head><body class="mce-content-body">' . $html . '</body></html>';
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    @if (filled($html))
        {{-- Livewire re-renders would reset the measured height without reloading the iframe:
             leave it alone while the document is unchanged, swap it for a fresh one when it changes. --}}
        <div
            class="fi-in-tinymce-entry"
            wire:ignore
            wire:key="{{ $entry->getLivewireKey() }}.tinymce-entry.{{ md5($document) }}"
        >
            <iframe
                srcdoc="{{ $document }}"
                title="{{ $getLabel() ?? 'content' }}"
                style="height: 200px"
                sandbox="{{ $entry->getSandbox() }}"
                @if ($entry->canRunScripts())
                    allow="fullscreen; picture-in-picture; encrypted-media"
                @endif
                x-data="{
                    observer: null,
                    resize() {
                        const doc = $el.contentDocument;
                        if (! doc?.documentElement) return;
                        $el.style.height = doc.documentElement.scrollHeight + 'px';
                    },
                    setup() {
                        const body = $el.contentDocument?.body;
                        if (! body) return;
                        this.resize();
                        this.observer?.disconnect();
                        this.observer = new ResizeObserver(() => this.resize());
                        this.observer.observe(body);
                    },
                    destroy() {
                        this.observer?.disconnect();
                    },
                }"
                x-init="$el.contentDocument?.readyState === 'complete' && $el.contentDocument.body?.childElementCount && setup()"
                x-on:load="setup()"
                x-on:resize.window.debounce.100ms="resize()"
            ></iframe>
        </div>
    @else
        <div class="fi-in-tinymce-entry-empty">{{ $getPlaceholder() ?? '—' }}</div>
    @endif
</x-dynamic-component>
