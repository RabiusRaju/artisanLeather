<?php

namespace Tests\Unit;

use App\Support\BlogHtmlSanitizer;
use PHPUnit\Framework\TestCase;

class BlogHtmlSanitizerTest extends TestCase
{
    public function test_it_preserves_safe_multilingual_content_and_relative_links(): void
    {
        $html = '<h2>العناية بالجلد</h2><p>বাংলা বিষয়বস্তু</p><a href="/blog/leather-care">Read more</a>';
        $sanitized = BlogHtmlSanitizer::sanitize($html);

        $this->assertStringContainsString('العناية بالجلد', $sanitized);
        $this->assertStringContainsString('বাংলা বিষয়বস্তু', $sanitized);
        $this->assertStringContainsString('href="/blog/leather-care"', $sanitized);
    }

    public function test_it_removes_scripts_event_handlers_and_unsafe_urls(): void
    {
        $html = '<p onclick="alert(1)">Safe text</p><script>alert(1)</script><a href="javascript:alert(1)">Bad link</a>';
        $sanitized = BlogHtmlSanitizer::sanitize($html);

        $this->assertStringContainsString('Safe text', $sanitized);
        $this->assertStringNotContainsString('<script', $sanitized);
        $this->assertStringNotContainsString('onclick', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);
    }
}
