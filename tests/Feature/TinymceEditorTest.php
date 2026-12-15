<?php

namespace Mbdmt\FilamentTinymce\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mbdmt\FilamentTinymce\Forms\Components\TinymceEditor;
use Mbdmt\FilamentTinymce\Tests\Fixtures\EditorForm;
use Mbdmt\FilamentTinymce\Tests\TestCase;

class TinymceEditorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        EditorForm::$configure = null;
        Storage::fake('public');
        Storage::fake('local');
    }

    private function editor(?\Closure $configure = null): TinymceEditor
    {
        EditorForm::$configure = $configure;

        $form = Livewire::test(EditorForm::class)->instance()->form;

        return collect($form->getFlatComponents())->first(fn ($c) => $c instanceof TinymceEditor);
    }

    private function upload(UploadedFile $file, ?\Closure $configure = null): ?string
    {
        EditorForm::$configure = $configure;

        $test = Livewire::test(EditorForm::class)
            ->set('data.content', '')
            ->set('componentFileAttachments.data.content', $file)
            ->call('callSchemaComponentMethod', 'form.content', 'saveUploadedFileAttachmentAndGetUrl');

        return $test->effects['returns'][0] ?? null;
    }

    public function test_it_renders_without_a_media_library(): void
    {
        Livewire::test(EditorForm::class)
            ->assertOk()
            ->assertSeeHtml('filamentTinymceEditor(')
            ->assertSeeHtml('/js/mbdmt/filament-tinymce/components/filament-tinymce.js')
            ->assertDontSeeHtml('filamentTinymceMediaLibrary');

        $this->assertFalse($this->editor()->hasMediaLibrary());
    }

    public function test_options_come_from_the_profile(): void
    {
        $options = $this->editor()->getTinymceOptions();

        $this->assertSame('gpl', $options['license_key']);
        $this->assertStringContainsString('mediaratio', $options['plugins']);
        $this->assertSame(['newline', 'mediaratio', 'custom_iframe', 'customtemplate'], array_keys($options['external_plugins']));
        $this->assertStringContainsString('/js/mbdmt/filament-tinymce/tinymce-plugin-mediaratio.js', $options['external_plugins']['mediaratio']);
        $this->assertArrayNotHasKey('customtemplate_templates', $options); // default profile has no templates
        $this->assertFalse($options['quickbars_insert_toolbar']); // no floating insert bar on empty lines

        $minimal = $this->editor(fn ($f) => $f->minimal()->minHeight(200)->options(['branding' => false]))->getTinymceOptions();
        $this->assertSame('autolink link lists', $minimal['plugins']);
        $this->assertSame(200, $minimal['min_height']);
        $this->assertFalse($minimal['branding']);
    }

    public function test_content_css_starts_with_the_base_stylesheet(): void
    {
        $base = '/css/mbdmt/filament-tinymce/tinymce-content.css';

        // No content_css: base + TinyMCE's default content CSS
        $css = $this->editor()->getTinymceOptions()['content_css'];
        $this->assertCount(2, $css);
        $this->assertStringContainsString($base, $css[0]);
        $this->assertSame('default', $css[1]);

        // Own content_css: base first, so your styles win
        $css = $this->editor(fn ($f) => $f->contentCss(['/css/site.css']))->getTinymceOptions()['content_css'];
        $this->assertStringContainsString($base, $css[0]);
        $this->assertSame('http://localhost/css/site.css', $css[1]);
        $this->assertNotContains('default', $css);

        // Base CSS can be turned off
        config()->set('filament-tinymce.defaults.base_content_css', false);
        $this->assertSame(['default'], $this->editor()->getTinymceOptions()['content_css']);
    }

    public function test_unknown_profile_lists_available_profiles(): void
    {
        // Thrown while rendering, so it may be wrapped in a ViewException.
        $this->expectExceptionMessage('TinyMCE profile [nope] is not defined. Available: minimal, simple, default, full');

        $this->editor(fn ($f) => $f->profile('nope'))->getTinymceOptions();
    }

    public function test_language_follows_the_app_locale(): void
    {
        app()->setLocale('zh_TW');
        $options = $this->editor()->getTinymceOptions();
        $this->assertSame('zh-TW', $options['language']);
        $this->assertStringEndsWith('/langs8/zh-TW.js', $options['language_url']);

        app()->setLocale('en');
        $this->assertArrayNotHasKey('language', $this->editor()->getTinymceOptions());

        $this->assertSame('ja', $this->editor(fn ($f) => $f->language('ja'))->getTinymceOptions()['language']);
    }

    public function test_templates_render_blade_views(): void
    {
        config()->set('filament-tinymce.templates', [
            ['title' => 'Cards', 'description' => 'Three cards', 'view' => 'filament-tinymce::templates.feature-cards'],
            ['title' => 'Raw', 'content' => '<p>raw</p>'],
        ]);

        $templates = $this->editor(fn ($f) => $f->full())->getTinymceOptions()['customtemplate_templates'];

        $this->assertSame(['Cards', 'Raw'], array_column($templates, 'title'));
        $this->assertStringContainsString('Second feature', $templates[0]['content']);
        $this->assertSame('<p>raw</p>', $templates[1]['content']);
    }

    public function test_templates_can_use_any_view_of_the_app(): void
    {
        $dir = sys_get_temp_dir() . '/filament-tinymce-views-' . uniqid();
        mkdir($dir . '/tinymce-templates', 0777, true);
        file_put_contents($dir . '/tinymce-templates/promo.blade.php', '<div class="promo">{{ 1 + 1 }}</div>');
        app('view')->addLocation($dir);

        config()->set('filament-tinymce.templates', [
            ['title' => 'Promo', 'view' => 'tinymce-templates.promo'],
        ]);

        $templates = $this->editor(fn ($f) => $f->full())->getTinymceOptions()['customtemplate_templates'];

        $this->assertSame('<div class="promo">2</div>', $templates[0]['content']);
    }

    public function test_image_upload_uses_filament_file_attachments_with_safe_names(): void
    {
        $url = $this->upload(UploadedFile::fake()->image('a"><img src=x onerror=alert(1)>.jpg', 40, 40));

        $this->assertNotNull($url);
        $files = Storage::disk('public')->allFiles('tinymce');
        $this->assertCount(1, $files);
        $this->assertMatchesRegularExpression('#^tinymce/[A-Za-z0-9]{40}\.jpg$#', $files[0]); // random name, real extension
        $this->assertStringContainsString($files[0], $url);
    }

    public function test_upload_rejects_svg_and_non_images(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->assertNull($this->upload($svg));

        $html = UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>');
        $this->assertNull($this->upload($html));

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_respects_size_disabled_and_opt_out(): void
    {
        $image = fn () => UploadedFile::fake()->image('big.jpg', 300, 300)->size(50); // 50 KB

        $this->assertNull($this->upload($image(), fn ($f) => $f->fileAttachmentsMaxSize(10)));
        $this->assertNull($this->upload($image(), fn ($f) => $f->disabled()));
        $this->assertNull($this->upload($image(), fn ($f) => $f->fileAttachments(false)));
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->assertFalse($this->editor(fn ($f) => $f->fileAttachments(false))->getUploadSettings()['enabled']);
        $this->assertNotNull($this->upload($image(), fn ($f) => $f->fileAttachmentsDirectory('posts')));
        $this->assertCount(1, Storage::disk('public')->allFiles('posts'));
    }

    public function test_html_is_sanitized_on_save_only_when_enabled(): void
    {
        $dirty = '<p onclick="steal()" class="lead">Hi</p><script>alert(1)</script><iframe src="https://evil.test"></iframe>';

        EditorForm::$configure = null;
        $raw = Livewire::test(EditorForm::class)->set('data.content', $dirty)->instance()->save();
        $this->assertSame($dirty, $raw['content']);

        EditorForm::$configure = fn ($f) => $f->sanitizeHtml();
        $clean = Livewire::test(EditorForm::class)->set('data.content', $dirty)->instance()->save()['content'];
        $this->assertStringContainsString('<p class="lead">Hi</p>', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('iframe', $clean);

        EditorForm::$configure = fn ($f) => $f->sanitizeHtmlUsing(fn (string $html) => strtoupper($html));
        $this->assertSame('<P>HI</P>', Livewire::test(EditorForm::class)->set('data.content', '<p>hi</p>')->instance()->save()['content']);
    }
}
