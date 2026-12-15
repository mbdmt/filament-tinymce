<?php

namespace Mbdmt\FilamentTinymce\Tests\Fixtures;

use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use Mbdmt\FilamentTinymce\Infolists\Components\TinymceEntry;

/** Minimal infolist with one TinymceEntry. */
class EntryView extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public static ?Closure $configure = null;

    public static string $html = '';

    public function infolist(Schema $schema): Schema
    {
        $entry = TinymceEntry::make('content');

        if (static::$configure) {
            $entry = (static::$configure)($entry) ?? $entry;
        }

        return $schema->state(['content' => static::$html])->components([$entry]);
    }

    public function render(): string
    {
        return '<div>{{ $this->infolist }}</div>';
    }
}
