<?php

namespace Mbdmt\FilamentTinymce\Tests\Feature;

use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\ServiceProvider;
use Mbdmt\FilamentTinymce\FilamentTinymceServiceProvider;
use Mbdmt\FilamentTinymce\Tests\TestCase;

class AssetsTest extends TestCase
{
    public function test_every_registered_asset_file_exists(): void
    {
        $package = FilamentTinymceServiceProvider::PACKAGE;

        $assets = [
            ...FilamentAsset::getAlpineComponents([$package]),
            ...FilamentAsset::getScripts([$package]),
            ...FilamentAsset::getStyles([$package]),
        ];

        $ids = array_map(fn ($asset) => $asset->getId(), $assets);
        sort($ids);

        $this->assertSame([
            'filament-tinymce',
            'filament-tinymce',
            'tinymce-content',
            'tinymce-plugin-custom-iframe',
            'tinymce-plugin-customtemplate',
            'tinymce-plugin-mediaratio',
            'tinymce-plugin-newline',
        ], $ids);

        foreach ($assets as $asset) {
            $this->assertFileExists($asset->getPath(), $asset->getId());
        }
    }

    public function test_templates_can_be_published_without_the_editor_views(): void
    {
        $paths = ServiceProvider::pathsToPublish(FilamentTinymceServiceProvider::class, 'filament-tinymce-templates');

        $this->assertCount(1, $paths);
        $source = array_key_first($paths);
        $this->assertDirectoryExists($source);
        $this->assertFileExists($source . '/image-text.blade.php');
        $this->assertStringEndsWith('views' . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'filament-tinymce' . DIRECTORY_SEPARATOR . 'templates', str_replace('/', DIRECTORY_SEPARATOR, $paths[$source]));
    }
}
