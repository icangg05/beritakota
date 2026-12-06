<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class InsertAfterParagraphTest extends TestCase
{
    public function test_inserts_after_second_paragraph(): void
    {
        $html = '<p>Satu</p><p>Dua</p><p>Tiga</p>';

        $this->assertSame('<p>Satu</p><p>Dua</p><aside>X</aside><p>Tiga</p>', insert_after_paragraph($html, '<aside>X</aside>'));
    }

    public function test_returns_null_when_article_is_too_short(): void
    {
        $this->assertNull(insert_after_paragraph('<p>Satu</p>', '<aside>X</aside>'));
        $this->assertNull(insert_after_paragraph('<p>Satu</p><p>Dua</p>', '<aside>X</aside>'));
    }

    public function test_does_not_insert_inside_an_open_block(): void
    {
        $html = '<blockquote><p>Satu</p><p>Dua</p></blockquote><p>Tiga</p>';

        $this->assertNull(insert_after_paragraph($html, '<aside>X</aside>'));
    }
}
