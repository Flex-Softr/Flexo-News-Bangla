<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTitleSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_filters_by_heading_text(): void
    {
        Article::factory()->create(['title' => 'প্রিয় ভাই বোনেরা, উক্ত সমাবেশে বক্তব্য']);
        Article::factory()->create(['title' => 'একেবারে ভিন্ন সংবাদ']);

        $this->get('/archive?q='.urlencode('উক্ত সমাবেশে'))
            ->assertOk()->assertSee('উক্ত সমাবেশে বক্তব্য')->assertDontSee('একেবারে ভিন্ন সংবাদ');
        $this->get('/archive')->assertOk()->assertSee('name="q"', false);
    }
}
