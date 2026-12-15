<?php

namespace Mbdmt\FilamentTinymce\Integrations;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Mbdmt\FilamentTinymce\Forms\Components\TinymceEditor;

/**
 * Optional integration with dp0/filament-sanchaya.
 *
 * Adds a "browse" button to TinyMCE's image / media dialogs that opens the Sanchaya
 * media library. Nothing here is loaded when Sanchaya is not installed.
 */
class SanchayaMediaLibrary
{
    public const ACTION = 'filamentTinymceMediaLibrary';

    public const EVENT = 'filament-tinymce-media-selected';

    /** Group name used for the picker so it never reads or writes the record's own attachments. */
    protected const GROUP = 'filament-tinymce';

    public static function isAvailable(): bool
    {
        return (bool) config('filament-tinymce.media_library.enabled', true)
            && class_exists(static::pickerClass());
    }

    /** @return class-string */
    public static function pickerClass(): string
    {
        return (string) config('filament-tinymce.media_library.picker', 'DP0\\Sanchaya\\Forms\\Components\\SanchayaPicker');
    }

    public static function makeAction(TinymceEditor $editor): Action
    {
        $picker = static::pickerClass();

        return Action::make(static::ACTION)
            ->label(__('filament-tinymce::editor.media_library.heading'))
            ->modalHeading(__('filament-tinymce::editor.media_library.heading'))
            ->modalWidth(Width::FiveExtraLarge)
            // Opened from TinyMCE's image dialog: CSS lifts this modal above TinyMCE's dialogs.
            ->extraModalWindowAttributes(['class' => 'fi-tinymce-media-library'])
            // Keep the editor's modal visible underneath when the editor itself lives in a modal
            ->overlayParentActions()
            ->modalSubmitActionLabel(__('filament-tinymce::editor.media_library.insert'))
            ->schema(fn (): array => [
                $picker::make('media')
                    ->label(__('filament-tinymce::editor.media_library.file'))
                    ->saveInGroup(static::GROUP)
                    ->allowedTypes(['image', 'video'])
                    ->directory($editor->getMediaDirectory())
                    ->when(filled($editor->getMediaDisk()), fn ($component) => $component->disk($editor->getMediaDisk()))
                    // Picking a file must not create attachments on the record.
                    ->saveRelationUsing(fn () => null)
                    ->required(),
            ])
            ->action(function (array $data, Component $livewire) use ($editor): void {
                $file = static::findFile($data['media'] ?? null);

                if (! $file) {
                    Notification::make()
                        ->title(__('filament-tinymce::editor.media_library.not_found'))
                        ->danger()
                        ->send();

                    return;
                }

                $livewire->dispatch(
                    static::EVENT,
                    statePath: $editor->getStatePath(),
                    url: (string) $file->url,
                    alt: trim((string) ($file->alt_text ?: $file->title ?: '')),
                );
            });
    }

    protected static function findFile(mixed $value): ?Model
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (blank($value) || ! is_numeric($value)) {
            return null;
        }

        /** @var class-string<Model> $model */
        $model = config('filament-sanchaya.model', 'DP0\\Sanchaya\\Models\\SanchayaFile');

        return $model::query()->whereKey((int) $value)->where('type', 'file')->first();
    }
}
