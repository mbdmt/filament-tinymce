<?php

namespace Mbdmt\FilamentTinymce\Tests\Fixtures;

use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use Mbdmt\FilamentTinymce\Forms\Components\TinymceEditor;

/** Minimal Livewire form with one TinymceEditor. Configure the field with EditorForm::$configure. */
class EditorForm extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public static ?Closure $configure = null;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $field = TinymceEditor::make('content');

        if (static::$configure) {
            $field = (static::$configure)($field) ?? $field;
        }

        return $schema->components([$field])->statePath('data');
    }

    public function save(): array
    {
        return $this->form->getState();
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}<x-filament-actions::modals /></div>';
    }
}
