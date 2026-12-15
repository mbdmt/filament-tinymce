<?php

namespace Mbdmt\FilamentTinymce\Tests\Feature;

use Livewire\Livewire;
use Mbdmt\FilamentTinymce\Tests\Fixtures\EntryView;
use Mbdmt\FilamentTinymce\Tests\TestCase;

class TinymceEntryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        EntryView::$configure = null;
        EntryView::$html = '<h2>Title</h2><p>Body "quoted" &amp; <strong>bold</strong></p>';
    }

    private function iframe(): array
    {
        $html = Livewire::test(EntryView::class)->assertOk()->html();
        preg_match('/<iframe\b[^>]*?srcdoc="([^"]*)"[^>]*?sandbox="([^"]*)"/s', $html, $m);
        $this->assertNotEmpty($m, 'iframe not rendered');

        return ['document' => html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5), 'sandbox' => $m[2], 'html' => $html];
    }

    private const DIRTY = '<p onclick="steal()">Hi <a href="javascript:alert(1)">link</a></p>'
        . '<script>alert(1)</script>'
        . '<div class="ratio ratio-16x9"><iframe src="https://www.youtube.com/embed/abc123def45" title="Video" allowfullscreen="allowfullscreen"></iframe></div>'
        . '<iframe src="https://evil.test/page"></iframe>'
        . '<iframe src="http://www.youtube.com/embed/insecure"></iframe>'
        . '<video controls src="https://cdn.test/a.mp4"></video>'
        . '<img src="https://storage.googleapis.com/bucket/a.jpg" alt="A"><img src="/storage/b.jpg" alt="B">';

    public function test_embeds_mode_is_the_default_and_cleans_the_content(): void
    {
        EntryView::$html = self::DIRTY;
        $iframe = $this->iframe();
        $document = $iframe['document'];

        // Players may run...
        $this->assertStringContainsString('allow-scripts', $iframe['sandbox']);

        // ...but the content itself cannot
        $this->assertStringNotContainsString('<script', $document);
        $this->assertStringNotContainsString('onclick', $document);
        $this->assertStringNotContainsString('javascript:', $document);

        // Only https iframes from the allowed hosts remain, each with its own sandbox
        $this->assertStringContainsString('src="https://www.youtube.com/embed/abc123def45"', $document);
        $this->assertStringContainsString('sandbox="allow-scripts allow-same-origin allow-presentation', $document);
        $this->assertStringNotContainsString('evil.test', $document);
        $this->assertStringNotContainsString('/embed/insecure', $document);
        $this->assertSame(1, substr_count($document, '<iframe'));

        // Layout, video and images from any host are kept
        $this->assertStringContainsString('<div class="ratio ratio-16x9">', $document);
        $this->assertStringContainsString('<video controls src="https://cdn.test/a.mp4">', $document);
        $this->assertStringContainsString('src="https://storage.googleapis.com/bucket/a.jpg"', $document);
        $this->assertStringContainsString('src="/storage/b.jpg"', $document);
    }

    public function test_embed_hosts_can_be_changed(): void
    {
        EntryView::$html = self::DIRTY;
        EntryView::$configure = fn ($e) => $e->embedHosts(['evil.test']);

        $document = $this->iframe()['document'];
        $this->assertStringContainsString('https://evil.test/page', $document);
        $this->assertStringNotContainsString('youtube.com/embed/abc123def45', $document);
    }

    public function test_embeds_can_be_turned_off(): void
    {
        EntryView::$html = self::DIRTY;
        EntryView::$configure = fn ($e) => $e->allowEmbeds(false);
        $iframe = $this->iframe();

        $this->assertStringNotContainsString('allow-scripts', $iframe['sandbox']);
        $this->assertStringContainsString('allow-same-origin', $iframe['sandbox']);
        $this->assertStringContainsString('<script>alert(1)</script>', $iframe['document']); // raw, but cannot run

        config()->set('filament-tinymce.entry.embeds', false);
        EntryView::$configure = null;
        $this->assertStringNotContainsString('allow-scripts', $this->iframe()['sandbox']);
    }

    public function test_allow_scripts_shows_raw_html(): void
    {
        EntryView::$html = self::DIRTY;
        EntryView::$configure = fn ($e) => $e->allowScripts();
        $iframe = $this->iframe();

        $this->assertStringContainsString('allow-scripts', $iframe['sandbox']);
        $this->assertStringContainsString('<script>alert(1)</script>', $iframe['document']);
        $this->assertStringContainsString('evil.test', $iframe['document']);
    }

    public function test_long_content_is_not_truncated(): void
    {
        EntryView::$html = str_repeat('<p>' . str_repeat('長文內容 ', 50) . '</p>', 200) . '<p>THE END</p>'; // > 20,000 chars

        $this->assertStringContainsString('<p>THE END</p>', $this->iframe()['document']);
    }

    public function test_content_is_placed_in_the_iframe_document_with_content_css(): void
    {
        $document = $this->iframe()['document'];

        // Cleaned for display (embeds mode): same content, quotes written as &#34;
        $this->assertStringContainsString('<body class="mce-content-body"><h2>Title</h2><p>Body &#34;quoted&#34; &amp; <strong>bold</strong></p></body>', $document);

        // Base CSS first, then TinyMCE's default content CSS (same as the editor)
        preg_match_all('/<link rel="stylesheet" href="([^"]+)">/', $document, $links);
        $this->assertStringContainsString('/css/mbdmt/filament-tinymce/tinymce-content.css', $links[1][0]);
        $this->assertSame('https://cdn.jsdelivr.net/npm/tinymce@8.9.2/skins/content/default/content.min.css', $links[1][1]);
    }

    public function test_it_uses_the_profile_content_css(): void
    {
        config()->set('filament-tinymce.defaults.content_css', ['/css/site.css', 'https://cdn.test/bootstrap.css']);
        config()->set('filament-tinymce.defaults.content_style', 'body{color:red}');

        $document = $this->iframe()['document'];

        $this->assertStringContainsString('<link rel="stylesheet" href="http://localhost/css/site.css">', $document);
        $this->assertStringContainsString('<link rel="stylesheet" href="https://cdn.test/bootstrap.css">', $document);
        $this->assertStringContainsString('<style>body{color:red}</style>', $document);
        $this->assertStringNotContainsString('skins/content/default', $document);
    }

    public function test_empty_content_shows_a_placeholder(): void
    {
        EntryView::$html = '';

        Livewire::test(EntryView::class)->assertDontSeeHtml('<iframe')->assertSeeHtml('fi-in-tinymce-entry-empty');
    }

    public function test_the_iframe_survives_re_renders_and_is_replaced_when_content_changes(): void
    {
        EntryView::$configure = null;
        EntryView::$html = '<p>First</p>';

        $component = Livewire::test(EntryView::class);
        $first = $component->html();

        $this->assertStringContainsString('wire:ignore', $first);
        $this->assertMatchesRegularExpression('/wire:key="[^"]*\.tinymce-entry\.[0-9a-f]{32}"/', $first);

        preg_match('/wire:key="([^"]*\.tinymce-entry\.[0-9a-f]{32})"/', $first, $a);
        preg_match('/wire:key="([^"]*\.tinymce-entry\.[0-9a-f]{32})"/', $component->call('$refresh')->html(), $b);
        $this->assertSame($a[1], $b[1]); // same content → same key → Livewire leaves the iframe alone

        EntryView::$html = '<p>Second</p>';
        preg_match('/wire:key="([^"]*\.tinymce-entry\.[0-9a-f]{32})"/', $component->call('$refresh')->html(), $c);
        $this->assertNotSame($a[1], $c[1]); // new content → new key → fresh iframe
    }
}
