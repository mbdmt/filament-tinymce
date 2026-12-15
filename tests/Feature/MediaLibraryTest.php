<?php

namespace Mbdmt\FilamentTinymce\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Mbdmt\FilamentTinymce\Integrations\SanchayaMediaLibrary;
use Mbdmt\FilamentTinymce\Tests\Fixtures\EditorForm;
use Mbdmt\FilamentTinymce\Tests\Fixtures\FakeMediaFile;
use Mbdmt\FilamentTinymce\Tests\Fixtures\FakeMediaPicker;
use Mbdmt\FilamentTinymce\Tests\TestCase;

/** The Sanchaya integration, with stand-ins for the picker and file model. */
class MediaLibraryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('filament-tinymce.media_library.picker', FakeMediaPicker::class);
        config()->set('filament-sanchaya.model', FakeMediaFile::class);

        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('url');
            $table->string('alt_text')->nullable();
            $table->string('title')->nullable();
        });

        FakeMediaPicker::$calls = [];
        EditorForm::$configure = fn ($f) => $f->mediaDirectory('news')->mediaDisk('gcs');
    }

    private function pick(mixed $value)
    {
        return Livewire::test(EditorForm::class)
            ->call('mountAction', SanchayaMediaLibrary::ACTION, [], ['schemaComponent' => 'form.content'])
            ->set('mountedActions.0.data.media', $value)
            ->call('callMountedAction');
    }

    public function test_it_is_not_available_when_the_picker_class_is_missing(): void
    {
        config()->set('filament-tinymce.media_library.picker', 'Missing\\SanchayaPicker');
        $this->assertFalse(SanchayaMediaLibrary::isAvailable());

        Livewire::test(EditorForm::class)->assertOk()->assertDontSeeHtml(SanchayaMediaLibrary::ACTION);
    }

    public function test_it_can_be_disabled_per_field_and_globally(): void
    {
        EditorForm::$configure = fn ($f) => $f->mediaLibrary(false);
        Livewire::test(EditorForm::class)->assertDontSeeHtml(SanchayaMediaLibrary::ACTION);

        EditorForm::$configure = null;
        config()->set('filament-tinymce.media_library.enabled', false);
        Livewire::test(EditorForm::class)->assertDontSeeHtml(SanchayaMediaLibrary::ACTION);
    }

    public function test_the_trigger_is_rendered_and_the_picker_is_configured(): void
    {
        Livewire::test(EditorForm::class)
            ->assertSeeHtml('x-ref="mediaLibraryTrigger"')
            ->assertSeeHtml('hasMediaLibrary: true')
            ->call('mountAction', SanchayaMediaLibrary::ACTION, [], ['schemaComponent' => 'form.content'])
            ->assertHasNoErrors();

        // The modal window is marked so the package CSS can lift it above TinyMCE's dialogs.
        $editor = collect(Livewire::test(EditorForm::class)->instance()->form->getFlatComponents())->first();
        $this->assertStringContainsString(
            'fi-tinymce-media-library',
            $editor->getAction(SanchayaMediaLibrary::ACTION)->getExtraModalWindowAttributeBag()->get('class'),
        );

        // When the editor itself sits in a modal, that modal must stay visible underneath.
        $this->assertTrue($editor->getAction(SanchayaMediaLibrary::ACTION)->shouldOverlayParentActions());

        $this->assertSame('filament-tinymce', FakeMediaPicker::$calls['group']); // never the record's own groups
        $this->assertSame('news', FakeMediaPicker::$calls['directory']);
        $this->assertSame('gcs', FakeMediaPicker::$calls['disk']);
        $this->assertNull((FakeMediaPicker::$calls['saveRelation'])()); // picking writes nothing
    }

    public function test_selecting_a_file_sends_its_url_to_the_editor(): void
    {
        $file = FakeMediaFile::create(['type' => 'file', 'url' => 'https://cdn.test/a.jpg', 'alt_text' => 'A cat']);

        $this->pick($file->id)->assertDispatched(SanchayaMediaLibrary::EVENT, statePath: 'data.content', url: 'https://cdn.test/a.jpg', alt: 'A cat');
    }

    public function test_folders_and_unknown_ids_are_rejected(): void
    {
        $folder = FakeMediaFile::create(['type' => 'folder', 'url' => 'https://cdn.test/folder']);

        $this->pick($folder->id)->assertNotDispatched(SanchayaMediaLibrary::EVENT);
        $this->pick(999)->assertNotDispatched(SanchayaMediaLibrary::EVENT);
        $this->pick('https://evil.test/x.jpg')->assertNotDispatched(SanchayaMediaLibrary::EVENT);
    }
}
