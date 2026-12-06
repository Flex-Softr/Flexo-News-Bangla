<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedXmlTest extends TestCase
{
    use RefreshDatabase;

    public function test_feeds_start_with_the_xml_declaration_and_no_view_contains_it(): void
    {
        foreach (['/sitemap.xml', '/sitemap-news.xml', '/feed.xml'] as $url) {
            $r = $this->get($url);
            $r->assertOk();
            $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $r->getContent(), $url);
        }

        // "<?xml" inside a Blade file breaks on hosts that run PHP with short_open_tag=On
        foreach (glob(resource_path('views/feeds/*.blade.php')) as $file) {
            $this->assertStringNotContainsString('<?xml', file_get_contents($file), $file);
        }
    }

    public function test_admin_location_steps_endpoint_lists_children_level_by_level(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $div = \App\Models\Location::query()->create(['name' => 'খুলনা', 'slug' => 'khulna', 'depth' => 0, 'path' => '']);
        $dist = \App\Models\Location::query()->create(['name' => 'বাগেরহাট', 'slug' => 'bagerhat', 'parent_id' => $div->id, 'depth' => 1, 'path' => ','.$div->id.',']);

        $this->actingAs($admin)->getJson(route('admin.locations.search', ['parent' => 0]))->assertOk()->assertJsonFragment(['name' => 'খুলনা']);
        $this->getJson(route('admin.locations.search', ['parent' => $div->id]))->assertOk()->assertJsonFragment(['name' => 'বাগেরহাট'])->assertJsonMissing(['name' => 'খুলনা']);
    }
}
