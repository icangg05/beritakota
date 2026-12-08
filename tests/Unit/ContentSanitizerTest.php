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

    public function test_media_alignment_width_and_gallery_from_editor_are_kept(): void
    {
        $html = $this->clean(
            '<figure data-rata="kiri" style="width: 40%;"><img src="/storage/images/content/a.webp" alt="A" width="800" height="600" loading="lazy" decoding="async"><figcaption>Wali Kota meninjau lokasi</figcaption></figure>'
            .'<div data-youtube-video="" data-rata="kanan" style="width: 75%;"><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" width="640" height="360" allowfullscreen="true" loading="lazy" title="Video YouTube"></iframe></div>'
            .'<figure data-galeri="" data-kolom="4"><figure><img src="/storage/images/content/b.webp" alt=""><figcaption>Satu</figcaption></figure><figure><img src="/storage/images/content/c.webp" alt=""></figure></figure>'
        );

        foreach ([
            '<figure data-rata="kiri" style="width: 40%">',
            '<figcaption>Wali Kota meninjau lokasi</figcaption>',
            'data-rata="kanan" style="width: 75%"',
            'loading="lazy" title="Video YouTube"',
            'data-galeri',
            'data-kolom="4"',
            '<figcaption>Satu</figcaption>',
        ] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function test_media_attributes_outside_the_editor_range_are_dropped(): void
    {
        $html = $this->clean(
            '<figure data-rata="melayang" data-kolom="12" style="position: fixed; width: 900%"><img src="/a.jpg" alt=""></figure>'
            .'<figure style="width: 320px; color: red"><img src="/b.jpg" alt=""></figure>'
            .'<figure style="background: url(x); max-width: 5%; width: 55.5%"><img src="/c.jpg" alt=""></figure>'
            .'<p style="width: 50%">Teks</p>'
        );

        foreach (['melayang', 'data-kolom', 'position', '900', '320px', 'background', 'max-width', 'color'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html);
        }

        $this->assertStringContainsString('<figure style="width: 55%">', $html);
        $this->assertStringContainsString('<p>Teks</p>', $html);
    }

    public function test_tables_and_sub_superscript_from_editor_are_kept(): void
    {
        $html = $this->clean(
            '<table style="min-width: 50px;"><colgroup><col style="min-width: 25px;"><col style="min-width: 25px;"></colgroup><tbody>'
            .'<tr><th colspan="2"><p>Penduduk</p></th></tr><tr><td><p>10 km<sup>2</sup></p></td><td><p>H<sub>2</sub>O</p></td></tr>'
            .'</tbody></table>'
        );

        foreach (['<table>', '<th colspan="2"><p>Penduduk</p></th>', '<sup>2</sup>', '<sub>2</sub>', '</table>'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }

        $this->assertStringNotContainsString('min-width', $html);
    }

    public function test_empty_lines_at_the_top_and_bottom_are_trimmed_but_kept_in_the_middle(): void
    {
        $this->assertSame(
            '<p>Pembuka</p><p></p><h2>Bagian</h2><p>Penutup</p>',
            $this->clean(
                "<p></p>\n<p><br></p><h2> </h2><p>&nbsp;</p><br>"
                .'<p>Pembuka</p><p></p><h2>Bagian</h2><p>Penutup</p>'
                ."<p></p><p style=\"text-align: center\"><br><br></p><h3>\u{00A0}</h3>\n<p> </p>"
            ),
        );

        $this->assertSame('', $this->clean('<p></p><p><br></p><p>&nbsp;</p>'));
        $this->assertSame('<p>Satu baris saja</p>', $this->clean('<p>Satu baris saja</p>'));
    }

    public function test_media_at_the_edges_is_not_mistaken_for_an_empty_line(): void
    {
        $gambar = '<figure data-rata="tengah"><img src="/storage/images/content/a.webp" alt=""></figure>';
        $video = '<div data-youtube-video="" data-rata="tengah"><iframe src="https://www.youtube-nocookie.com/embed/abc123"></iframe></div>';

        $html = $this->clean('<p></p>'.$gambar.'<p>Tengah</p><hr><p></p>'.$video.'<p></p>');

        $this->assertStringStartsWith('<figure', $html);
        $this->assertStringContainsString('<p>Tengah</p><hr', $html);
        $this->assertStringEndsWith('</div>', $html);
    }

    public function test_thousands_of_empty_lines_are_trimmed_without_exhausting_the_regex_engine(): void
    {
        $kosong = str_repeat('<p></p>', 4000);

        $this->assertSame('<p>Isi</p>', $this->clean($kosong.'<p>Isi</p>'.$kosong));
    }
}
