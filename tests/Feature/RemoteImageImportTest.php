<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use App\Services\RemoteImageImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemoteImageImportTest extends TestCase
{
    use RefreshDatabase;

    private function png(): string
    {
        ob_start();
        imagepng(imagecreatetruecolor(40, 30));

        return (string) ob_get_clean();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        // pretend DNS: pics.example.com is public, intranet.example.com is a private address
        $this->app->bind(RemoteImageImporter::class, fn ($app) => new class($app->make(\App\Services\ImageService::class)) extends RemoteImageImporter {
            protected function resolve(string $host): ?string
            {
                return match ($host) {
                    'pics.example.com' => '93.184.216.34',
                    'intranet.example.com' => '10.0.0.5',
                    default => null,
                };
            }
        });
    }

    public function test_external_image_is_copied_into_the_library_and_src_rewritten(): void
    {
        Http::fake(['pics.example.com/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);

        $out = app(RemoteImageImporter::class)->localize('<p>x</p><img src="https://pics.example.com/a/b.png" alt="ক"><img src="https://pics.example.com/a/b.png">');

        $this->assertStringNotContainsString('pics.example.com', $out);
        $this->assertSame(2, substr_count($out, '/uploads/articles/'));
        $this->assertSame(1, Media::count(), 'same url is imported once');
        Http::assertSentCount(1);
    }

    public function test_private_addresses_unknown_hosts_and_non_images_are_refused(): void
    {
        Http::fake(['*' => Http::response('<html>', 200, ['Content-Type' => 'text/html'])]);
        $importer = app(RemoteImageImporter::class);

        foreach (['http://intranet.example.com/x.png', 'http://127.0.0.1/x.png', 'http://nope.invalid/x.png', 'https://pics.example.com:8080/x.png', 'https://pics.example.com/page'] as $url) {
            $this->assertNull($importer->import($url), $url);
        }
        $this->assertSame(0, Media::count());
    }

    public function test_saving_an_article_localizes_images_and_drops_failed_ones(): void
    {
        Http::fake(['pics.example.com/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => 'ছবি আমদানি', 'category_id' => \App\Models\Category::factory()->create()->id, 'status' => 'published',
            'body' => '<p>লেখা</p><img src="https://pics.example.com/ok.png"><img src="https://intranet.example.com/bad.png">',
        ]);

        $body = Article::firstOrFail()->body;
        $this->assertSame(1, substr_count($body, '<img'));
        $this->assertStringContainsString('/uploads/articles/', $body);
        $this->assertStringNotContainsString('example.com', $body);
    }
}
