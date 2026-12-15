@php
    use Filament\Support\Facades\FilamentAsset;
    use Mbdmt\FilamentTinymce\FilamentTinymceServiceProvider;
    use Mbdmt\FilamentTinymce\Integrations\SanchayaMediaLibrary;
    use Mbdmt\FilamentTinymce\Support\TinymceConfig;

    $statePath = $getStatePath();
    $isLocked = $isDisabled() || $isReadOnly();
    $hasMediaLibrary = $field->hasMediaLibrary();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:key="{{ $getLivewireKey() }}.filament-tinymce"
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('filament-tinymce', FilamentTinymceServiceProvider::PACKAGE) }}"
        x-data="filamentTinymceEditor({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')", isOptimisticallyLive: false) }},
            statePath: @js($statePath),
            key: @js($getKey()),
            scriptUrl: @js(TinymceConfig::scriptUrl()),
            options: @js($field->getTinymceOptions()),
            uploads: @js($field->getUploadSettings()),
            hasMediaLibrary: @js($hasMediaLibrary),
            isDisabled: @js($isLocked),
            translations: @js(__('filament-tinymce::editor.js')),
        })"
        x-on:filament-tinymce-media-selected.window="onMediaSelected($event.detail)"
        data-disabled="{{ $isLocked ? 'true' : 'false' }}"
        {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-fo-tinymce-editor']) }}
    >
        @if ($hasMediaLibrary)
            {{-- Hidden trigger for the media library action, clicked from TinyMCE's file picker --}}
            <div data-filament-tinymce-hidden x-ref="mediaLibraryTrigger">
                {{ $getAction(SanchayaMediaLibrary::ACTION) }}
            </div>
        @endif

        <div wire:ignore>
            <textarea x-ref="editor" data-filament-tinymce-hidden></textarea>
        </div>
    </div>
</x-dynamic-component>
