<?php

namespace Tests\Unit;

use App\Support\ContentSanitizer;
use PHPUnit\Framework\TestCase;

class ContentSanitizerTest extends TestCase
{
    private function clean(string $html): string
    {
        return (new ContentSanitizer)->sanitize($html);
    }

    public function test_removes_scripts_and_event_handlers(): void
    {
        $html = $this->clean('<p onclick="alert(1)">Halo</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>');

        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<p>Halo</p>', $html);
    }

    public function test_keeps_formatting_images_and_links(): void
    {
        $html = $this->clean('<h2>Judul</h2><p><strong>a</strong> <em>b</em> <u>c</u> <s>d</s></p><ul><li>x</li></ul><blockquote>q</blockquote><img src="/storage/images/content/a.jpg" alt="A"><a href="https://kendarikota.go.id" target="_blank" rel="noopener">link</a>');

        foreach (['<h2>Judul</h2>', '<strong>a</strong>', '<em>b</em>', '<u>c</u>', '<s>d</s>', '<li>x</li>', '<blockquote>q</blockquote>', 'src="/storage/images/content/a.jpg"', 'href="https://kendarikota.go.id"'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_only_youtube_iframes_are_allowed(): void
    {
        $youtube = $this->clean('<div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" width="640" height="360" allowfullscreen="true"></iframe></div>');
        $evil = $this->clean('<iframe src="https://evil.example.com/phish"></iframe>');

        $this->assertStringContainsString('src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', $youtube);
        $this->assertStringContainsString('data-youtube-video', $youtube);
        $this->assertStringNotContainsString('evil.example.com', $evil);
    }

    public function test_style_only_keeps_text_align(): void
    {
        $this->assertStringContainsString(
            '<p style="text-align: center">Tengah</p>',
            $this->clean('<p style="text-align: center; color: red">Tengah</p>')
        );
        $this->assertStringContainsString(
            '<p>Merah</p>',
            $this->clean('<p style="position: fixed; color: red">Merah</p>')
        );
    }

    public function test_long_articles_are_not_truncated(): void
    {
        $long = str_repeat('<p>'.str_repeat('kata ', 200).'</p>', 100); // ~100 KB

        $this->assertSame(substr_count($long, '<p>'), substr_count($this->clean($long), '<p>'));
    }
}
