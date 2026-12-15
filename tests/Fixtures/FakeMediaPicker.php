<?php

namespace Mbdmt\FilamentTinymce\Tests\Fixtures;

use Closure;
use Filament\Forms\Components\TextInput;

/** Stand-in for DP0\Sanchaya\Forms\Components\SanchayaPicker (same fluent API used by the package). */
class FakeMediaPicker extends TextInput
{
    public static array $calls = [];

    public function saveInGroup(?string $group): static
    {
        static::$calls['group'] = $group;

        return $this;
    }

    public function allowedTypes(array $types): static
    {
        return $this;
    }

    public function directory(?string $directory): static
    {
        static::$calls['directory'] = $directory;

        return $this;
    }

    public function disk(string $disk): static
    {
        static::$calls['disk'] = $disk;

        return $this;
    }

    public function saveRelationUsing(?Closure $callback): static
    {
        static::$calls['saveRelation'] = $callback;

        return $this;
    }
}
