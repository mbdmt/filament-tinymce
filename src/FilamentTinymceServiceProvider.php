<?php

namespace Mbdmt\FilamentTinymce;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\ServiceProvider;
use Mbdmt\FilamentTinymce\Support\TinymceConfig;

class FilamentTinymceServiceProvider extends ServiceProvider
{
    public const PACKAGE = 'mbdmt/filament-tinymce';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/filament-tinymce.php', 'filament-tinymce');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'filament-tinymce');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'filament-tinymce');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/filament-tinymce.php' => config_path('filament-tinymce.php'),
            ], 'filament-tinymce-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/filament-tinymce'),
            ], 'filament-tinymce-views');

            // Only the example templates, so editing them does not freeze the editor / entry views
            $this->publishes([
                __DIR__ . '/../resources/views/templates' => resource_path('views/vendor/filament-tinymce/templates'),
            ], 'filament-tinymce-templates');

            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/filament-tinymce'),
            ], 'filament-tinymce-translations');
        }

        $this->registerAssets();
    }

    protected function registerAssets(): void
    {
        $assets = [
            AlpineComponent::make('filament-tinymce', __DIR__ . '/../resources/js/filament-tinymce.js'),
            Css::make('filament-tinymce', __DIR__ . '/../resources/css/filament-tinymce.css'),
            // Base content styles, loaded inside the editor / entry iframe only.
            Css::make(TinymceConfig::BASE_CONTENT_CSS, __DIR__ . '/../resources/css/content.css')->loadedOnRequest(),
        ];

        foreach (TinymceConfig::BUNDLED_PLUGINS as $plugin => $assetId) {
            $assets[] = Js::make($assetId, __DIR__ . "/../resources/js/plugins/{$plugin}.js")->loadedOnRequest();
        }

        FilamentAsset::register($assets, package: self::PACKAGE);
    }
}
