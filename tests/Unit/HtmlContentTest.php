<?php

namespace Tests\Unit;

use App\Services\HtmlContent;
use PHPUnit\Framework\TestCase;

class HtmlContentTest extends TestCase
{
    public function test_it_keeps_safe_formatting_and_drops_scripts(): void
    {
        $html = (new HtmlContent)->sanitize('<p>Hello <strong>team</strong></p><script>alert(1)</script><a href="javascript:alert(1)">bad</a>');

        $this->assertStringContainsString('<strong>team</strong>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_blank_editor_markup_is_empty(): void
    {
        $content = new HtmlContent;

        $this->assertTrue($content->isBlank('<p><br></p>'));
        $this->assertFalse($content->isBlank('<p>Clinic workshop</p>'));
    }

    public function test_plain_text_still_renders_with_line_breaks(): void
    {
        $this->assertSame("Line one<br>\nLine two", (new HtmlContent)->render("Line one\nLine two"));
    }
}
