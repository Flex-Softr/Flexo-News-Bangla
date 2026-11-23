<?php

namespace Tests\Unit;

use App\Support\Bangla;
use App\Support\HtmlSanitizer;
use App\Support\Slug;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_digits_are_converted_to_bangla(): void
    {
        $this->assertSame('২০২৬', Bangla::digits('2026'));
    }

    public function test_date_is_formatted_in_bangla(): void
    {
        $this->assertSame('২৩ নভেম্বর ২০২৬', Bangla::date(Carbon::create(2026, 11, 23, 16, 30)));
    }

    public function test_slug_keeps_bangla_letters_and_marks(): void
    {
        $this->assertSame('বাংলাদেশ-জিতেছে', Slug::make('বাংলাদেশ জিতেছে!'));
        $this->assertSame('hello-world-2026', Slug::make('Hello, World 2026'));
        $this->assertSame('news', Slug::make('!!!'));
    }

    public function test_sanitizer_removes_scripts_and_event_handlers(): void
    {
        $dirty = '<p onclick="x()">বাংলা <script>alert(1)</script><a href="javascript:alert(1)">bad</a></p>';
        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('বাংলা', $clean);
    }

    public function test_sanitizer_keeps_safe_markup_and_hardens_links(): void
    {
        $clean = HtmlSanitizer::clean('<p><strong>মোটা</strong> <a href="https://example.com">লিংক</a></p>');

        $this->assertStringContainsString('<strong>মোটা</strong>', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $clean);
    }

    public function test_sanitizer_downgrades_h1_to_h2(): void
    {
        $this->assertStringContainsString('<h2>', HtmlSanitizer::clean('<h1>শিরোনাম</h1>'));
    }
}
