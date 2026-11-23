<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use Tests\TestCase;

class EditorHtmlTest extends TestCase
{
    public function test_figure_with_site_upload_survives_with_whitelisted_classes(): void
    {
        $out = HtmlSanitizer::clean('<figure class="fig fig--50 fig--right evil" onclick="x()"><img src="/uploads/articles/a.webp" alt="ছবি" width="800" height="600" onerror="x()"><figcaption>ক্যাপশন</figcaption></figure>');

        $this->assertStringContainsString('class="fig fig--50 fig--right"', $out);
        $this->assertStringContainsString('src="/uploads/articles/a.webp"', $out);
        $this->assertStringContainsString('<figcaption>ক্যাপশন</figcaption>', $out);
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertStringNotContainsString('onerror', $out);
        $this->assertStringNotContainsString('evil', $out);
    }

    public function test_hotlinked_and_tricky_image_urls_are_removed(): void
    {
        foreach (['https://evil.example/x.png', '//evil.example/x.png', '/uploads/../.env', 'javascript:alert(1)', 'data:image/png;base64,AAAA'] as $src) {
            $this->assertStringNotContainsString('<img', HtmlSanitizer::clean('<p><img src="'.$src.'"></p>'), $src);
        }
    }

    public function test_absolute_url_of_this_site_is_accepted(): void
    {
        config(['app.url' => 'https://news.example.com']);
        $this->assertStringContainsString('<img', HtmlSanitizer::clean('<p><img src="https://news.example.com/uploads/a.webp"></p>'));
        $this->assertStringNotContainsString('<img', HtmlSanitizer::clean('<p><img src="https://news.example.com.evil.io/uploads/a.webp"></p>'));
    }

    public function test_gallery_and_alignment_classes_are_kept(): void
    {
        $out = HtmlSanitizer::clean('<div class="gallery gallery--3"><img src="/uploads/a.webp"><img src="/uploads/b.webp"></div><p class="ql-align-center">মাঝে</p><p class="hack">x</p>');

        $this->assertStringContainsString('class="gallery gallery--3"', $out);
        $this->assertStringContainsString('class="ql-align-center"', $out);
        $this->assertStringNotContainsString('hack', $out);
    }

    public function test_only_youtube_and_facebook_iframes_inside_an_embed_box_survive(): void
    {
        $yt = HtmlSanitizer::clean('<div class="embed embed--yt"><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" onload="x()" style="x"></iframe></div>');
        $this->assertStringContainsString('<iframe', $yt);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $yt);
        $this->assertStringNotContainsString('onload', $yt);

        $fb = HtmlSanitizer::clean('<div class="embed embed--fb"><iframe src="https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Fx%2Fvideos%2F1&show_text=false"></iframe></div>');
        $this->assertStringContainsString('facebook.com/plugins/video.php', $fb);

        foreach ([
            '<div class="embed"><iframe src="https://evil.example/x"></iframe></div>',
            '<div class="embed"><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe></div>',
            '<iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe>',
            '<div class="embed"><iframe src="javascript:alert(1)"></iframe></div>',
        ] as $bad) {
            $this->assertStringNotContainsString('<iframe', HtmlSanitizer::clean($bad), $bad);
        }
        // the empty wrapper is removed too
        $this->assertStringNotContainsString('embed', HtmlSanitizer::clean('<div class="embed"><iframe src="https://evil.example"></iframe></div>'));
    }

    public function test_strikethrough_is_allowed(): void
    {
        $this->assertStringContainsString('<s>', HtmlSanitizer::clean('<p><s>কাটা</s></p>'));
    }
}
